<?php
header('Content-Type: application/json');
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? '';
$password = $input['password'] ?? '';

if (!$email || !$password) {
echo json_encode(['success' => false, 'message' => 'Dati mancanti']);
exit;
}

$clientsFile = __DIR__ . '/clients.json'; // Corretta path
$clients = [];
if (file_exists($clientsFile)) {
$clients = json_decode(file_get_contents($clientsFile), true) ?: [];
}

// Trova il cliente per email
$client = null;
foreach ($clients as $c) {
if (isset($c['email']) && $c['email'] === $email) {
$client = $c;
break;
}
}

if (!$client) {
echo json_encode(['success' => false, 'message' => 'Utente non trovato']);
exit;
}

// Verifica password
if (!isset($client['passwordHash']) || !password_verify($password, $client['passwordHash'])) {
echo json_encode(['success' => false, 'message' => 'Password errata']);
exit;
}

// Lettura e verifica del file blacklist
$blacklistedFile = __DIR__ . '/blacklisted.json';
$isBlacklisted = false;
if (file_exists($blacklistedFile)) {
$blacklistData = json_decode(file_get_contents($blacklistedFile), true);
if (is_array($blacklistData)) {
foreach ($blacklistData as $entry) {
if (isset($entry['email']) && $entry['email'] === $email) {
$isBlacklisted = true;
break;
}
}
}
}

// Lettura e verifica del file vips
$vipsFile = __DIR__ . '/vips.json';
$isVIP = false;
if (file_exists($vipsFile)) {
$vipsData = json_decode(file_get_contents($vipsFile), true);
if (is_array($vipsData)) {
foreach ($vipsData as $entry) {
if (isset($entry['email']) && $entry['email'] === $email) {
$isVIP = true;
break;
}
}
}
}

// Imposta variabili di sessione
$_SESSION['isblacklisted'] = $isBlacklisted;
$_SESSION['isvip'] = $isVIP;

// Crea la sessione
$_SESSION['client_email'] = $client['email'];
$_SESSION['client_name'] = $client['firstName'];
$_SESSION['client_surname'] = $client['lastName'];
$_SESSION['client_level'] = $client['level'];

// URL di redirect
$redirectUrl = 'bookings.html';

echo json_encode([
'success' => true,
'message' => 'Login effettuato',
'redirect' => $redirectUrl,
'client' => [
'email' => $client['email'],
'firstName' => $client['firstName'],
'lastName' => $client['lastName'],
'phone' => $client['phone'],
'level' => $client['level']
]
]);

?>