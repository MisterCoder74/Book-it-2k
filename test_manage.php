<?php
// Test semplice per verificare se PHP funziona
header('Content-Type: application/json');
echo json_encode([
    'test' => 'ok',
    'timestamp' => date('Y-m-d H:i:s'),
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown'
]);
?>