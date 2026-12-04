<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

function nival_send_booking_notifications(array $booking): bool
{
    $host = trim(nival_config('mail_host', false));
    $username = trim(nival_config('mail_username', false));
    $password = nival_config('mail_password', false);
    $from = trim(nival_config('mail_from', false));
    $to = trim(nival_config('mail_to', false));
    $portValue = trim(nival_config('mail_port', false));
    $encryption = strtolower(trim(nival_config('mail_encryption', false)));

    if (
        $host === ''
        || $username === ''
        || $password === ''
        || $from === ''
    ) {
        error_log('Nival email notifications skipped: SMTP configuration is incomplete.');
        return false;
    }

    if ($to === '') {
        $to = 'vinlettanzania@gmail.com';
    }
    if ($portValue === '') {
        $portValue = '587';
    }

    $port = filter_var($portValue, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);

    if (
        filter_var($from, FILTER_VALIDATE_EMAIL) === false
        || filter_var($to, FILTER_VALIDATE_EMAIL) === false
        || $port === false
        || !in_array($encryption, ['tls', 'ssl'], true)
    ) {
        error_log('Nival email notifications skipped: SMTP configuration is invalid.');
        return false;
    }

    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoloadPath)) {
        error_log('Nival email notifications failed: PHPMailer dependency is missing.');
        return false;
    }
    require_once $autoloadPath;

    $fromName = trim(nival_config('mail_from_name', false));
    if ($fromName === '') {
        $fromName = 'Nival Travel & Tours';
    }

    $reference = (string) $booking['reference'];
    $customerName = (string) $booking['name'];
    $customerEmail = (string) $booking['email'];
    $destination = (string) $booking['destination'];
    $travellers = (string) $booking['travellers'];
    if ($travellers === '' || $travellers === '0') {
        $travellers = 'Not specified';
    }
    $startDate = (string) ($booking['start_date'] ?: 'Not provided');
    $endDate = (string) ($booking['end_date'] ?: 'Not provided');
    $message = (string) ($booking['message'] ?: 'Not provided');

    try {
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->SMTPAuth = true;
        $mailer->Username = $username;
        $mailer->Password = $password;
        $mailer->SMTPSecure = $encryption === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Port = $port;
        $mailer->Timeout = 10;
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->setFrom($from, $fromName);
        $mailer->isHTML(false);

        $mailer->addAddress($to);
        $mailer->Subject = 'New Nival travel enquiry ' . $reference;
        $mailer->Body = implode("\n", [
            'A new travel enquiry was received.',
            '',
            'Reference: ' . $reference,
            'Name: ' . $customerName,
            'Email: ' . $customerEmail,
            'Destination: ' . $destination,
            'Travellers: ' . $travellers,
            'Preferred start date: ' . $startDate,
            'Preferred end date: ' . $endDate,
            '',
            'Message:',
            $message,
        ]);
        $mailer->send();

        $mailer->clearAllRecipients();
        $mailer->addAddress($customerEmail, $customerName);
        $mailer->Subject = 'Nival received your enquiry ' . $reference;
        $mailer->Body = implode("\n", [
            'Hello ' . $customerName . ',',
            '',
            'Nival Travel & Tours has received your travel enquiry.',
            'Your reference is ' . $reference . '.',
            '',
            'This confirms that we received your enquiry; it is not a confirmed booking.',
            'Please keep this reference and contact us if you need to follow up.',
            '',
            'Nival Travel & Tours',
            'vinlettanzania@gmail.com',
            '0754070088',
        ]);
        $mailer->send();

        return true;
    } catch (MailException $error) {
        error_log(
            'Nival email notification delivery failed for reference '
            . $reference
            . ': '
            . $error->getMessage()
        );
        return false;
    }
}
