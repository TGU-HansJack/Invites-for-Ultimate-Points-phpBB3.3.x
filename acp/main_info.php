<?php
namespace hansjack\invites\acp;

class main_info
{
    public function module()
    {
        return [
            'filename'  => '\\hansjack\\invites\\acp\\main_module',
            'title'     => 'ACP_INVITES_SETTINGS',
            'version'   => '0.1.0',
            'modes'     => [
                'settings' => [
                    'title' => 'ACP_INVITES_SETTINGS',
                    'auth'  => 'acl_a_board || acl_a_manage_invite',
                    'cat'   => ['ACP_INVITES_SETTINGS'],
                ],
            ],
        ];
    }
}
