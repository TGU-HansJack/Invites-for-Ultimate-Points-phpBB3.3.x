<?php
namespace hansjack\invites\controller;

use Symfony\Component\HttpFoundation\Response;

class acp_controller
{
    public function __construct(
        \phpbb\config\config $config,
        \phpbb\db\driver\driver_interface $db,
        \phpbb\user $user,
        \phpbb\request\request_interface $request,
        \phpbb\template\template $template,
        \phpbb\controller\helper $helper,
        \phpbb\log\log $log
    ) {
        // keep for future use
    }

    public function settings(): Response
    {
        return new Response('Invites ACP controller is not used directly. Please use ACP module.', 404);
    }
}
