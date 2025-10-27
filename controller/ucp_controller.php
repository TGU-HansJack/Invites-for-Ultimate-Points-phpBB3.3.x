<?php
namespace hansjack\invites\controller;

use phpbb\controller\helper;
use Symfony\Component\HttpFoundation\Response;

class ucp_controller
{
    public function __construct(
        \phpbb\config\config $config,
        \phpbb\db\driver\driver_interface $db,
        \phpbb\user $user,
        \phpbb\request\request_interface $request,
        \phpbb\template\template $template,
        helper $helper,
        \phpbb\log\log $log
    ) {
        // keep for future use
    }

    public function index(): Response
    {
        return new Response('Invites UCP controller is not used directly. Please use UCP module.', 404);
    }

    public function generate(): Response
    {
        return $this->index();
    }

    public function redeem(): Response
    {
        return $this->index();
    }
}
