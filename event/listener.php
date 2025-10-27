<?php
namespace hansjack\invites\event;

use phpbb\config\config;
use phpbb\request\request_interface;
use phpbb\user;
use phpbb\template\template;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
    protected $config;
    protected $request;
    protected $db;
    protected $user;
    protected $template;
    protected $helper;
    protected $notifications;
    protected $log;

    protected $table_prefix;

    public function __construct(
        config $config,
        request_interface $request,
        \phpbb\db\driver\driver_interface $db,
        user $user,
        template $template,
        \phpbb\controller\helper $helper,
        \phpbb\notification\manager $notifications,
        \phpbb\log\log $log
    ) {
        $this->config = $config;
        $this->request = $request;
        $this->db = $db;
        $this->user = $user;
        $this->template = $template;
        $this->helper = $helper;
        $this->notifications = $notifications;
        $this->log = $log;

        // Derive the DB table prefix from USERS_TABLE constant (e.g. phpbb_users)
        $this->table_prefix = substr(USERS_TABLE, 0, -strlen('users'));
    }

    public static function getSubscribedEvents()
    {
        return [
            'core.user_setup' => 'load_language',
            'core.ucp_register_modify_template_data' => 'assign_register_flags',
            'core.ucp_register_agreement_modify_template_data' => 'persist_code_on_agreement',
            'core.ucp_register_data_after' => 'validate_invite_on_register',
            'core.ucp_register_register_after' => 'post_register_link_and_reward',
            'core.memberlist_view_profile' => 'profile_invite_info',
        ];
    }

    public function load_language($event)
    {
        $lang_set_ext = $event['lang_set_ext'];
        $lang_set_ext[] = [
            'ext_name' => 'hansjack/invites',
            'lang_set' => 'common',
        ];
        $event['lang_set_ext'] = $lang_set_ext;
    }

    public function profile_invite_info($event)
    {
        if (!(int) $this->config['hansjack_invites_enable']) {
            return;
        }

        $member = $event['member'];
        if (empty($member['user_id'])) {
            return;
        }
        $view_user_id = (int) $member['user_id'];

        // Find inviter for this user
        $sql = 'SELECT inviter_id FROM ' . $this->invites_log_table() . '
                WHERE invitee_id = ' . $view_user_id . " AND status = 'success'"
             . ' ORDER BY created ASC';
        $result = $this->db->sql_query_limit($sql, 1);
        $inviter_id = (int) ($this->db->sql_fetchfield('inviter_id') ?: 0);
        $this->db->sql_freeresult($result);

        $inviter_name = '';
        $u_inviter = '';
        if ($inviter_id > 0) {
            $sql = 'SELECT user_id, username FROM ' . $this->users_table() . ' WHERE user_id = ' . $inviter_id;
            $result = $this->db->sql_query($sql);
            $urow = $this->db->sql_fetchrow($result);
            $this->db->sql_freeresult($result);
            if ($urow) {
                $inviter_name = $urow['username'];
                $u_inviter = append_sid('memberlist.php', 'mode=viewprofile&u=' . (int)$urow['user_id']);
            }
        }

        // Count invitees of this user
        $sql = 'SELECT COUNT(*) AS cnt FROM ' . $this->invites_log_table() . ' WHERE inviter_id = ' . $view_user_id . " AND status = 'success'";
        $result = $this->db->sql_query($sql);
        $invitee_count = (int) ($this->db->sql_fetchfield('cnt') ?: 0);
        $this->db->sql_freeresult($result);

        $this->template->assign_vars([
            'IM_PROFILE_INVITER_ID' => $inviter_id,
            'IM_PROFILE_INVITER_NAME' => $inviter_name,
            'U_IM_PROFILE_INVITER' => $u_inviter,
            'IM_PROFILE_INVITEE_COUNT' => $invitee_count,
        ]);
    }

    public function assign_register_flags($event)
    {
        $enabled = (int) $this->config['hansjack_invites_enable'];
        $required = (int) $this->config['hansjack_invites_mode'] === 1; // 1 = invite-only

        $invite_code = $this->request->variable('invite_code', '');
        if ($invite_code === '') {
            $invite_code = $this->request->variable('code', '');
        }
        $this->template->assign_vars([
            'IMCKH_INVITES_ENABLED' => $enabled,
            'S_INVITE_REQUIRED' => $required,
            'INVITE_CODE' => $invite_code,
        ]);

        // Preserve code across language changes on the register page
        if (isset($event['s_hidden_fields']) && $invite_code !== '') {
            $hidden = $event['s_hidden_fields'];
            $hidden['invite_code'] = $invite_code;
            $event['s_hidden_fields'] = $hidden;
        }
    }

    public function persist_code_on_agreement($event)
    {
        $invite_code = $this->request->variable('invite_code', '');
        if ($invite_code === '') {
            $invite_code = $this->request->variable('code', '');
        }
        if ($invite_code !== '' && isset($event['s_hidden_fields'])) {
            $hidden = $event['s_hidden_fields'];
            $hidden['invite_code'] = $invite_code;
            $event['s_hidden_fields'] = $hidden;
        }
    }

    protected function invites_table()
    {
        return $this->table_prefix . 'invites';
    }

    protected function invites_log_table()
    {
        return $this->table_prefix . 'invites_log';
    }

    protected function points_log_table()
    {
        return $this->table_prefix . 'points_log';
    }

    protected function users_table()
    {
        return USERS_TABLE;
    }

    public function validate_invite_on_register($event)
    {
        if (!(int) $this->config['hansjack_invites_enable']) {
            return;
        }

        $data = $event['data'];
        $error = $event['error'];

        $required = (int) $this->config['hansjack_invites_mode'] === 1; // invite-only
        $code = trim($this->request->variable('invite_code', ''));
        if ($code === '') {
            $code = trim($this->request->variable('code', ''));
        }

        if ($required || $code !== '') {
            if ($code === '') {
                $error[] = $this->user->lang('IM_INVITE_CODE_REQUIRED');
            } else {
                $row = $this->get_invite_by_code($code);
                if (!$row) {
                    $error[] = $this->user->lang('IM_INVITE_CODE_INVALID');
                } else {
                    $now = time();
                    $expired = ($row['expire_time'] && (int)$row['expire_time'] > 0 && (int)$row['expire_time'] < $now);
                    $overused = ($row['max_uses'] > 0 && $row['used_count'] >= $row['max_uses']);
                    $inactive = ((int)$row['status'] !== 1);
                    if ($expired || $overused || $inactive) {
                        // If expired and penalty enabled, apply optional penalty to inviter
                        if ($expired && (int)$this->config['hansjack_invites_points_fail_penalty'] < 0) {
                            $this->apply_points_change((int)$row['user_id'], (float)$this->config['hansjack_invites_points_fail_penalty'], 'Invite expired penalty');
                        }
                        $error[] = $this->user->lang('IM_INVITE_CODE_NOT_USABLE');
                    } else {
                        // Pass data forward for post-register handler
                        $data['imckh_invite_code'] = $code;
                        $data['imckh_invite_row'] = $row;
                    }
                }
            }
        }

        $event['error'] = $error;
        $event['data'] = $data;
    }

    public function post_register_link_and_reward($event)
    {
        if (!(int) $this->config['hansjack_invites_enable']) {
            return;
        }

        $data = $event['data'];
        $user_id = (int) $event['user_id'];

        $code = isset($data['imckh_invite_code']) ? (string)$data['imckh_invite_code'] : '';
        $row = isset($data['imckh_invite_row']) ? $data['imckh_invite_row'] : null;

        if ($code && $row && !empty($row['id'])) {
            $inviter_id = (int) $row['user_id'];

            // Increase used_count and possibly close code if reached max_uses
            $sql = 'UPDATE ' . $this->invites_table() . '
                    SET used_count = used_count + 1,
                        status = CASE WHEN max_uses > 0 AND used_count + 1 >= max_uses THEN 0 ELSE status END
                    WHERE id = ' . (int)$row['id'];
            $this->db->sql_query($sql);

            // Insert invite log
            $sql_ary = [
                'invite_id'   => (int) $row['id'],
                'inviter_id'  => $inviter_id,
                'invitee_id'  => $user_id,
                'created'     => time(),
                'status'      => 'success',
            ];
            $this->db->sql_query('INSERT INTO ' . $this->invites_log_table() . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));

            // Award points to inviter and invitee (if Ultimate Points present)
            $inviter_reward = (float) $this->config['hansjack_invites_points_inviter_reward'];
            $invitee_reward = (float) $this->config['hansjack_invites_points_invitee_reward'];
            if ($inviter_reward != 0.0) {
                $this->apply_points_change($inviter_id, $inviter_reward, 'Invite success reward (inviter)');
            }
            if ($invitee_reward != 0.0) {
                $this->apply_points_change($user_id, $invitee_reward, 'Invite success reward (invitee)');
            }
        }
    }

    protected function get_invite_by_code($code)
    {
        $sql = 'SELECT * FROM ' . $this->invites_table() . " WHERE code = '" . $this->db->sql_escape($code) . "'";
        $result = $this->db->sql_query($sql);
        $row = $this->db->sql_fetchrow($result);
        $this->db->sql_freeresult($result);
        return $row ?: null;
    }

    protected function apply_points_change($user_id, $delta, $comment)
    {
        // Ensure Ultimate Points tables/columns exist before attempting
        try {
            // Fetch current points
            $sql = 'SELECT user_points FROM ' . $this->users_table() . ' WHERE user_id = ' . (int)$user_id;
            $result = $this->db->sql_query($sql);
            $row = $this->db->sql_fetchrow($result);
            $this->db->sql_freeresult($result);
            if (!$row || !array_key_exists('user_points', $row)) {
                return;
            }
            $old = (float) $row['user_points'];
            $new = $old + (float)$delta;

            $sql = 'UPDATE ' . $this->users_table() . ' SET user_points = ' . (float)$new . ' WHERE user_id = ' . (int)$user_id;
            $this->db->sql_query($sql);

            // Write to points_log
            $log = [
                'point_send'      => 0,
                'point_recv'      => (int) $user_id,
                'point_amount'    => (float) $delta,
                'point_sendold'   => 0.0,
                'point_recvold'   => (float) $old,
                'point_comment'   => (string) $comment,
                'point_type'      => 98, // custom: invites
                'point_date'      => time(),
            ];
            $this->db->sql_query('INSERT INTO ' . $this->points_log_table() . ' ' . $this->db->sql_build_array('INSERT', $log));
        } catch (\Throwable $e) {
            // Silently ignore if Ultimate Points is not installed
        }
    }
}

