<?php
/**
 * Store SMTP Mailer & Inquiry Email Delivery Helper
 * Wishlist Store E-Commerce Platform
 */

declare(strict_types=1);

/**
 * Zero-dependency RFC-compliant SMTP Client (supports Gmail STARTTLS/587 & SSL/465)
 */
class StoreSmtpMailer
{
    private string $host;
    private int $port;
    private string $encryption;
    private string $username;
    private string $password;
    private int $timeout;

    public function __construct(
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $password,
        int $timeout = 15
    ) {
        $this->host = trim($host);
        $this->port = $port > 0 ? $port : 587;
        $this->encryption = strtolower(trim($encryption));
        $this->username = trim($username);

        // Google App Passwords are often copied with spaces ("abcd efgh ijkl mnop")
        $trimmedPass = trim($password);
        $strippedPass = preg_replace('/\s+/', '', $trimmedPass);
        if (
            stripos($this->host, 'gmail') !== false &&
            is_string($strippedPass) &&
            strlen($strippedPass) === 16
        ) {
            $trimmedPass = $strippedPass;
        }
        $this->password = $trimmedPass;
        $this->timeout = $timeout;
    }

    /**
     * Send an email via authenticated SMTP
     *
     * @return array{sent: bool, error: string}
     */
    public function send(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody,
        string $textBody = '',
        string $replyToEmail = '',
        string $replyToName = ''
    ): array {
        if ($this->host === '' || $this->username === '' || $this->password === '') {
            return [
                'sent'  => false,
                'error' => 'SMTP credentials are incomplete. Please configure your Gmail App Password in Admin Settings.'
            ];
        }

        $remote = ($this->encryption === 'ssl' ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->port;

        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ]
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT, $context);

        if (!$socket) {
            return [
                'sent'  => false,
                'error' => "Could not connect to SMTP server ({$this->host}:{$this->port}): {$errstr} ({$errno})"
            ];
        }

        stream_set_timeout($socket, $this->timeout);

        try {
            $this->expectCode($socket, '220', 'Server greeting');

            $serverHost = preg_replace('/[^a-zA-Z0-9.-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') ?: 'localhost';
            $this->sendCommand($socket, "EHLO {$serverHost}", '250', 'EHLO');

            if ($this->encryption === 'tls') {
                $this->sendCommand($socket, 'STARTTLS', '220', 'STARTTLS');
                $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!@stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
                    throw new RuntimeException('Failed to negotiate TLS encryption with SMTP server.');
                }
                $this->sendCommand($socket, "EHLO {$serverHost}", '250', 'EHLO after STARTTLS');
            }

            // AUTH LOGIN
            $this->sendCommand($socket, 'AUTH LOGIN', '334', 'AUTH LOGIN');
            $this->sendCommand($socket, base64_encode($this->username), '334', 'SMTP Username');
            $this->sendCommand($socket, base64_encode($this->password), '235', 'SMTP Authentication');

            $envelopeFrom = $this->sanitizeAddress($fromEmail !== '' ? $fromEmail : $this->username);
            $envelopeTo   = $this->sanitizeAddress($toEmail);

            $this->sendCommand($socket, "MAIL FROM:<{$envelopeFrom}>", '250', 'MAIL FROM');
            $this->sendCommand($socket, "RCPT TO:<{$envelopeTo}>", '250', 'RCPT TO');
            $this->sendCommand($socket, 'DATA', '354', 'DATA');

            $mimeMessage = $this->buildMimeMessage(
                $envelopeFrom,
                $fromName,
                $envelopeTo,
                $subject,
                $htmlBody,
                $textBody,
                $replyToEmail,
                $replyToName
            );

            // Dot-stuff lines beginning with '.' and normalize CRLF
            $mimeMessage = str_replace(["\r\n", "\r"], "\n", $mimeMessage);
            $mimeMessage = preg_replace('/^\./m', '..', $mimeMessage);
            $mimeMessage = str_replace("\n", "\r\n", $mimeMessage);

            fwrite($socket, $mimeMessage . "\r\n.\r\n");
            $this->expectCode($socket, '250', 'Message body delivery');

            @fwrite($socket, "QUIT\r\n");
            fclose($socket);

            return ['sent' => true, 'error' => ''];
        } catch (Throwable $e) {
            if (is_resource($socket)) {
                @fclose($socket);
            }
            return ['sent' => false, 'error' => $e->getMessage()];
        }
    }

    private function sendCommand($socket, string $command, string $expectedCode, string $stage): string
    {
        fwrite($socket, $command . "\r\n");
        return $this->expectCode($socket, $expectedCode, $stage);
    }

    private function expectCode($socket, string $expectedCode, string $stage): string
    {
        $response = '';
        while (($line = fgets($socket, 2048)) !== false) {
            $response .= $line;
            // Multi-line SMTP responses have '-' at pos 3; final line has ' ' or ends
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        if ($response === '') {
            throw new RuntimeException("Empty response from SMTP server during {$stage}.");
        }

        $actualCode = substr(trim($response), 0, 3);
        if ($actualCode !== $expectedCode) {
            $cleanResp = trim(preg_replace('/\s+/', ' ', $response));
            throw new RuntimeException("SMTP error at {$stage}: expected {$expectedCode}, got {$cleanResp}");
        }

        return $response;
    }

    private function sanitizeHeader(string $value): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', $value));
    }

    private function sanitizeAddress(string $email): string
    {
        $clean = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
        return $clean !== false ? $clean : '';
    }

    private function encodeHeaderText(string $text): string
    {
        $clean = $this->sanitizeHeader($text);
        if ($clean === '') {
            return '';
        }
        return '=?UTF-8?B?' . base64_encode($clean) . '?=';
    }

    private function buildMimeMessage(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody,
        string $textBody,
        string $replyToEmail,
        string $replyToName
    ): string {
        $boundary = 'wl_' . bin2hex(random_bytes(12));
        $encodedFromName = $fromName !== '' ? $this->encodeHeaderText($fromName) . ' ' : '';
        $plainText = $textBody !== '' ? $textBody : trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)));

        $headers = [
            'Date: ' . date('r'),
            'From: ' . $encodedFromName . "<{$fromEmail}>",
            'To: ' . "<{$toEmail}>",
            'Subject: ' . $this->encodeHeaderText($subject),
            'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . (parse_url(BASE_URL, PHP_URL_HOST) ?: 'wishliststore.local') . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $cleanReplyTo = $this->sanitizeAddress($replyToEmail);
        if ($cleanReplyTo !== '' && filter_var($cleanReplyTo, FILTER_VALIDATE_EMAIL)) {
            $encodedReplyName = $replyToName !== '' ? $this->encodeHeaderText($replyToName) . ' ' : '';
            $headers[] = 'Reply-To: ' . $encodedReplyName . "<{$cleanReplyTo}>";
        }

        $body = implode("\r\n", $headers) . "\r\n\r\n";

        // Plain-text part
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($plainText)) . "\r\n";

        // HTML part
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";

        $body .= "--{$boundary}--\r\n";

        return $body;
    }
}

/**
 * Send a store email using database SMTP configuration
 *
 * @return array{sent: bool, error: string}
 */
function send_store_email(
    PDO $pdo,
    string $toEmail,
    string $subject,
    string $htmlBody,
    string $textBody = '',
    string $replyToEmail = '',
    string $replyToName = ''
): array {
    $settings = get_all_store_settings($pdo, true);

    $smtpHost = $settings['smtp_host'] ?? 'smtp.gmail.com';
    $smtpPort = (int)($settings['smtp_port'] ?? 587);
    $smtpEnc  = $settings['smtp_encryption'] ?? 'tls';
    $smtpUser = $settings['smtp_username'] ?: ($settings['store_email'] ?? '');
    $smtpPass = $settings['smtp_password'] ?? '';
    $fromName = $settings['smtp_from_name'] ?: ($settings['store_name'] ?? 'Wishlist Fashion Store');

    if ($smtpPass !== '' && $smtpUser !== '') {
        $mailer = new StoreSmtpMailer($smtpHost, $smtpPort, $smtpEnc, $smtpUser, $smtpPass);
        return $mailer->send(
            $smtpUser,
            $fromName,
            $toEmail,
            $subject,
            $htmlBody,
            $textBody,
            $replyToEmail,
            $replyToName
        );
    }

    // Fallback to native PHP mail() ONLY if system sendmail_path is explicitly configured
    $sendmailPath = trim((string)ini_get('sendmail_path'));
    if ($sendmailPath !== '') {
        $fromEmail = $smtpUser !== '' ? $smtpUser : $toEmail;
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $fromName . " <{$fromEmail}>",
        ];
        if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . $replyToEmail;
        }
        $ok = @mail($toEmail, $subject, $htmlBody, implode("\r\n", $headers));
        return [
            'sent'  => $ok,
            'error' => $ok ? '' : 'Local PHP mail() returned false.'
        ];
    }

    return [
        'sent'  => false,
        'error' => 'Gmail SMTP App Password is not configured yet in Admin Panel -> Settings.'
    ];
}

/**
 * Send Contact Page Inquiry Email to Store Owner's Mailbox
 *
 * @return array{sent: bool, error: string}
 */
function send_contact_inquiry_email(
    PDO $pdo,
    string $senderName,
    string $senderEmail,
    string $subject,
    string $messageText
): array {
    $toEmail = get_store_setting($pdo, 'store_email', 'smitakumari6205@gmail.com');
    $storeName = get_store_setting($pdo, 'store_name', 'Wishlist Fashion Store');

    $safeName    = htmlspecialchars($senderName, ENT_QUOTES, 'UTF-8');
    $safeEmail   = htmlspecialchars($senderEmail, ENT_QUOTES, 'UTF-8');
    $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $safeMessage = nl2br(htmlspecialchars($messageText, ENT_QUOTES, 'UTF-8'));
    $sentTime    = date('M j, Y \a\t g:i A');

    $emailSubject = "[{$storeName} Inquiry] {$subject}";

    $htmlBody = "
    <div style=\"font-family: Arial, Helvetica, sans-serif; max-width: 600px; margin: 0 auto; background: #F7F7FA; padding: 24px; border-radius: 12px;\">
      <div style=\"background: #6C4AB6; color: #FFFFFF; padding: 20px 24px; border-radius: 10px 10px 0 0;\">
        <h2 style=\"margin: 0; font-size: 18px;\">New Customer Inquiry</h2>
        <p style=\"margin: 6px 0 0; font-size: 13px; opacity: 0.9;\">{$storeName} &bull; {$sentTime}</p>
      </div>
      <div style=\"background: #FFFFFF; padding: 24px; border: 1px solid #E8E8F0; border-top: none; border-radius: 0 0 10px 10px;\">
        <table style=\"width: 100%; border-collapse: collapse; margin-bottom: 18px;\">
          <tr>
            <td style=\"padding: 8px 0; color: #64748B; font-size: 13px; width: 110px;\"><strong>From:</strong></td>
            <td style=\"padding: 8px 0; color: #1E293B; font-size: 14px;\">{$safeName}</td>
          </tr>
          <tr>
            <td style=\"padding: 8px 0; color: #64748B; font-size: 13px;\"><strong>Email:</strong></td>
            <td style=\"padding: 8px 0; font-size: 14px;\"><a href=\"mailto:{$safeEmail}\" style=\"color: #6C4AB6;\">{$safeEmail}</a></td>
          </tr>
          <tr>
            <td style=\"padding: 8px 0; color: #64748B; font-size: 13px;\"><strong>Subject:</strong></td>
            <td style=\"padding: 8px 0; color: #1E293B; font-size: 14px;\"><strong>{$safeSubject}</strong></td>
          </tr>
        </table>

        <div style=\"background: #F8FAFC; border-left: 4px solid #6C4AB6; padding: 16px; border-radius: 6px; color: #1E293B; font-size: 14px; line-height: 1.6;\">
          {$safeMessage}
        </div>

        <p style=\"margin: 20px 0 0; font-size: 12px; color: #64748B;\">
          Tip: You can reply directly to this email to respond to <strong>{$safeName}</strong> ({$safeEmail}).
        </p>
      </div>
    </div>";

    $textBody = "New Customer Inquiry from {$storeName}\n"
              . "----------------------------------------\n"
              . "From: {$senderName} <{$senderEmail}>\n"
              . "Subject: {$subject}\n"
              . "Date: {$sentTime}\n\n"
              . "Message:\n{$messageText}\n";

    return send_store_email($pdo, $toEmail, $emailSubject, $htmlBody, $textBody, $senderEmail, $senderName);
}
