<?php
namespace hansjack\invites\ucp;

class main_info
{
    public function module()
    {
        return [
            'filename'  => '\\hansjack\\invites\\ucp\\main_module',
            'title'     => 'UCP_INVITES_TITLE',
            'modes'     => [
                'list' => [
                    'title' => 'UCP_INVITES_LIST',
                    'auth'  => 'acl_u_use_invite',
                    'cat'   => ['UCP_INVITES_TITLE'],
                ],
                'generate' => [
                    'title' => 'UCP_INVITES_GENERATE',
                    'auth'  => 'acl_u_generate_invite',
                    'cat'   => ['UCP_INVITES_TITLE'],
                ],
                'redeem' => [
                    'title' => 'UCP_INVITES_REDEEM',
                    'auth'  => 'acl_u_generate_invite',
                    'cat'   => ['UCP_INVITES_TITLE'],
                ],
            ],
        ];
    }
}
