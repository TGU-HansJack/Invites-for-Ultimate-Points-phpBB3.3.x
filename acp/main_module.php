<?php
namespace hansjack\invites\acp;

class main_module
{
    public $u_action;

    protected $config;
    protected $request;
    protected $template;
    protected $db;

    public function __construct()
    {
        global $config, $request, $template, $db;
        $this->config = $config;
        $this->request = $request;
        $this->template = $template;
        $this->db = $db;
    }

    public function main($id, $mode)
    {
        global $user;
        $user->add_lang_ext('hansjack/invites', 'common');

        switch ($mode) {
            case 'settings':
            default:
                $this->page_title = $user->lang('ACP_INVITES_SETTINGS');
                $submit = $this->request->is_set_post('submit');

                if ($submit) {
                    $this->set_config_bool('hansjack_invites_enable');
                    $this->set_config_int('hansjack_invites_mode');
                    $this->set_config_int('hansjack_invites_default_quota');
                    $this->set_config_int('hansjack_invites_default_uses');
                    $this->set_config_int('hansjack_invites_default_expire_days');
                    $this->set_config_float('hansjack_invites_points_generate_cost');
                    $this->set_config_float('hansjack_invites_points_inviter_reward');
                    $this->set_config_float('hansjack_invites_points_invitee_reward');
                    $this->set_config_float('hansjack_invites_points_fail_penalty');
                    $this->set_config_float('hansjack_invites_points_redeem_cost');

                    trigger_error($user->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
                }

                $this->template->assign_vars([
                    'U_ACTION' => $this->u_action,
                    'IM_INVITES_ENABLE' => (int)$this->config['hansjack_invites_enable'],
                    'IM_INVITES_MODE' => (int)$this->config['hansjack_invites_mode'],
                    'IM_INVITES_DEFAULT_QUOTA' => (int)$this->config['hansjack_invites_default_quota'],
                    'IM_INVITES_DEFAULT_USES' => (int)$this->config['hansjack_invites_default_uses'],
                    'IM_INVITES_DEFAULT_EXPIRE_DAYS' => (int)$this->config['hansjack_invites_default_expire_days'],
                    'IM_INVITES_POINTS_GENERATE_COST' => (float)$this->config['hansjack_invites_points_generate_cost'],
                    'IM_INVITES_POINTS_INVITER_REWARD' => (float)$this->config['hansjack_invites_points_inviter_reward'],
                    'IM_INVITES_POINTS_INVITEE_REWARD' => (float)$this->config['hansjack_invites_points_invitee_reward'],
                    'IM_INVITES_POINTS_FAIL_PENALTY' => (float)$this->config['hansjack_invites_points_fail_penalty'],
                    'IM_INVITES_POINTS_REDEEM_COST' => (float)$this->config['hansjack_invites_points_redeem_cost'],
                ]);

                $this->tpl_name = '@hansjack_invites/acp_invites_settings';
                break;
        }
    }

    protected function set_config_bool($key)
    {
        set_config($key, $this->request->variable($key, 0));
    }
    protected function set_config_int($key)
    {
        set_config($key, $this->request->variable($key, 0));
    }
    protected function set_config_float($key)
    {
        set_config($key, $this->request->variable($key, 0.0));
    }
}
