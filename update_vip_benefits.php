<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Verifica che sia una richiesta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo non permesso']);
    exit;
}

// Leggi i dati JSON dalla richiesta
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Dati JSON non validi']);
    exit;
}

$client = $data['client'] ?? null;
$vipLevel = $data['vipLevel'] ?? 'Gold';
$benefits = $data['benefits'] ?? [];

if (!$client) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Dati cliente mancanti']);
    exit;
}

$vipsFile = 'vips.json';

// Carica la lista VIP esistente
$vips = [];
if (file_exists($vipsFile)) {
    $vipsJson = file_get_contents($vipsFile);
    $vips = json_decode($vipsJson, true);
    if (!is_array($vips)) {
        $vips = [];
    }
}

try {
    // Trova e aggiorna il cliente VIP
    $clientUpdated = false;
    for ($i = 0; $i < count($vips); $i++) {
        if ($vips[$i]['email'] === $client['email'] && 
            $vips[$i]['firstName'] === $client['firstName'] && 
            $vips[$i]['lastName'] === $client['lastName']) {
            
            // Aggiorna i dati esistenti
            $vips[$i]['vipLevel'] = $vipLevel;
            $vips[$i]['benefits'] = array_values($benefits); // Riordina gli indici
            $vips[$i]['lastModified'] = date('Y-m-d H:i:s');
            
            $clientUpdated = true;
            break;
        }
    }
    
    if (!$clientUpdated) {
        echo json_encode(['success' => false, 'error' => 'Cliente VIP non trovato']);
        exit;
    }
    
    // Salva nel file
    if (file_put_contents($vipsFile, json_encode($vips, JSON_PRETTY_PRINT))) {
        echo json_encode([
            'success' => true, 
            'message' => 'Benefici VIP aggiornati con successo',
            'vipLevel' => $vipLevel,
            'benefits' => $benefits
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Errore nel salvataggio del file']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Errore interno del server: ' . $e->getMessage()]);
}
?>