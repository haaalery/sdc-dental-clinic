<?php
/**
 * SDC Dental Care Management System
 * Lightweight Dependency-Free SMTP Emailer (STARTTLS / SSL + HTML Templates)
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/mail.php';

class Mailer {
    /**
     * Send an HTML email over SMTP. Fails soft when MAIL_ENABLED is false or unconfigured.
     */
    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody): array {
        $toEmail = trim($toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['sent' => false, 'reason' => 'Invalid recipient email address.'];
        }
        if (!MAIL_ENABLED || MAIL_SMTP_PASS === '') {
            return ['sent' => false, 'reason' => 'SMTP credentials not configured (set SDC_MAIL_PASS).'];
        }

        $host = MAIL_HOST;
        $port = MAIL_PORT;
        $remote = (MAIL_ENCRYPTION === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $errno = 0;
        $errstr = '';

        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client($remote, $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
        if (!$socket) {
            return ['sent' => false, 'reason' => "SMTP connection failed: {$errstr} ({$errno})"];
        }

        stream_set_timeout($socket, 8);

        try {
            self::expectCode($socket, 220);
            $ehloHost = gethostname() ?: 'localhost';
            self::writeLine($socket, "EHLO {$ehloHost}");
            self::expectCode($socket, 250);

            if (MAIL_ENCRYPTION === 'tls') {
                self::writeLine($socket, 'STARTTLS');
                self::expectCode($socket, 220);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception('Unable to negotiate STARTTLS.');
                }
                self::writeLine($socket, "EHLO {$ehloHost}");
                self::expectCode($socket, 250);
            }

            self::writeLine($socket, 'AUTH LOGIN');
            self::expectCode($socket, 334);
            self::writeLine($socket, base64_encode(MAIL_SMTP_USER));
            self::expectCode($socket, 334);
            self::writeLine($socket, base64_encode(MAIL_SMTP_PASS));
            self::expectCode($socket, 235);

            self::writeLine($socket, 'MAIL FROM:<' . MAIL_FROM_EMAIL . '>');
            self::expectCode($socket, 250);
            self::writeLine($socket, 'RCPT TO:<' . $toEmail . '>');
            self::expectCode($socket, 250);

            self::writeLine($socket, 'DATA');
            self::expectCode($socket, 354);

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $safeFromName = str_replace(["\r", "\n"], '', MAIL_FROM_NAME);
            $safeToName = str_replace(["\r", "\n"], '', $toName);

            $headers = [
                'Date: ' . date('r'),
                'From: ' . $safeFromName . ' <' . MAIL_FROM_EMAIL . '>',
                'To: ' . ($safeToName !== '' ? "{$safeToName} <{$toEmail}>" : $toEmail),
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
            self::writeLine($socket, $payload);
            self::expectCode($socket, 250);

            self::writeLine($socket, 'QUIT');
            fclose($socket);
            return ['sent' => true, 'reason' => 'Email sent.'];
        } catch (Throwable $e) {
            @fclose($socket);
            error_log('SDC Mailer error: ' . $e->getMessage());
            return ['sent' => false, 'reason' => $e->getMessage()];
        }
    }

    /**
     * Build consistent SDC Dental Care HTML email wrapper
     */
    public static function renderLayout(string $title, string $bodyHtml): string {
        $safeTitle = htmlspecialchars($title);
        return '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#F7F6F2;font-family:Arial,Helvetica,sans-serif;color:#1c1917;">
            <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #E5E1D8;">
                <div style="background:#0C0B0A;color:#ffffff;padding:20px 24px;">
                    <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#a8a29e;">SDC DENTAL CARE</div>
                    <h2 style="margin:6px 0 0;font-size:20px;font-weight:700;color:#ffffff;">' . $safeTitle . '</h2>
                </div>
                <div style="padding:24px;font-size:14px;line-height:1.6;color:#292524;">' . $bodyHtml . '</div>
                <div style="padding:16px 24px;background:#EFECE6;border-top:1px solid #E5E1D8;font-size:11px;color:#57534e;">
                    <strong>SDC Dental Care</strong> &middot; Downtown (Centro Capital Bldg, Campaner St.) &amp; Tugbungan (Morning Breeze), Zamboanga City<br>
                    Mon - Sat &middot; 9:00 AM - 5:00 PM &middot; Sunday Closed &middot; <a href="mailto:sdcsmiledental@gmail.com" style="color:#1c1917;">sdcsmiledental@gmail.com</a>
                </div>
            </div>
        </body></html>';
    }

    public static function sendBookingReceived(array $appointment, ?string $email = null): array {
        $toEmail = trim((string)($email ?: ($appointment['patient_email'] ?? '')));
        if ($toEmail === '') {
            return ['sent' => false, 'reason' => 'No patient email provided.'];
        }
        $name = trim((string)($appointment['display_patient_name'] ?? $appointment['guest_name'] ?? 'Valued Patient'));
        $code = htmlspecialchars((string)($appointment['appointment_code'] ?? ''));
        $date = !empty($appointment['appointment_date']) ? date('F j, Y', strtotime($appointment['appointment_date'])) : '';
        $time = !empty($appointment['appointment_time']) ? date('h:i A', strtotime($appointment['appointment_time'])) : '';
        $branch = htmlspecialchars((string)($appointment['branch_name'] ?? 'SDC Dental Care'));

        $body = "<p>Hi <strong>" . htmlspecialchars($name) . "</strong>,</p>
            <p>We received your online appointment request at <strong>{$branch}</strong>.</p>
            <p style=\"background:#FAF9F5;border:1px solid #E5E1D8;padding:12px 16px;\">
                <strong>Reference:</strong> {$code}<br>
                <strong>Requested Schedule:</strong> {$date} at {$time}<br>
                <strong>Status:</strong> Pending Confirmation
            </p>
            <p>Our clinic team will review and confirm your slot shortly.</p>";

        return self::send($toEmail, $name, "Booking Request Received ({$code}) - SDC Dental Care", self::renderLayout('Appointment Request Received', $body));
    }

    public static function sendAppointmentConfirmed(array $appointment): array {
        $toEmail = trim((string)($appointment['patient_email'] ?? ''));
        if ($toEmail === '') {
            return ['sent' => false, 'reason' => 'No patient email on record.'];
        }
        $name = trim((string)(($appointment['first_name'] ?? '') . ' ' . ($appointment['last_name'] ?? '')));
        if ($name === '') {
            $name = (string)($appointment['guest_name'] ?? 'Valued Patient');
        }
        $code = htmlspecialchars((string)($appointment['appointment_code'] ?? ''));
        $date = !empty($appointment['appointment_date']) ? date('F j, Y', strtotime($appointment['appointment_date'])) : '';
        $time = !empty($appointment['appointment_time']) ? date('h:i A', strtotime($appointment['appointment_time'])) : '';
        $branch = htmlspecialchars((string)($appointment['branch_name'] ?? 'SDC Dental Care'));

        $body = "<p>Hi <strong>" . htmlspecialchars($name) . "</strong>,</p>
            <p>Your appointment at <strong>{$branch}</strong> is now <strong>Confirmed</strong>.</p>
            <p style=\"background:#FAF9F5;border:1px solid #E5E1D8;padding:12px 16px;\">
                <strong>Reference:</strong> {$code}<br>
                <strong>Schedule:</strong> {$date} at {$time}<br>
                <strong>Branch:</strong> {$branch}
            </p>
            <p>Please arrive 10 minutes before your scheduled time. Contact us at 09658355595 (Downtown) or 09976303973 (Tugbungan) if you need to reschedule.</p>";

        return self::send($toEmail, $name, "Appointment Confirmed ({$code}) - SDC Dental Care", self::renderLayout('Appointment Confirmed', $body));
    }

    public static function sendPaymentReceipt(array $receipt): array {
        $toEmail = trim((string)($receipt['patient_email'] ?? ''));
        if ($toEmail === '') {
            return ['sent' => false, 'reason' => 'No patient email on record.'];
        }
        $name = trim((string)($receipt['display_patient_name'] ?? 'Valued Patient'));
        $rctNum = htmlspecialchars((string)($receipt['receipt_number'] ?? ''));
        $amtPaid = number_format((float)($receipt['amount_paid'] ?? 0), 2);
        $remBal = !empty($receipt['invoice_id'])
            ? (float)($receipt['remaining_balance'] ?? 0)
            : (float)($receipt['plan_remaining_balance'] ?? 0);
        $remBalFmt = number_format($remBal, 2);

        $nextDueHtml = '';
        if (!empty($receipt['payment_plan_id']) && (float)($receipt['plan_remaining_balance'] ?? 0) > 0 && !empty($receipt['plan_next_due_date'])) {
            $nextAmt = number_format((float)($receipt['plan_next_due_amount'] ?? 0), 2);
            $nextDate = date('M d, Y', strtotime($receipt['plan_next_due_date']));
            $nextDueHtml = "<br><strong>Next Month Due ({$nextDate}):</strong> &#8369;{$nextAmt}";
        }

        $body = "<p>Hi <strong>" . htmlspecialchars($name) . "</strong>,</p>
            <p>Thank you for your payment at <strong>SDC Dental Care</strong>.</p>
            <p style=\"background:#FAF9F5;border:1px solid #E5E1D8;padding:12px 16px;\">
                <strong>Official Receipt:</strong> {$rctNum}<br>
                <strong>Amount Paid:</strong> &#8369;{$amtPaid} (" . htmlspecialchars((string)($receipt['payment_method'] ?? 'Cash')) . ")<br>
                <strong>Remaining Balance:</strong> &#8369;{$remBalFmt}{$nextDueHtml}
            </p>";

        return self::send($toEmail, $name, "Payment Receipt {$rctNum} - SDC Dental Care", self::renderLayout('Official Payment Receipt', $body));
    }

    private static function writeLine($socket, string $line): void {
        fwrite($socket, $line . "\r\n");
    }

    private static function expectCode($socket, int $expected): void {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        if ($code !== $expected) {
            throw new Exception("SMTP expected {$expected}, got: " . trim($response));
        }
    }
}
