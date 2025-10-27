<?php
namespace hansjack\invites\ucp;

class main_module
{
    public $u_action;

    protected $config;
    protected $request;
    protected $template;
    protected $db;
    protected $user;
    protected $table_prefix;

    public function __construct()
    {
        global $config, $request, $template, $db, $user;
        $this->config = $config;
        $this->request = $request;
        $this->template = $template;
        $this->db = $db;
        $this->user = $user;
        $this->table_prefix = substr(USERS_TABLE, 0, -strlen('users'));
    }

    protected function invites_table()
    {
        return $this->table_prefix . 'invites';
    }

    public function main($id, $mode)
    {
        $this->user->add_lang_ext('hansjack/invites', 'common');

        switch ($mode) {
            case 'generate':
                $this->generate();
                break;
            case 'redeem':
                $this->redeem();
                break;
            case 'list':
            default:
                $this->listing();
                break;
        }
    }

    /**
     * Determine this module's identifier for building UCP links.
     * Prefer a literal module key (starts with '-') to avoid numeric ids (e.g. 868).
     */
    protected function get_module_i()
    {
        $i = $this->request->variable('i', '', true);
        if (!$i || $i[0] !== '-') {
            $i = '';
            // Try parse from u_action
            $parts = @parse_url($this->u_action);
            if (!empty($parts['query'])) {
                parse_str(html_entity_decode($parts['query']), $qs);
                if (!empty($qs['i']) && $qs['i'][0] === '-') {
                    $i = $qs['i'];
                }
            }
        }
        if (!$i) {
            $i = '-hansjack-invites-ucp-main_module';
        }
        return $i;
    }

    protected function listing()
    {
        $this->page_title = $this->user->lang('UCP_INVITES_LIST');

        $uid = (int) $this->user->data['user_id'];
        $sql = 'SELECT * FROM ' . $this->invites_table() . ' WHERE user_id = ' . $uid . ' ORDER BY created DESC';
        $result = $this->db->sql_query($sql);
        while ($row = $this->db->sql_fetchrow($result))
        {
            $this->template->assign_block_vars('invites', [
                'CODE' => $row['code'],
                'MAX_USES' => (int)$row['max_uses'],
                'USED_COUNT' => (int)$row['used_count'],
                'EXPIRE_TIME' => (int)$row['expire_time'],
                'STATUS' => (int)$row['status'],
                'CREATED' => (int)$row['created'],
                'INVITE_URL' => generate_board_url() . '/ucp.php?mode=register&code=' . urlencode($row['code']),
            ]);
        }
        $this->db->sql_freeresult($result);

        // Invite records (who I invited)
        $sql = 'SELECT l.invitee_id, l.created, l.status, u.username
                FROM ' . $this->table_prefix . 'invites_log l
                LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = l.invitee_id
                WHERE l.inviter_id = ' . $uid . " AND l.status = 'success'"
              . ' ORDER BY l.created DESC';
        $result = $this->db->sql_query($sql);
        while ($row = $this->db->sql_fetchrow($result))
        {
            $this->template->assign_block_vars('invite_records', [
                'INVITEE_ID' => (int)$row['invitee_id'],
                'INVITEE_USERNAME' => (string)$row['username'],
                'CREATED' => (int)$row['created'],
                'STATUS' => (string)$row['status'],
                'U_INVITEE' => append_sid('memberlist.php', 'mode=viewprofile&u=' . (int)$row['invitee_id']),
            ]);
        }
        $this->db->sql_freeresult($result);

        // My inviter (who invited me)
        $sql = 'SELECT inviter_id, created FROM ' . $this->table_prefix . "invites_log WHERE invitee_id = $uid AND status = 'success' ORDER BY created ASC";
        $result = $this->db->sql_query_limit($sql, 1);
        $inviter_id = (int) ($this->db->sql_fetchfield('inviter_id') ?: 0);
        $this->db->sql_freeresult($result);
        $my_inviter_name = '';
        $u_my_inviter = '';
        if ($inviter_id > 0)
        {
            $sql = 'SELECT user_id, username FROM ' . USERS_TABLE . ' WHERE user_id = ' . $inviter_id;
            $result = $this->db->sql_query($sql);
            $row = $this->db->sql_fetchrow($result);
            $this->db->sql_freeresult($result);
            if ($row)
            {
                $my_inviter_name = $row['username'];
                $u_my_inviter = append_sid('memberlist.php', 'mode=viewprofile&u=' . (int)$row['user_id']);
            }
        }

        $module_id = $this->get_module_i();
        $u_base = 'ucp.php?i=' . urlencode($module_id);
        $this->template->assign_vars([
            'U_ACTION'    => $this->u_action,
            'U_LIST'      => append_sid($u_base . '&mode=list'),
            'U_GENERATE'  => append_sid($u_base . '&mode=generate'),
            'U_REDEEM'    => append_sid($u_base . '&mode=redeem'),
            'MY_INVITER_ID' => $inviter_id,
            'MY_INVITER_NAME' => $my_inviter_name,
            'U_MY_INVITER' => $u_my_inviter,
        ]);

        $this->tpl_name = '@hansjack_invites/ucp_invites_list';
    }

    protected function generate()
    {
        $this->page_title = $this->user->lang('UCP_INVITES_GENERATE');
        $submit = $this->request->is_set_post('submit');

        $default_uses = (int) $this->config['hansjack_invites_default_uses'];
        $default_days = (int) $this->config['hansjack_invites_default_expire_days'];
        $cost = (float) $this->config['hansjack_invites_points_generate_cost'];

        $max_active = (int) $this->config['hansjack_invites_default_quota'];

        $uid = (int) $this->user->data['user_id'];

        // Count current active invites
        $sql = 'SELECT COUNT(*) AS cnt FROM ' . $this->invites_table() . ' WHERE user_id = ' . $uid . ' AND status = 1';
        $result = $this->db->sql_query($sql);
        $row = $this->db->sql_fetchrow($result);
        $this->db->sql_freeresult($result);
        $active_count = (int) ($row ? $row['cnt'] : 0);

        $error = [];

        if ($submit) {
            if ($active_count >= $max_active) {
                $error[] = $this->user->lang('IM_INVITES_QUOTA_REACHED');
            }

            if (!count($error)) {
                $uses = max(1, (int)$this->request->variable('uses', $default_uses));
                $days = max(0, (int)$this->request->variable('days', $default_days));
                $expire_time = $days > 0 ? (time() + ($days * 86400)) : 0;
                $code = $this->generate_code();

                // Insert
                $sql_ary = [
                    'code'        => $code,
                    'user_id'     => $uid,
                    'max_uses'    => $uses,
                    'used_count'  => 0,
                    'expire_time' => $expire_time,
                    'status'      => 1,
                    'created'     => time(),
                ];
                $this->db->sql_query('INSERT INTO ' . $this->invites_table() . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));

                // Optionally deduct points
                if ($cost < 0) {
                    $this->change_points($uid, $cost, 'Generate invite');
                }

                // Redirect back to list to avoid invalid component URLs
                $module_id = $this->request->variable('i', '');
                $u_list = append_sid('ucp.php?i=' . urlencode($module_id) . '&mode=list');
                redirect($u_list);
            }
        }

        $this->template->assign_vars([
            'U_ACTION' => $this->u_action,
            'ERROR' => implode('<br />', $error),
            'DEFAULT_USES' => $default_uses,
            'DEFAULT_DAYS' => $default_days,
            'POINTS_COST' => $cost,
            'ACTIVE_COUNT' => $active_count,
            'MAX_ACTIVE' => $max_active,
        ]);

        $this->tpl_name = '@hansjack_invites/ucp_invites_generate';
    }

    protected function redeem()
    {
        $this->page_title = $this->user->lang('UCP_INVITES_REDEEM');
        $submit = $this->request->is_set_post('submit');
        $uid = (int) $this->user->data['user_id'];
        $cost = (float) $this->config['hansjack_invites_points_redeem_cost'];

        $error = [];

        if ($submit) {
            if ($cost >= 0) {
                $error[] = $this->user->lang('IM_REDEEM_DISABLED');
            }
            if (!count($error)) {
                $code = $this->generate_code();
                $sql_ary = [
                    'code'        => $code,
                    'user_id'     => $uid,
                    'max_uses'    => (int)$this->config['hansjack_invites_default_uses'],
                    'used_count'  => 0,
                    'expire_time' => ((int)$this->config['hansjack_invites_default_expire_days'] > 0) ? time() + ((int)$this->config['hansjack_invites_default_expire_days'] * 86400) : 0,
                    'status'      => 1,
                    'created'     => time(),
                ];
                $this->db->sql_query('INSERT INTO ' . $this->invites_table() . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));

                $this->change_points($uid, $cost, 'Redeem points for invite');

                // Redirect back to list
                $module_id = $this->request->variable('i', '');
                $u_list = append_sid('ucp.php?i=' . urlencode($module_id) . '&mode=list');
                redirect($u_list);
            }
        }

        $this->template->assign_vars([
            'U_ACTION' => $this->u_action,
            'POINTS_COST' => $cost,
            'ERROR' => implode('<br />', $error),
        ]);
        $this->tpl_name = '@hansjack_invites/ucp_invites_redeem';
    }

    protected function generate_code($length = 16)
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789abcdefghijkmnopqrstuvwxyz';
        $code = '';
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            // Ensure uniqueness
            $sql = "SELECT id FROM " . $this->invites_table() . " WHERE code='" . $this->db->sql_escape($code) . "'";
            $result = $this->db->sql_query($sql);
            $exists = (bool) $this->db->sql_fetchrow($result);
            $this->db->sql_freeresult($result);
        } while ($exists);
        return $code;
    }

    protected function change_points($user_id, $delta, $comment)
    {
        // Ultimate Points integration (direct DB update)
        try {
            $sql = 'SELECT user_points FROM ' . USERS_TABLE . ' WHERE user_id = ' . (int)$user_id;
            $result = $this->db->sql_query($sql);
            $row = $this->db->sql_fetchrow($result);
            $this->db->sql_freeresult($result);
            if (!$row || !array_key_exists('user_points', $row)) {
                return;
            }
            $old = (float) $row['user_points'];
            $new = $old + (float)$delta;
            $this->db->sql_query('UPDATE ' . USERS_TABLE . ' SET user_points = ' . (float)$new . ' WHERE user_id = ' . (int)$user_id);

            $points_log = $this->table_prefix . 'points_log';
            $log = [
                'point_send'      => 0,
                'point_recv'      => (int) $user_id,
                'point_amount'    => (float) $delta,
                'point_sendold'   => 0.0,
                'point_recvold'   => (float) $old,
                'point_comment'   => (string) $comment,
                'point_type'      => 98,
                'point_date'      => time(),
            ];
            $this->db->sql_query('INSERT INTO ' . $points_log . ' ' . $this->db->sql_build_array('INSERT', $log));
        } catch (\Throwable $e) {
            // ignore if Ultimate Points not installed
        }
    }
}
