<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['client_email'])) {
    echo json_encode(['loggedIn' => false]);
    exit;
}

// Carica i dati del cliente dal file clients.json
$clientsFile = __DIR__ . '/clients.json';
$clients = [];
if (file_exists($clientsFile)) {
    $clients = json_decode(file_get_contents($clientsFile), true) ?: [];
}

// Trova il cliente nella sessione
$currentClient = null;
foreach ($clients as $client) {
    if (isset($client['email']) && $client['email'] === $_SESSION['client_email']) {
        $currentClient = $client;
        break;
    }
}

if (!$currentClient) {
    echo json_encode(['loggedIn' => false]);
    exit;
}

echo json_encode([
    'loggedIn' => true,
    'user' => [
        'email' => $currentClient['email'],
        'firstName' => $currentClient['firstName'],
        'lastName' => $currentClient['lastName'],
        'phone' => $currentClient['phone'],
        'level' => $currentClient['level']
    ]
]);
?>