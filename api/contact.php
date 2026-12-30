<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
    exit;
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$subject = trim((string)($_POST['subject'] ?? 'General Inquiry'));
$message = trim((string)($_POST['message'] ?? ''));

if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($message) < 8) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter your name, a valid email, and a message (at least 8 characters).']);
    exit;
}

$pdo = db();
if ($pdo) {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (sender_name, sender_email, subject, message)
             VALUES (:name, :email, :subject, :message)'
        );
        $stmt->execute([
            ':name' => mb_substr($name, 0, 120),
            ':email' => mb_substr($email, 0, 190),
            ':subject' => mb_substr($subject !== '' ? $subject : 'General Inquiry', 0, 180),
            ':message' => mb_substr($message, 0, 3000),
        ]);
    } catch (Throwable $e) {
        error_log('[Savourly Contact] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Could not save message right now. Please try again.']);
        exit;
    }
}

echo json_encode([
    'ok' => true,
    'message' => 'Thank you! Your message has been received by the Savourly team.',
]);
