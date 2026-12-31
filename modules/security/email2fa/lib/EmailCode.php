<?php

namespace Enderkus\Email2fa;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;
use WHMCS\Mail\Emailer;
use WHMCS\Module\Mail;
use WHMCS\Session;
use WHMCS\Utility\Environment\CurrentRequest;

/**
 * Creates, mails and checks single-use codes.
 *
 * A code is stored only as a hash. It belongs to one account, one purpose (switching on, or logging in) and
 * one browser session, so a code mailed for somebody else's login attempt is of no use to them or to you.
 */
class EmailCode
{
    const FIELD = 'email2facode';
    const TABLE = 'mod_email2fa_codes';
    const TEMPLATES = ['user' => 'Email Two-Factor Code', 'admin' => 'Admin Email Two-Factor Code'];

    /** Setting => [default, lowest, highest] */
    const LIMITS = ['codeLength' => [6, 6, 8], 'validMinutes' => [10, 2, 30], 'resendSeconds' => [60, 30, 600]];

    const TRIES_PER_CODE = 5;
    const WRONG_PER_HOUR = 15;
    const MAILS_PER_HOUR = 10;

    private $type;
    private $id;
    private $email;
    private $purpose;
    private $settings;

    public function __construct(array $params, $purpose)
    {
        $account = $params['twoFactorAuthentication'] ?? null;
        $this->type = is_object($account) && $account->isAdminUser() ? 'admin' : 'user';
        $this->id = (int) ($params['user_info']['id'] ?? 0);
        $this->email = trim((string) ($params['user_info']['email'] ?? ''));
        $this->purpose = $purpose;
        $this->settings = is_array($params['settings'] ?? null) ? $params['settings'] : [];
        self::install();
    }

    /* ---------- codes ---------- */

    /**
     * Mails a code unless a usable one is already on its way.
     *
     * @param bool $again the visitor asked for another one
     * @return array ['state' => sent|renewed|existing|wait|limit|failed, 'seconds' => int]
     */
    public function send($again)
    {
        $now = time();
        $current = $this->current();
        if ($current && !$again) {
            return ['state' => 'existing', 'seconds' => 0];
        }
        if ($current && ($wait = $current->created_at + $this->setting('resendSeconds') - $now) > 0) {
            return ['state' => 'wait', 'seconds' => $wait];
        }
        if ($this->recent()->count() >= self::MAILS_PER_HOUR || $this->blocked()) {
            return ['state' => 'limit', 'seconds' => 0];
        }

        $renewed = $this->mine()->whereNull('used_at')->exists();
        $length = $this->setting('codeLength');
        $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
        Capsule::table(self::TABLE)->where('created_at', '<', $now - 86400)->delete();
        $row = Capsule::table(self::TABLE)->insertGetId([
            'owner' => $this->owner(),
            'purpose' => $this->purpose,
            'session_hash' => $this->sessionHash(),
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'attempts' => 0,
            'created_at' => $now,
            'expires_at' => $now + $this->setting('validMinutes') * 60,
        ]);

        try {
            $this->mail($code);
        } catch (\Throwable $e) {
            Capsule::table(self::TABLE)->where('id', $row)->delete();
            logActivity('Email 2FA: the code could not be mailed to ' . $this->owner() . ': ' . $e->getMessage());
            return ['state' => 'failed', 'seconds' => 0];
        }

        return ['state' => $renewed ? 'renewed' : 'sent', 'seconds' => 0];
    }

    /** @return bool */
    public function verify($input)
    {
        $input = is_scalar($input) ? preg_replace('/\s+/', '', (string) $input) : '';
        $row = $this->current();
        if (!$row || !preg_match('/^\d{4,10}$/', $input) || $this->blocked()) {
            return false;
        }

        // Count the try before looking at the code, so parallel requests cannot get extra tries
        $open = Capsule::table(self::TABLE)->where('id', $row->id)->whereNull('used_at');
        if (!(clone $open)->where('attempts', '<', self::TRIES_PER_CODE)->increment('attempts')) {
            return false;
        }
        if (!password_verify($input, $row->code_hash)) {
            if ($this->blocked()) {
                logActivity('Email 2FA: too many wrong codes for ' . $this->owner() . ', codes are refused for up to an hour');
            }
            return false;
        }

        // Only one request can use the code up
        return $open->update(['used_at' => time(), 'attempts' => 0]) === 1;
    }

    /** The newest code of this account, purpose and browser session, if it can still be used. */
    private function current()
    {
        $row = $this->mine()->orderBy('id', 'desc')->first();

        $usable = $row && $row->used_at === null && $row->expires_at > time() && $row->attempts < self::TRIES_PER_CODE;
        return $usable ? $row : null;
    }

    private function mine()
    {
        return Capsule::table(self::TABLE)
            ->where('owner', $this->owner())
            ->where('purpose', $this->purpose)
            ->where('session_hash', $this->sessionHash());
    }

    private function recent()
    {
        return Capsule::table(self::TABLE)->where('owner', $this->owner())->where('created_at', '>', time() - 3600);
    }

    /** Too many wrong codes in the last hour, whatever browser they came from. */
    private function blocked()
    {
        return $this->recent()->sum('attempts') >= self::WRONG_PER_HOUR;
    }

    private function owner()
    {
        return $this->type . ':' . $this->id;
    }

    private function sessionHash()
    {
        $key = Session::get('email2faSession');
        if (!$key) {
            $key = bin2hex(random_bytes(16));
            Session::set('email2faSession', $key);
        }
        return hash('sha256', $key);
    }

    private function setting($name)
    {
        list($default, $min, $max) = self::LIMITS[$name];
        $value = trim((string) ($this->settings[$name] ?? ''));
        return ctype_digit($value) ? max($min, min($max, (int) $value)) : $default;
    }

    /* ---------- mail ---------- */

    /**
     * The template is an ordinary WHMCS template that can be edited in the admin area. It is rendered by WHMCS but
     * sent from here, so the code goes to this one address only and is not kept in the e-mail history.
     */
    private function mail($code)
    {
        if ($this->id < 1 || !filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('the account has no valid e-mail address');
        }

        $message = Emailer::factoryByTemplate(self::TEMPLATES[$this->type], $this->id, [
            'twofactor_code' => $code,
            'twofactor_minutes' => $this->setting('validMinutes'),
            'twofactor_ip' => CurrentRequest::getIP(),
        ])->preview();
        if (strpos($message->getBody() . $message->getPlainText(), $code) === false) {
            throw new \RuntimeException('the e-mail template does not contain {$twofactor_code}');
        }
        foreach (['to', 'cc', 'bcc'] as $kind) {
            $message->clearRecipients($kind);
        }
        $message->addRecipient('to', $this->email);
        Mail::factory()->send($message);
    }

    /** The table and the two templates are made on first use; an existing template is never touched. */
    private static function install()
    {
        static $done = false;
        if ($done) {
            return;
        }
        if (!Capsule::schema()->hasTable(self::TABLE)) {
            Capsule::schema()->create(self::TABLE, function ($table) {
                $table->increments('id');
                $table->string('owner', 40);
                $table->string('purpose', 10);
                $table->char('session_hash', 64);
                $table->string('code_hash', 255);
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->unsignedInteger('created_at');
                $table->unsignedInteger('expires_at');
                $table->unsignedInteger('used_at')->nullable();
                $table->index(['owner', 'created_at']);
            });
        }
        foreach (self::TEMPLATES as $type => $name) {
            if (!Capsule::table('tblemailtemplates')->where('type', $type)->where('name', $name)->exists()) {
                $words = self::words(self::siteLanguage());
                $now = date('Y-m-d H:i:s');
                Capsule::table('tblemailtemplates')->insert([
                    'type' => $type, 'name' => $name, 'subject' => $words['mailSubject'], 'message' => $words['mailBody'],
                    'attachments' => '', 'fromname' => '', 'fromemail' => '', 'disabled' => 0, 'custom' => 1, 'language' => '',
                    'copyto' => '', 'blind_copy_to' => '', 'plaintext' => 0, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        $done = true;
    }

    /* ---------- page parts ---------- */

    /** Where the code went; empty when there is no usable code to wait for. */
    public function intro()
    {
        if (!$this->current()) {
            return '';
        }
        list($name, $domain) = array_pad(explode('@', $this->email, 2), 2, '');
        return '<p>' . self::text('intro', [
            'length' => $this->setting('codeLength'),
            'minutes' => $this->setting('validMinutes'),
            'email' => '<strong>' . self::escape(mb_substr($name, 0, 1) . '***@' . $domain) . '</strong>',
        ]) . '</p>';
    }

    public function input()
    {
        $label = self::escape(self::text('field', ['length' => $this->setting('codeLength')]));
        return '<input type="text" name="' . self::FIELD . '" class="form-control input-lg form-control-lg text-center"'
            . ' inputmode="numeric" autocomplete="one-time-code" maxlength="' . ($this->setting('codeLength') + 3) . '"'
            . ' placeholder="' . $label . '" aria-label="' . $label . '" autofocus>';
    }

    /** What happened to the mail. Nothing is said when the code was simply sent or is already waiting. */
    public function status(array $sent)
    {
        $kinds = ['renewed' => 'success', 'wait' => 'warning', 'limit' => 'danger', 'failed' => 'danger'];
        return isset($kinds[$sent['state']])
            ? self::alert($kinds[$sent['state']], self::text($sent['state'], ['seconds' => $sent['seconds']]))
            : '';
    }

    /** The key in the link works once, so reloading the page does not send another mail. */
    public function resendLink()
    {
        $key = bin2hex(random_bytes(8));
        Session::set('email2faResend', $key);
        $query = array_filter($_GET, 'is_string');
        $query['email2faresend'] = $key;
        return '?' . http_build_query($query);
    }

    public function resendRequested()
    {
        static $asked = null;
        if ($asked === null) {
            $key = Session::get('email2faResend');
            $given = $_GET['email2faresend'] ?? '';
            $asked = is_string($given) && $given !== '' && is_string($key) && hash_equals($key, $given);
        }
        return $asked;
    }

    public function keepNotice($html)
    {
        Session::set('email2faNotice', $html);
    }

    public function takeNotice()
    {
        return (string) Session::getAndDelete('email2faNotice');
    }

    /* ---------- texts ---------- */

    public static function text($key, array $values = [])
    {
        try {
            $language = defined('ADMINAREA') ? \AdminLang::getName() : \Lang::getName();
        } catch (\Throwable $e) {
            $language = self::siteLanguage();
        }
        $text = self::words($language)[$key];
        foreach ($values as $name => $value) {
            $text = str_replace(':' . $name, (string) $value, $text);
        }
        return $text;
    }

    private static function siteLanguage()
    {
        return (string) \WHMCS\Config\Setting::getValue('Language');
    }

    private static function words($language)
    {
        static $loaded = [];
        $language = strtolower((string) $language) === 'turkish' ? 'turkish' : 'english';
        return $loaded[$language] ?? $loaded[$language] = require __DIR__ . '/../lang/' . $language . '.php';
    }

    public static function alert($kind, $text)
    {
        return '<div class="alert alert-' . $kind . '" role="alert">' . self::escape($text) . '</div>';
    }

    public static function escape($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
