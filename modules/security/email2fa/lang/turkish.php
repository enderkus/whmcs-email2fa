<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

return [
    'name' => 'E-posta ile Kod',
    'short' => 'Girişte e-posta adresinize tek kullanımlık kod gönderilir.',
    'description' => 'Şifre doğru girildikten sonra hesabın e-posta adresine tek kullanımlık bir kod gönderir. Kod girilmeden oturum açılmaz. E-posta metnini Sistem Ayarları > E-posta Şablonları bölümünden değiştirebilirsiniz.',
    'codeLength' => 'Kod uzunluğu',
    'codeLengthHelp' => 'hane (:min-:max, boşsa :default)',
    'validMinutes' => 'Geçerlilik süresi',
    'validMinutesHelp' => 'dakika (:min-:max, boşsa :default)',
    'resendSeconds' => 'Yeniden gönderme aralığı',
    'resendSecondsHelp' => 'saniye (:min-:max, boşsa :default)',

    'activateTitle' => 'E-posta adresinizi doğrulayın',
    'intro' => ':length haneli kodu :email adresine gönderdik. Kod :minutes dakika geçerlidir.',
    'field' => ':length haneli kod',
    'fieldHelp' => 'E-posta ile gelen kodu girin.',
    'confirm' => 'Onayla',
    'login' => 'Giriş yap',
    'notReceived' => 'Kod gelmedi mi?',
    'resend' => 'Yeniden gönder',

    'renewed' => 'Yeni kod gönderildi. Eski kod artık geçmez.',
    'wait' => 'Yeni kod istemek için :seconds saniye bekleyin.',
    'limit' => 'Son bir saatte çok fazla deneme yapıldı. Lütfen bir süre sonra yeniden deneyin.',
    'failed' => 'Kod gönderilemedi. Lütfen biraz sonra yeniden deneyin.',
    'wrong' => 'Kod yanlış ya da süresi dolmuş. Lütfen yeniden deneyin.',

    'mailSubject' => 'Giriş doğrulama kodunuz',
    'mailBody' => '<p>Merhaba,</p>
<p>{$company_name} hesabınız için doğrulama kodunuz:</p>
<p style="font-size:30px;font-weight:bold;letter-spacing:6px;">{$twofactor_code}</p>
<p>Kod {$twofactor_minutes} dakika geçerlidir ve bir kez kullanılabilir. Kimseyle paylaşmayın.</p>
<p>Bu isteği siz yapmadıysanız biri şifrenizi biliyor olabilir. Şifrenizi hemen değiştirin. İsteğin geldiği IP adresi: {$twofactor_ip}</p>',
];
