<?php
// add_service.php
header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);
$servizio = isset($input['servizio']) ? $input['servizio'] : '';
$durata = isset($input['durata']) ? (int)$input['durata'] : 0;
$prezzo = isset($input['prezzo']) ? (float)$input['prezzo'] : 0.0;

if (!$servizio) {
echo json_encode(['success' => false, 'error' => 'Nome servizio mancante']);
exit;
}

$path = __DIR__ . '/services.json';
$contents = file_exists($path) ? json_decode(file_get_contents($path), true) : [];

// Aggiorna con lock
$contents[] = [
'servizio' => $servizio,
'durata' => $durata,
'prezzo' => $prezzo
];

$fp = fopen($path, 'c+');
if (flock($fp, LOCK_EX)) {
ftruncate($fp, 0);
fwrite($fp, json_encode($contents, JSON_PRETTY_PRINT));
fflush($fp);
flock($fp, LOCK_UN);
} else {
echo json_encode(['success' => false, 'error' => 'Impossibile acquisire lock']);
fclose($fp);
exit;
}
fclose($fp);
echo json_encode(['success' => true]);
?>