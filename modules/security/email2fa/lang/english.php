<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

return [
    'name' => 'Code by Email',
    'short' => 'Get a single-use code by email when you log in.',
    'description' => 'Sends a single-use code to the account\'s email address after a correct password. Nobody is logged in without it. The email text can be changed under System Settings > Email Templates.',
    'codeLength' => 'Code length',
    'codeLengthHelp' => 'digits (:min-:max, :default if empty)',
    'validMinutes' => 'Valid for',
    'validMinutesHelp' => 'minutes (:min-:max, :default if empty)',
    'resendSeconds' => 'Wait before resending',
    'resendSecondsHelp' => 'seconds (:min-:max, :default if empty)',

    'activateTitle' => 'Confirm your email address',
    'intro' => 'We sent a :length-digit code to :email. It is valid for :minutes minutes.',
    'field' => ':length-digit code',
    'fieldHelp' => 'Enter the code sent to you by email.',
    'confirm' => 'Confirm',
    'login' => 'Log in',
    'notReceived' => 'No code yet?',
    'resend' => 'Send again',

    'renewed' => 'A new code has been sent. The old one no longer works.',
    'wait' => 'Please wait :seconds seconds before asking for a new code.',
    'limit' => 'Too many attempts in the last hour. Please try again later.',
    'failed' => 'The code could not be sent. Please try again shortly.',
    'wrong' => 'The code is wrong or has expired. Please try again.',

    'mailSubject' => 'Your login code',
    'mailBody' => '<p>Hello,</p>
<p>Your verification code for your {$company_name} account:</p>
<p style="font-size:30px;font-weight:bold;letter-spacing:6px;">{$twofactor_code}</p>
<p>It is valid for {$twofactor_minutes} minutes and works once. Do not share it with anyone.</p>
<p>If this was not you, somebody may know your password. Change it now. The request came from IP address {$twofactor_ip}</p>',
];
