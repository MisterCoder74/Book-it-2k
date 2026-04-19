<?php
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$firstName = trim($input['firstName'] ?? '');
$lastName = trim($input['lastName'] ?? '');
$email = isset($input['email']) ? filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL) : false;
$phone = trim($input['phone'] ?? '');
$password = $input['password'] ?? '';
$level = 'client';

if (!$firstName || !$lastName || !$email || !$phone || !$password) {
echo json_encode(['success' => false, 'message' => 'Dati mancanti']);
exit;
}

$clientsFile = __DIR__ . '/clients.json';
$clients = [];
if (file_exists($clientsFile)) {
$json = file_get_contents($clientsFile);
$clients = json_decode($json, true) ?: [];
}

// controlla email già esistente
foreach ($clients as $c) {
if (isset($c['email']) && $c['email'] === $email) {
echo json_encode(['success' => false, 'message' => 'Questo indirizzo email è già registrato']);
exit;
}
}

// hash della password
$hash = password_hash($password, PASSWORD_DEFAULT);

$newClient = [
'firstName' => $firstName,
'lastName' => $lastName,
'phone' => $phone,
'email' => $email,
'passwordHash' => $hash,
'my_bookings' => [],
'level' => $level         
];

$clients[] = $newClient;

if (file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT))) {
echo json_encode(['success' => true, 'message' => 'Registrazione completata']);
} else {
echo json_encode(['success' => false, 'message' => 'Errore nel salvataggio']);
}
?>