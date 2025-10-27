<?php
/**
* English language file for Invites extension
*/

if (!defined('IN_PHPBB')) { exit; }

$lang = array_merge($lang, array(
    'ACP_INVITES_SETTINGS' => 'Invites Settings',
    'UCP_INVITES_TITLE'    => 'My Invites',
    'UCP_INVITES_LIST'     => 'My invite codes',
    'UCP_INVITES_GENERATE' => 'Generate invite',
    'UCP_INVITES_REDEEM'   => 'Redeem (points → invite)',
    'IM_INVITE_CODE'               => 'Invitation code',
    'IM_INVITE_CODE_EXPLAIN'       => 'Enter a valid invitation code to register.',
    'IM_INVITE_CODE_REQUIRED'      => 'Invitation code is required.',
    'IM_INVITE_CODE_INVALID'       => 'Invitation code does not exist.',
    'IM_INVITE_CODE_NOT_USABLE'    => 'This invitation code is expired, inactive or has reached max uses.',
    'IM_INVITES_QUOTA_REACHED' => 'You have reached your active invite quota.',
    'IM_INVITE_CREATED'        => 'Invite created: %s',
    'IM_REDEEM_DISABLED'       => 'Redeem is disabled by configuration.',
    'RETURN_UCP'               => 'Return to %sControl Panel%s',
    'IM_ACP_ENABLE' => 'Enable invites system',
    'IM_ACP_MODE'   => 'Registration mode',
    'IM_ACP_MODE_OPEN' => 'Open (invite optional)',
    'IM_ACP_MODE_INVITE' => 'Invite-only (invite required)',
    'IM_ACP_DEFAULT_QUOTA' => 'Default active invites quota per user',
    'IM_ACP_DEFAULT_USES' => 'Default uses per code',
    'IM_ACP_DEFAULT_EXPIRE_DAYS' => 'Default validity days (0 = never expires)',
    'IM_ACP_POINTS_GENERATE_COST' => 'Points cost when generating invite (negative to deduct)',
    'IM_ACP_POINTS_INVITER_REWARD' => 'Points reward for inviter on success',
    'IM_ACP_POINTS_INVITEE_REWARD' => 'Points reward for new user on success',
    'IM_ACP_POINTS_FAIL_PENALTY' => 'Points penalty when invite expired (negative)',
    'IM_ACP_POINTS_REDEEM_COST' => 'Points cost for redeem → invite (negative to deduct)',
    'IM_USES'   => 'Uses',
    'IM_USED'   => 'Used',
    'IM_EXPIRE' => 'Expiry',
    'IM_STATUS' => 'Status',
    'IM_CREATED'=> 'Created',
    'IM_LINK'   => 'Link',
    'IM_INVITED_BY' => 'Invited by',
    'IM_INVITEES'   => 'Invitees',
    'IM_INVITE_RECORDS' => 'Invite records',
    'IM_INVITEE' => 'Invitee',
    'IM_CREATED_AT' => 'Created at',
    'IM_MY_INVITER' => 'My inviter',
    'IM_INVITE_REQUIRED' => 'Required',
));

