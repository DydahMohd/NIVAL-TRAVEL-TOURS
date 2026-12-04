<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
nival_start_session();
$packageCatalog = require __DIR__ . '/package-catalog.php';

function respond_with_json(int $status, string $message, array $extra = []): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode(
        ['ok' => $status >= 200 && $status < 300, 'message' => $message] + $extra,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function submitted_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function is_valid_optional_date(string $value): bool
{
    if ($value === '') {
        return true;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && $date->format('Y-m-d') === $value
        && ($errors === false
            || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond_with_json(405, 'Use the booking form to send an enquiry.');
}

if (!nival_csrf_is_valid($_POST['_csrf'] ?? null)) {
    respond_with_json(403, 'Your session expired. Reload the page and try again.');
}

if (submitted_string('website') !== '') {
    respond_with_json(422, 'The enquiry could not be accepted.');
}

$name = submitted_string('name');
$email = submitted_string('email');
$packageKey = submitted_string('package');
if ($packageKey !== '' && !isset($packageCatalog[$packageKey])) {
    respond_with_json(422, 'The selected package is not available.');
}
$selectedPackage = $packageKey !== '' ? $packageCatalog[$packageKey] : null;
$destinationKey = $selectedPackage['destination'] ?? submitted_string('destination');
$travellerCount = $selectedPackage === null
    ? filter_var(
        submitted_string('travellers'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 100]]
    )
    : 0;
$startDate = submitted_string('start_date');
$endDate = submitted_string('end_date');
$message = $selectedPackage === null
    ? submitted_string('message')
    : implode("\n", [
        'Selected package: ' . $selectedPackage['title'],
        'Package details: ' . $selectedPackage['itinerary'],
        $selectedPackage['description'],
    ]);

$destinations = [
    'serengeti' => 'Serengeti',
    'zanzibar' => 'Zanzibar',
    'ngorongoro' => 'Ngorongoro',
    'other' => 'Other / not sure yet',
];
$destination = $selectedPackage['destination_label']
    ?? ($destinations[$destinationKey] ?? '');

if (
    preg_match('/\A.{1,120}\z/us', $name) !== 1
    || strlen($email) > 254
    || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    || !isset($destinations[$destinationKey])
    || ($selectedPackage === null && $travellerCount === false)
    || !is_valid_optional_date($startDate)
    || !is_valid_optional_date($endDate)
    || ($startDate !== '' && $endDate !== '' && $endDate < $startDate)
    || preg_match('/\A.{0,5000}\z/us', $message) !== 1
) {
    $validationMessage = $selectedPackage === null
        ? 'Check the required fields, email address, dates and traveller count.'
        : 'Check your name and email address and try again.';
    respond_with_json(422, $validationMessage);
}

try {
    $reference = 'NIV-' . strtoupper(bin2hex(random_bytes(5)));
    $statement = nival_database()->prepare(
        'INSERT INTO booking_inquiries
            (reference_code, customer_name, email, destination, traveller_count, start_date, end_date, message)
         VALUES
            (:reference_code, :customer_name, :email, :destination, :traveller_count, :start_date, :end_date, :message)'
    );
    $statement->execute([
        'reference_code' => $reference,
        'customer_name' => $name,
        'email' => $email,
        'destination' => $destination,
        'traveller_count' => $travellerCount,
        'start_date' => $startDate === '' ? null : $startDate,
        'end_date' => $endDate === '' ? null : $endDate,
        'message' => $message === '' ? null : $message,
    ]);
} catch (RuntimeException $error) {
    error_log('Nival booking configuration error: ' . $error->getMessage());
    respond_with_json(503, 'Booking is not configured yet. Please try again later.');
} catch (PDOException $error) {
    error_log('Nival booking database error: ' . $error->getMessage());
    respond_with_json(503, 'We could not save your enquiry. Please try again later.');
}

require_once __DIR__ . '/email-notifications.php';
$emailNotificationsSent = nival_send_booking_notifications([
    'reference' => $reference,
    'name' => $name,
    'email' => $email,
    'destination' => $destination,
    'travellers' => (string) $travellerCount,
    'start_date' => $startDate,
    'end_date' => $endDate,
    'message' => $message,
]);

$responseMessage = $emailNotificationsSent
    ? 'Your enquiry has been received and an email confirmation has been sent.'
    : 'Your enquiry has been received, but email delivery could not be confirmed. Please save your reference.';
respond_with_json(201, $responseMessage, [
    'reference' => $reference,
    'email_notifications_sent' => $emailNotificationsSent,
]);
