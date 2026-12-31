<?php
/**
 * Two-factor authentication by e-mail for WHMCS.
 *
 * After the password is accepted, a single-use code is sent to the account's e-mail address.
 * WHMCS calls the functions below; the work is done in lib/EmailCode.php.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/EmailCode.php';

use Enderkus\Email2fa\EmailCode;

function email2fa_config()
{
    $number = function ($key, $limits) {
        return [
            'FriendlyName' => EmailCode::text($key),
            'Type' => 'text',
            'Size' => '5',
            'Default' => (string) $limits[0],
            'Description' => EmailCode::text($key . 'Help', ['default' => $limits[0], 'min' => $limits[1], 'max' => $limits[2]]),
        ];
    };

    return [
        'FriendlyName' => ['Type' => 'System', 'Value' => EmailCode::text('name')],
        'ShortDescription' => ['Type' => 'System', 'Value' => EmailCode::text('short')],
        'Description' => ['Type' => 'System', 'Value' => EmailCode::text('description')],
        'codeLength' => $number('codeLength', EmailCode::LIMITS['codeLength']),
        'validMinutes' => $number('validMinutes', EmailCode::LIMITS['validMinutes']),
        'resendSeconds' => $number('resendSeconds', EmailCode::LIMITS['resendSeconds']),
    ];
}

/** First step of switching it on: send a code and ask for it, which proves the address works. */
function email2fa_activate($params)
{
    $code = new EmailCode($params, 'activate');
    $sent = $code->send(false);
    $notice = $code->takeNotice();
    if ($notice === '' && !empty($params['verifyError'])) {
        $notice = EmailCode::alert('danger', $params['verifyError']);
    }

    $e = [EmailCode::class, 'escape'];
    return '<h3 style="margin-top:0">' . $e(EmailCode::text('activateTitle')) . '</h3>'
        . ($notice !== '' ? $notice : $code->status($sent))
        . $code->intro()
        . '<div class="row"><div class="col-sm-8">' . $code->input() . '</div>'
        . '<div class="col-sm-4"><input type="button" value="' . $e(EmailCode::text('confirm'))
        . '" class="btn btn-primary btn-block btn-lg" style="height:100%" onclick="dialogSubmit()"></div></div>'
        . '<p style="margin:14px 0 0">' . $e(EmailCode::text('notReceived'))
        . ' <input type="hidden" name="email2faresend" value="">'
        . '<a href="#" onclick="this.previousElementSibling.value=\'1\';dialogSubmit();return false">'
        . $e(EmailCode::text('resend')) . '</a></p><br>';
}

/** Second step: check the code. An exception sends the visitor back to the first step with its message. */
function email2fa_activateverify($params)
{
    $code = new EmailCode($params, 'activate');
    if (!empty($params['post_vars']['email2faresend'])) {
        $code->keepNotice($code->status($code->send(true)));
        throw new \WHMCS\Exception(EmailCode::text('resend'));
    }
    if (!$code->verify($params['post_vars'][EmailCode::FIELD] ?? '')) {
        throw new \WHMCS\Exception(EmailCode::text('wrong'));
    }

    return ['settings' => ['since' => date('Y-m-d H:i:s')]];
}

/** The form shown after a correct password. */
function email2fa_challenge($params)
{
    $code = new EmailCode($params, 'login');
    $sent = $code->send($code->resendRequested());

    $e = [EmailCode::class, 'escape'];
    return '<div class="text-center">' . $code->status($sent)
        . $code->intro()
        . $code->input()
        . '<br><button type="submit" id="btnLogin" class="btn btn-primary btn-block btn-lg">' . $e(EmailCode::text('login')) . '</button>'
        . '<p style="margin:16px 0 0">' . $e(EmailCode::text('notReceived'))
        . ' <a href="' . $e($code->resendLink()) . '" rel="nofollow">' . $e(EmailCode::text('resend')) . '</a></p></div>';
}

function email2fa_get_fields($params)
{
    return [[
        'name' => EmailCode::FIELD,
        'description' => EmailCode::text('fieldHelp'),
        'type' => 'number',
    ]];
}

/** True lets the visitor in. Anything unexpected must end in false. */
function email2fa_verify($params)
{
    return (new EmailCode($params, 'login'))->verify($params['post_vars'][EmailCode::FIELD] ?? '');
}
