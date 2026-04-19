<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['client_email'])) {
echo json_encode(['loggedIn' => false]);
exit;
}

$clientsFile = __DIR__ . '/clients.json';
$clients = [];
if (file_exists($clientsFile)) {
$clients = json_decode(file_get_contents($clientsFile), true) ?: [];
}

$email = $_SESSION['client_email'];
$client = null;
foreach ($clients as $c) {
if (isset($c['email']) && $c['email'] === $email) {
$client = $c;
break;
}
}

if (!$client) {
echo json_encode(['loggedIn' => false]);
exit;
}

// restituisce dati (senza passwordHash)
unset($client['passwordHash']);
echo json_encode(['loggedIn' => true, 'client' => $client]);
?>