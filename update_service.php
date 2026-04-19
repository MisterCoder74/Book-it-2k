<?php
// update_service.php
header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);
$idx = isset($input['index']) ? (int)$input['index'] : null;
$newServizio = isset($input['servizio']) ? $input['servizio'] : '';
$durata = isset($input['durata']) ? (int)$input['durata'] : 0;
$prezzo = isset($input['prezzo']) ? (float)$input['prezzo'] : 0.0;

$path = __DIR__ . '/services.json';
$contents = file_exists($path) ? json_decode(file_get_contents($path), true) : [];

if ($idx === null || $idx < 0 || $idx >= count($contents)) {
echo json_encode(['success' => false, 'error' => 'Indice invalido']);
exit;
}

$contents[$idx] = [
'servizio' => $newServizio,
'durata' => $durata,
'prezzo' => $prezzo
];

// Scrive con locking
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