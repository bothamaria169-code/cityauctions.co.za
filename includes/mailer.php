<?php
declare(strict_types=1);

/* Outgoing email. With no SMTP host set, emails are written to storage/mail.log so nothing is lost while testing. */

function mail_wrap(string $bodyHtml): string
{
    return '<div style="font-family:Arial,sans-serif;font-size:15px;line-height:1.5;color:#101216;max-width:600px">'
        . '<div style="background:#101216;color:#ffd60a;padding:14px 18px;font-weight:bold;letter-spacing:1px">CITY AUCTIONS</div>'
        . '<div style="padding:18px;border:1px solid #dcdad2;border-top:0">' . $bodyHtml . '</div>'
        . '<p style="font-size:12px;color:#6c717b;padding:0 18px">City Auctions · ' . htmlspecialchars((string) secret('site_url', '')) . '</p></div>';
}

function send_mail(string $to, string $subject, string $bodyHtml, ?string $replyTo = null): bool
{
    $host = (string) get_setting('smtp_host', '');
    $from = (string) get_setting('mail_from', 'hello@cityauctions.co.za');
    $html = mail_wrap($bodyHtml);
    $autoload = __DIR__ . '/../vendor/autoload.php';

    if ($host === '' || !is_file($autoload)) {
        $line = '[' . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject | " . trim(preg_replace('/\s+/', ' ', strip_tags($bodyHtml)) ?? '') . "\n";
        @file_put_contents(__DIR__ . '/../storage/mail.log', $line, FILE_APPEND | LOCK_EX);
        return true;
    }

    require_once $autoload;
    try {
        $m = new PHPMailer\PHPMailer\PHPMailer(true);
        $m->isSMTP();
        $m->Host = $host;
        $m->Port = (int) get_setting('smtp_port', '465');
        $m->SMTPAuth = true;
        $m->Username = (string) get_setting('smtp_user', '');
        $m->Password = (string) get_setting('smtp_pass', '');
        $m->SMTPSecure = $m->Port === 465 ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $m->CharSet = 'UTF-8';
        $m->Timeout = 12;
        $m->setFrom($from, SITE_NAME);
        $m->addAddress($to);
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $m->addReplyTo($replyTo);
        }
        $m->isHTML(true);
        $m->Subject = $subject;
        $m->Body = $html;
        $m->AltBody = trim(strip_tags(str_replace(['<br>', '</p>'], "\n", $bodyHtml)));
        $m->send();
        return true;
    } catch (Throwable $ex) {
        error_log('Mail failed: ' . $ex->getMessage());
        @file_put_contents(__DIR__ . '/../storage/mail.log', '[' . date('Y-m-d H:i:s') . "] FAILED TO: $to | $subject | " . $ex->getMessage() . "\n", FILE_APPEND | LOCK_EX);
        return false;
    }
}
