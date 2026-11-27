<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed. Use POST.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody ?: '', true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
    exit;
}

$firstName = trim((string)($data['firstName'] ?? ''));
$lastName  = trim((string)($data['lastName'] ?? ''));
$email     = trim((string)($data['email'] ?? ''));
$phone     = trim((string)($data['phone'] ?? ''));
$service   = trim((string)($data['service'] ?? ''));
$message   = trim((string)($data['message'] ?? ''));

$errors = [];

if ($firstName === '') {
    $errors['firstName'] = 'First name is required.';
} elseif (mb_strlen($firstName) > 100) {
    $errors['firstName'] = 'First name must be 100 characters or fewer.';
}

if ($lastName === '') {
    $errors['lastName'] = 'Last name is required.';
} elseif (mb_strlen($lastName) > 100) {
    $errors['lastName'] = 'Last name must be 100 characters or fewer.';
}

if ($email === '') {
    $errors['email'] = 'Email is required.';
} elseif (mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please provide a valid email address.';
}

if (mb_strlen($phone) > 50) {
    $errors['phone'] = 'Phone number must be 50 characters or fewer.';
}

if (mb_strlen($service) > 150) {
    $errors['service'] = 'Service interest must be 150 characters or fewer.';
}

if ($message === '') {
    $errors['message'] = 'Message is required.';
} elseif (mb_strlen($message) > 5000) {
    $errors['message'] = 'Message must be 5,000 characters or fewer.';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'Validation failed.',
        'fields' => $errors,
    ]);
    exit;
}

$configPath = __DIR__ . '/config.php';
$config = file_exists($configPath) ? require $configPath : [];

$dbHost = (string)($config['db_host'] ?? '127.0.0.1');
$dbPort = (string)($config['db_port'] ?? '3306');
$dbName = (string)($config['db_name'] ?? 'juxtrx_db');
$dbUser = (string)($config['db_user'] ?? 'root');
$dbPass = (string)($config['db_pass'] ?? '');

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $stmt = $pdo->prepare(
        'INSERT INTO contact_inquiries (first_name, last_name, email, phone, service_interest, message)
         VALUES (:first_name, :last_name, :email, :phone, :service_interest, :message)'
    );

    $stmt->execute([
        ':first_name'       => $firstName,
        ':last_name'        => $lastName,
        ':email'            => $email,
        ':phone'            => $phone,
        ':service_interest' => $service,
        ':message'          => $message,
    ]);

    http_response_code(201);
    echo json_encode([
        'ok' => true,
        'id' => (int)$pdo->lastInsertId(),
        'message' => 'Inquiry saved',
    ]);
} catch (Throwable $e) {
    error_log('contact.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error']);
}

