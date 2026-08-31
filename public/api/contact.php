<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

function respond(bool $ok, string $error = '', int $code = 200): never {
  http_response_code($code);
  echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'error' => $error]);
  throw new RuntimeException('response_sent');
}

function sanitize(string $value): string {
  return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method not allowed', 405);
  }

  $firstName = sanitize($_POST['firstName'] ?? '');
  $lastName  = sanitize($_POST['lastName']  ?? '');
  $email     = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ? $_POST['email'] : '';
  $phone     = sanitize($_POST['phone']   ?? '');
  $service   = sanitize($_POST['service'] ?? '');
  $message   = sanitize($_POST['message'] ?? '');

  if (!$firstName || !$lastName || !$email || !$message) {
    respond(false, 'Missing required fields', 400);
  }

  $pdo  = db();
  $stmt = $pdo->prepare('INSERT INTO contacts (created_at, first_name, last_name, email, phone, service, message) VALUES (NOW(), :first_name, :last_name, :email, :phone, :service, :message)');
  $stmt->execute([
    ':first_name' => $firstName,
    ':last_name'  => $lastName,
    ':email'      => $email,
    ':phone'      => $phone,
    ':service'    => $service,
    ':message'    => $message,
  ]);

  $subject = 'New Contact Submission - Juxt Rx';
  $body    = "New inquiry from {$firstName} {$lastName}\n\nEmail: {$email}\nPhone: {$phone}\nService: {$service}\n\nMessage:\n{$message}\n";
  notify($subject, $body, $email);

  $ackSubject = 'We received your message - Juxt Rx';
  $ackBody    = "Hi {$firstName},\n\nThanks for reaching out to Juxt Rx. We have received your message and will respond soon.\n\nRegards,\nJuxt Rx";
  send_email_to($email, $ackSubject, $ackBody);

  respond(true);

} catch (RuntimeException $e) {
  if ($e->getMessage() !== 'response_sent') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unexpected error']);
  }
} catch (Throwable $e) {
  error_log('contact.php error: ' . $e->getMessage());
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'DB error']);
}
