<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond(int $status, bool $success, string $message): never
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message], JSON_UNESCAPED_SLASHES);
    exit;
}

$sameHost = static function (): bool {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        return true;
    }
    $originHost = parse_url($origin, PHP_URL_HOST);
    $requestHost = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
    return is_string($originHost) && hash_equals(strtolower($requestHost), strtolower($originHost));
};

if (!$sameHost()) {
    respond(403, false, 'The form origin could not be verified.');
}

$enquiryForms = ['contact', 'registration'];
$challengeForm = $_GET['challenge'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($challengeForm, $enquiryForms, true)) {
    session_start();
    $id = bin2hex(random_bytes(16));
    $left = random_int(1, 9);
    $right = random_int(1, 9);
    // Keep a small number of independent questions for visitors with multiple tabs.
    $questions = array_slice($_SESSION['icss_questions'] ?? [], -4, null, true);
    $questions[$id] = ['form' => $challengeForm, 'sum' => $left + $right, 'expires' => time() + 900];
    $_SESSION['icss_questions'] = $questions;
    echo json_encode(['id' => $id, 'question' => "What is $left + $right?"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    respond(405, false, 'Please submit the form using POST.');
}

if (trim((string) ($_POST['website'] ?? '')) !== '') {
    respond(200, true, 'Thank you. Your enquiry has been received.');
}

session_start();
$now = time();
if (isset($_SESSION['icss_last_form']) && ($now - (int) $_SESSION['icss_last_form']) < 20) {
    respond(429, false, 'Please wait a moment before sending another enquiry.');
}

$clean = static fn(string $key, int $max = 200): string => mb_substr(trim(strip_tags((string) ($_POST[$key] ?? ''))), 0, $max);
$formType = $clean('form_type', 20);
$name = $clean('full_name', 120);
$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
$phone = $clean('phone', 40);
$message = $clean('message', 3000);

$isEnquiry = in_array($formType, $enquiryForms, true);
if (!$isEnquiry && $formType !== 'event_registration') {
    respond(422, false, 'The form type is invalid.');
}
if (mb_strlen($name) < 2 || $email === false || ($formType !== 'event_registration' && mb_strlen($message) < 3)) {
    respond(422, false, 'Please provide your name, a valid email address, and your message.');
}
if ($isEnquiry) {
    $id = $_POST['challenge_id'] ?? '';
    $answer = $_POST['answer'] ?? '';
    $question = is_string($id) ? ($_SESSION['icss_questions'][$id] ?? null) : null;
    if (($question['form'] ?? null) !== $formType || $question['expires'] <= $now) {
        respond(422, false, 'The spam check is missing or expired. Please answer the new question.');
    }
    unset($_SESSION['icss_questions'][$id]);
    if (!is_string($answer) || trim($answer) !== (string) $question['sum']) {
        respond(422, false, 'The sum was incorrect. Please answer the new question and send again.');
    }
}
if ($formType === 'registration') {
    $interest = $clean('membership_interest', 80);
    $programme = $clean('preferred_programme', 100);
    $grades = ['Student Member', 'Graduate Member', 'Associate Member', 'Full Member', 'Fellow'];
    $programmes = ['Certificate', 'Diploma', 'Higher/Advanced Diploma', 'Postgraduate Programmes', 'Masters Programmes'];
    if ($phone === '') {
        respond(422, false, 'Please provide your phone number.');
    }
    if (!in_array($interest, $grades, true) || !in_array($programme, $programmes, true)) {
        respond(422, false, 'Please select a listed membership grade and preferred programme.');
    }
}

$config = require __DIR__ . '/mail-config.php';
$recipientAddress = $formType === 'event_registration'
    ? 'registration@icss.ng'
    : ($config['recipient'] ?? '');
$recipient = filter_var($recipientAddress, FILTER_VALIDATE_EMAIL);
$blindCopy = $isEnquiry ? filter_var($config['contact_copy'], FILTER_VALIDATE_EMAIL) : null;
$fromEmail = filter_var($config['from_email'] ?? '', FILTER_VALIDATE_EMAIL);
$smtp = $config['smtp'] ?? [];
$validEncryption = in_array($smtp['encryption'] ?? '', ['tls', 'ssl', 'none'], true);
$validSmtp = !empty($smtp['host'])
    && ($smtp['port'] ?? 0) >= 1
    && ($smtp['port'] ?? 0) <= 65535
    && $validEncryption
    && (empty($smtp['auth']) || (!empty($smtp['username']) && !empty($smtp['password'])));
if ($recipient === false || $blindCopy === false || $fromEmail === false || !$validSmtp) {
    error_log('ICSS SMTP configuration is incomplete or invalid. Check the ICSS_* values in .env.');
    respond(503, false, 'Email delivery is being configured. Please contact ICSS by phone for immediate assistance.');
}

$labels = [
    'registration' => 'Registration Enquiry',
    'contact' => 'Website Contact Message',
    'event_registration' => 'Security Futures 2026 Registration',
];
$lines = [
    $labels[$formType],
    str_repeat('=', 28),
    'Name: ' . $name,
    'Email: ' . $email,
    'Phone: ' . ($phone ?: 'Not supplied'),
];
if ($formType === 'registration') {
    $lines[] = 'Membership interest: ' . $interest;
    $lines[] = 'Preferred programme: ' . $programme;
}
if ($formType === 'event_registration') {
    $organisation = $clean('organisation', 160);
    $jobTitle = $clean('job_title', 120);
    $participantCategory = $clean('participant_category', 40);
    $attendanceMode = $clean('attendance_mode', 20);
    $allowedCategories = ['International Participant', 'Local Participant', 'Student'];
    $allowedModes = ['In person', 'Virtual'];
    if ($phone === '' || $organisation === '' || !in_array($participantCategory, $allowedCategories, true) || !in_array($attendanceMode, $allowedModes, true)) {
        respond(422, false, 'Please complete all required event registration fields.');
    }
    $lines[] = 'Organisation/Institution: ' . $organisation;
    $lines[] = 'Job title/Programme: ' . ($jobTitle ?: 'Not supplied');
    $lines[] = 'Participant category: ' . $participantCategory;
    $lines[] = 'Attendance mode: ' . $attendanceMode;
}
$lines[] = '';
$lines[] = 'Message:';
$lines[] = $message !== '' ? $message : 'None supplied';
$lines[] = '';
$lines[] = 'Submitted: ' . date(DATE_RFC2822);
$lines[] = 'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown');

$subject = '[ICSS Website] ' . $labels[$formType] . ' from ' . preg_replace('/[\r\n]+/', ' ', $name);
require_once __DIR__ . '/smtp-mailer.php';
try {
    (new SmtpMailer($smtp))->send(
        $fromEmail,
        $config['from_name'] ?? 'ICSS Website',
        $recipient,
        $email,
        $name,
        $subject,
        implode("\r\n", $lines),
        $blindCopy
    );
} catch (Throwable $exception) {
    error_log('ICSS SMTP delivery failed: ' . $exception->getMessage());
    respond(502, false, 'Your enquiry could not be sent. Please try again or contact ICSS by phone.');
}

$_SESSION['icss_last_form'] = $now;
$successMessage = match ($formType) {
    'registration' => 'Thank you. Your registration enquiry has been sent to ICSS.',
    'event_registration' => 'Thank you. Your Security Futures 2026 registration has been sent to ICSS.',
    default => 'Thank you. Your message has been sent to ICSS.',
};
respond(200, true, $successMessage);
