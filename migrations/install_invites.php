<?php
namespace hansjack\invites\migrations;

use phpbb\db\migration\migration;

class install_invites extends migration
{
    static public function depends_on()
    {
        return ['\phpbb\db\migration\data\v33x\v3310'];
    }

    public function update_schema()
    {
        return [
            'add_tables' => [
                $this->table_prefix . 'invites' => [
                    'COLUMNS' => [
                        'id'          => ['UINT:11', null, 'auto_increment'],
                        'code'        => ['VCHAR:64', ''],
                        'user_id'     => ['UINT:11', 0],
                        'max_uses'    => ['UINT:11', 1],
                        'used_count'  => ['UINT:11', 0],
                        'expire_time' => ['UINT:11', 0],
                        'status'      => ['TINT:1', 1], // 1 active, 0 disabled, 2 expired
                        'created'     => ['UINT:11', 0],
                    ],
                    'PRIMARY_KEY' => 'id',
                    'KEYS' => [
                        'code' => ['UNIQUE', 'code'],
                        'user' => ['INDEX', 'user_id'],
                    ],
                ],

                $this->table_prefix . 'invites_log' => [
                    'COLUMNS' => [
                        'id'         => ['UINT:11', null, 'auto_increment'],
                        'invite_id'  => ['UINT:11', 0],
                        'inviter_id' => ['UINT:11', 0],
                        'invitee_id' => ['UINT:11', 0],
                        'created'    => ['UINT:11', 0],
                        'status'     => ['VCHAR:20', 'pending'],
                    ],
                    'PRIMARY_KEY' => 'id',
                    'KEYS' => [
                        'invite' => ['INDEX', 'invite_id'],
                        'inviter' => ['INDEX', 'inviter_id'],
                        'invitee' => ['INDEX', 'invitee_id'],
                    ],
                ],

                $this->table_prefix . 'invites_points' => [
                    'COLUMNS' => [
                        'id'      => ['UINT:11', null, 'auto_increment'],
                        'user_id' => ['UINT:11', 0],
                        'action'  => ['VCHAR:50', ''],
                        'points'  => ['DECIMAL:20', 0.00],
                        'created' => ['UINT:11', 0],
                    ],
                    'PRIMARY_KEY' => 'id',
                    'KEYS' => [
                        'user' => ['INDEX', 'user_id'],
                    ],
                ],
            ],
        ];
    }

    public function revert_schema()
    {
        return [
            'drop_tables' => [
                $this->table_prefix . 'invites',
                $this->table_prefix . 'invites_log',
                $this->table_prefix . 'invites_points',
            ],
        ];
    }

    public function update_data()
    {
        return [
            // Enable + mode (0=open, 1=invite-only)
            ['config.add', ['hansjack_invites_enable', 1]],
            ['config.add', ['hansjack_invites_mode', 1]],

            // Defaults
            ['config.add', ['hansjack_invites_default_quota', 5]],
            ['config.add', ['hansjack_invites_default_uses', 1]],
            ['config.add', ['hansjack_invites_default_expire_days', 0]],

            // Points integration
            ['config.add', ['hansjack_invites_points_generate_cost', 0]],
            ['config.add', ['hansjack_invites_points_inviter_reward', 10]],
            ['config.add', ['hansjack_invites_points_invitee_reward', 5]],
            ['config.add', ['hansjack_invites_points_fail_penalty', -10]],
            ['config.add', ['hansjack_invites_points_redeem_cost', -10]],

            // Permissions
            ['permission.add', ['u_use_invite', true]],
            ['permission.add', ['u_generate_invite', true]],
            ['permission.add', ['a_manage_invite', true]],
            ['permission.permission_set', ['REGISTERED', 'u_use_invite', 'group']],
            ['permission.permission_set', ['REGISTERED', 'u_generate_invite', 'group']],

            // ACP module registration (category + module)
            ['module.add', ['acp', 'ACP_CAT_DOT_MODS', 'ACP_INVITES_SETTINGS']],
            ['module.add', [
                'acp', 'ACP_INVITES_SETTINGS', [
                    'module_basename' => '\\hansjack\\invites\\acp\\main_module',
                    'modes' => ['settings'],
                ]
            ]],

            // UCP module
            ['module.add', ['ucp', 0, 'UCP_INVITES_TITLE']],
            ['module.add', [
                'ucp', 'UCP_INVITES_TITLE', [
                    'module_basename' => '\\hansjack\\invites\\ucp\\main_module',
                    'modes' => ['list', 'generate', 'redeem'],
                ]
            ]],
        ];
    }
}
