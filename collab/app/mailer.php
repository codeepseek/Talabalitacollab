<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Load PHPMailer via Composer autoloader or direct source fallback.
 */
function mailer_load_library(): bool
{
    if (class_exists(PHPMailer::class)) {
        return true;
    }

    $autoload = ROOT_PATH . '/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
        if (class_exists(PHPMailer::class)) {
            return true;
        }
    }

    $srcDir = ROOT_PATH . '/vendor/phpmailer/phpmailer/src';
    if (is_file($srcDir . '/PHPMailer.php')) {
        require_once $srcDir . '/Exception.php';
        require_once $srcDir . '/PHPMailer.php';
        require_once $srcDir . '/SMTP.php';
        return class_exists(PHPMailer::class);
    }

    return false;
}

/**
 * Strip CR/LF/NUL characters to prevent SMTP header injection.
 */
function mail_clean_header(string $value, int $maxLength = 200): string
{
    $cleaned = str_replace(["\r", "\n", "\0"], ' ', $value);
    $cleaned = trim((string) (preg_replace('/\s+/', ' ', $cleaned) ?? $cleaned));
    return mb_substr($cleaned, 0, $maxLength);
}

/**
 * Resolve active SMTP configuration from config.php / config.local.php
 * merged with Admin > Settings overrides stored in site_settings.
 */
function mailer_config(?array $override = null): array
{
    $cfg = [
        'enabled'          => (bool) MAIL_ENABLED,
        'driver'           => strtolower((string) MAIL_DRIVER),
        'host'             => trim((string) MAIL_HOST),
        'port'             => (int) MAIL_PORT,
        'encryption'       => strtolower(trim((string) MAIL_ENCRYPTION)),
        'username'         => trim((string) MAIL_USERNAME),
        'password'         => (string) MAIL_PASSWORD,
        'from_email'       => trim((string) MAIL_FROM),
        'from_name'        => trim((string) MAIL_FROM_NAME),
        'to_email'         => trim((string) MAIL_TO),
        'timeout'          => max(5, (int) MAIL_TIMEOUT),
        'dkim_domain'      => trim((string) MAIL_DKIM_DOMAIN),
        'dkim_selector'    => trim((string) MAIL_DKIM_SELECTOR),
        'dkim_private_key' => trim((string) MAIL_DKIM_PRIVATE_KEY),
        'dkim_passphrase'  => (string) MAIL_DKIM_PASSPHRASE,
    ];

    // Load admin-managed SMTP settings from site_settings when available.
    try {
        if (function_exists('site_setting') && site_setting('smtp_configured') === '1') {
            $cfg['enabled'] = site_setting('smtp_enabled') === '1';

            $dbHost = trim(site_setting('smtp_host'));
            if ($dbHost !== '') {
                $cfg['host'] = $dbHost;
            }

            $dbPort = (int) site_setting('smtp_port');
            if ($dbPort >= 1 && $dbPort <= 65535) {
                $cfg['port'] = $dbPort;
            }

            $dbEncryption = strtolower(trim(site_setting('smtp_encryption')));
            if (in_array($dbEncryption, ['tls', 'ssl', 'none', ''], true)) {
                $cfg['encryption'] = $dbEncryption === 'none' ? '' : $dbEncryption;
            }

            $dbUser = trim(site_setting('smtp_username'));
            if ($dbUser !== '') {
                $cfg['username'] = $dbUser;
            }

            $dbPass = site_setting('smtp_password');
            if ($dbPass !== '') {
                $cfg['password'] = $dbPass;
            }

            $dbFromEmail = trim(site_setting('smtp_from_email'));
            if ($dbFromEmail !== '') {
                $cfg['from_email'] = $dbFromEmail;
            }

            $dbFromName = trim(site_setting('smtp_from_name'));
            if ($dbFromName !== '') {
                $cfg['from_name'] = $dbFromName;
            }

            $dbToEmail = trim(site_setting('smtp_to_email'));
            if ($dbToEmail !== '') {
                $cfg['to_email'] = $dbToEmail;
            }
        }
    } catch (Throwable $e) {
        // Ignore DB lookup errors during CLI/pre-install runs and fall back to constants.
    }

    if ($override) {
        $cfg = array_merge($cfg, $override);
    }

    if ($cfg['to_email'] === '' || !valid_email($cfg['to_email'])) {
        $cfg['to_email'] = APP_EMAIL;
    }
    if ($cfg['from_name'] === '') {
        $cfg['from_name'] = APP_NAME;
    }

    return $cfg;
}

function mailer_is_enabled(): bool
{
    $cfg = mailer_config();
    if (!$cfg['enabled']) {
        return false;
    }
    if ($cfg['driver'] === 'smtp') {
        return $cfg['host'] !== '';
    }
    return true;
}

function mailer_admin_recipient(): string
{
    $cfg = mailer_config();
    return $cfg['to_email'] !== '' ? $cfg['to_email'] : APP_EMAIL;
}

/**
 * Resolve an SPF/DKIM/DMARC-aligned From address.
 * Never forge visitor addresses in From; put visitors in Reply-To instead.
 */
function mailer_resolve_from(array $cfg): string
{
    $from = trim((string) ($cfg['from_email'] ?? ''));
    $user = trim((string) ($cfg['username'] ?? ''));
    $host = strtolower(trim((string) ($cfg['host'] ?? '')));

    $isGmailSmtp     = $host === 'smtp.gmail.com' || $host === 'smtp.googlemail.com';
    $isPersonalGmail = str_ends_with(strtolower($user), '@gmail.com') || str_ends_with(strtolower($user), '@googlemail.com');

    // When sending through a personal Gmail SMTP account, From must match the
    // authenticated Gmail address (unless using a verified "Send mail as" alias)
    // to keep SPF, DKIM, and DMARC aligned.
    if ($isGmailSmtp && $isPersonalGmail && valid_email($user)) {
        if ($from === '' || !valid_email($from) || strtolower($from) === 'contact@talabalita.com' || strtolower($from) === 'no-reply@talabalita.com') {
            return $user;
        }
    }

    if (valid_email($from)) {
        return $from;
    }
    if (valid_email($user)) {
        return $user;
    }

    return APP_EMAIL;
}

/**
 * Extract the domain part of an email address for Message-ID / HELO alignment.
 */
function mailer_email_domain(string $email): string
{
    $parts = explode('@', $email);
    $domain = strtolower(trim((string) ($parts[1] ?? '')));
    if ($domain !== '' && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) {
        return $domain;
    }
    return 'talabalita.com';
}

/**
 * Log mail failures to storage/logs/mail.log without exposing secrets.
 */
function log_mail_event(string $level, string $message, array $context = []): void
{
    $dir = ROOT_PATH . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    unset($context['password'], $context['smtp_password'], $context['dkim_private_key'], $context['dkim_passphrase']);

    $suffix = $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
    $line = sprintf("[%s] [%s] %s%s\n", date('c'), strtoupper($level), $message, $suffix);
    @file_put_contents($dir . '/mail.log', $line, FILE_APPEND);
}

/**
 * Build a clean, lightweight, conversational HTML email designed for
 * Gmail's Primary inbox (text-first, minimal markup, no marketing clutter).
 */
function mail_render_clean_html(string $textBody, array $options = []): string
{
    $intro  = trim((string) ($options['intro'] ?? ''));
    $fields = is_array($options['fields'] ?? null) ? $options['fields'] : [];
    $footer = trim((string) ($options['footer'] ?? ''));

    $chunks = [];

    if ($intro !== '') {
        $chunks[] = '<p style="margin:0 0 14px 0;">' . nl2br(e($intro)) . '</p>';
    }

    if ($fields) {
        $rows = '';
        foreach ($fields as $field) {
            $label = trim((string) ($field['label'] ?? ''));
            $value = trim((string) ($field['value'] ?? ''));
            if ($label === '' || $value === '') {
                continue;
            }
            $rows .= '<tr>'
                . '<td style="padding:4px 12px 4px 0;color:#52525b;vertical-align:top;white-space:nowrap;"><strong>' . e($label) . ':</strong></td>'
                . '<td style="padding:4px 0;color:#18181b;vertical-align:top;">' . nl2br(e($value)) . '</td>'
                . '</tr>';
        }
        if ($rows !== '') {
            $chunks[] = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 16px 0;border-collapse:collapse;font-size:15px;line-height:1.5;">' . $rows . '</table>';
        }
    }

    $bodyMessage = trim((string) ($options['message'] ?? ''));
    if ($bodyMessage !== '') {
        $chunks[] = '<div style="margin:0 0 16px 0;padding:12px 14px;background-color:#f8fafc;border-left:3px solid #cbd5e1;color:#18181b;">'
            . nl2br(e($bodyMessage))
            . '</div>';
    } elseif (!$fields && $intro === '') {
        $paragraphs = preg_split('/\R{2,}/', trim($textBody)) ?: [];
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph !== '') {
                $chunks[] = '<p style="margin:0 0 14px 0;">' . nl2br(e($paragraph)) . '</p>';
            }
        }
    }

    if ($footer !== '') {
        $chunks[] = '<p style="margin:18px 0 0 0;font-size:13px;color:#64748b;">' . nl2br(e($footer)) . '</p>';
    }

    return '<!DOCTYPE html>'
        . '<html lang="en">'
        . '<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>'
        . '<body style="margin:0;padding:20px;background-color:#ffffff;color:#18181b;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.6;">'
        . '<div style="max-width:600px;margin:0 auto;">'
        . implode("\n", $chunks)
        . '</div>'
        . '</body>'
        . '</html>';
}

/**
 * Build a configured PHPMailer instance optimized for Gmail Primary deliverability.
 *
 * @throws RuntimeException|PHPMailerException
 */
function mailer_build(
    string $to,
    string $subject,
    string $textBody,
    array $options = [],
    ?array $configOverride = null
): PHPMailer {
    if (!mailer_load_library()) {
        throw new RuntimeException('PHPMailer library is missing. Run "composer install" inside collab/.');
    }

    $cfg = mailer_config($configOverride);

    $toEmail = mail_clean_header($to, 190);
    if (!valid_email($toEmail)) {
        throw new InvalidArgumentException('Invalid recipient email address.');
    }

    $fromEmail = mail_clean_header(mailer_resolve_from($cfg), 190);
    if (!valid_email($fromEmail)) {
        throw new RuntimeException('Invalid From email address in mail configuration.');
    }

    $fromName = mail_clean_header((string) ($cfg['from_name'] ?: APP_NAME), 120);
    $toName   = mail_clean_header((string) ($options['to_name'] ?? ''), 120);
    $cleanSub = mail_clean_header($subject, 180);
    $domain   = mailer_email_domain($fromEmail);

    $mail = new PHPMailer(true);

    // UTF-8 + Quoted-Printable keeps symbols like ₱ intact and RFC-compliant.
    $mail->CharSet  = PHPMailer::CHARSET_UTF8;
    $mail->Encoding = PHPMailer::ENCODING_QUOTED_PRINTABLE;

    // Omit default "X-Mailer: PHPMailer ..." header and set a valid domain
    // hostname so EHLO and Message-ID align with the sending domain.
    $mail->XMailer  = ' ';
    $mail->Hostname = $domain;

    // Transport setup: authenticated SMTP over TLS/SSL by default.
    if ($cfg['driver'] === 'smtp') {
        if ($cfg['host'] === '') {
            throw new RuntimeException('SMTP host is not configured.');
        }

        $mail->isSMTP();
        $mail->Host     = $cfg['host'];
        $mail->Port     = (int) ($cfg['port'] ?: 587);
        $mail->Timeout  = (int) ($cfg['timeout'] ?: 15);
        $mail->SMTPAuth = ($cfg['username'] !== '' || $cfg['password'] !== '');

        if ($mail->SMTPAuth) {
            $mail->Username = $cfg['username'];
            $mail->Password = $cfg['password'];
        }

        $encryption = strtolower((string) $cfg['encryption']);
        if ($encryption === 'ssl' || $encryption === 'smtps') {
            $mail->SMTPSecure  = PHPMailer::ENCRYPTION_SMTPS;
            $mail->SMTPAutoTLS = true;
        } elseif ($encryption === 'tls' || $encryption === 'starttls') {
            $mail->SMTPSecure  = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->SMTPAutoTLS = true;
        } else {
            $mail->SMTPSecure  = '';
            $mail->SMTPAutoTLS = false;
        }
    } else {
        $mail->isMail();
    }

    // Strict From + Envelope Return-Path alignment (SPF & DMARC alignment).
    $mail->setFrom($fromEmail, $fromName);
    $mail->Sender = $fromEmail;

    // Add recipient.
    $mail->addAddress($toEmail, $toName);

    // Put visitor/client email in Reply-To instead of forging From.
    $replyTo = mail_clean_header((string) ($options['reply_to'] ?? ''), 190);
    if ($replyTo !== '' && valid_email($replyTo)) {
        $replyToName = mail_clean_header((string) ($options['reply_to_name'] ?? ''), 120);
        $mail->addReplyTo($replyTo, $replyToName);
    }

    // Optional native DKIM signing if keys are configured.
    if (
        $cfg['dkim_domain'] !== ''
        && $cfg['dkim_selector'] !== ''
        && $cfg['dkim_private_key'] !== ''
    ) {
        $mail->DKIM_domain     = $cfg['dkim_domain'];
        $mail->DKIM_selector   = $cfg['dkim_selector'];
        $mail->DKIM_passphrase = $cfg['dkim_passphrase'];
        $mail->DKIM_identity   = $fromEmail;

        if (str_contains($cfg['dkim_private_key'], 'BEGIN')) {
            $mail->DKIM_private_string = $cfg['dkim_private_key'];
        } elseif (is_file($cfg['dkim_private_key'])) {
            $mail->DKIM_private = $cfg['dkim_private_key'];
        }
    }

    // Multipart/alternative: clean conversational HTML + matching plain text.
    $htmlBody = isset($options['html']) && is_string($options['html']) && trim($options['html']) !== ''
        ? $options['html']
        : mail_render_clean_html($textBody, $options);

    $mail->Subject = $cleanSub;
    $mail->isHTML(true);
    $mail->Body    = $htmlBody;
    $mail->AltBody = str_replace(["\r\n", "\r"], "\n", trim($textBody));

    return $mail;
}

/**
 * Send an email through PHPMailer SMTP.
 *
 * Returns ['ok' => true, 'error' => ''] on success, or ['ok' => false, 'error' => '...'] on failure.
 */
function send_mail(string $to, string $subject, string $textBody, array $options = []): array
{
    $configOverride = isset($options['config']) && is_array($options['config']) ? $options['config'] : null;
    $forceSend      = !empty($options['force']);
    $cfg            = mailer_config($configOverride);

    if (!$forceSend && !$cfg['enabled']) {
        return ['ok' => false, 'error' => 'Email sending is disabled.'];
    }

    try {
        $mail = mailer_build($to, $subject, $textBody, $options, $configOverride);
        $mail->send();

        log_mail_event('info', 'Email sent', [
            'to'      => $to,
            'subject' => $subject,
            'host'    => $cfg['host'],
            'port'    => $cfg['port'],
        ]);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        $error = $e->getMessage();
        log_mail_event('error', 'Email failed: ' . $error, [
            'to'      => $to,
            'subject' => $subject,
            'host'    => $cfg['host'],
            'port'    => $cfg['port'],
        ]);

        return ['ok' => false, 'error' => $error];
    }
}
