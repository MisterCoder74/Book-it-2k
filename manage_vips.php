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

$action = $data['action'] ?? '';
$client = $data['client'] ?? null;

if (!$client || !in_array($action, ['add', 'remove'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Parametri mancanti o non validi']);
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
    if ($action === 'add') {
        // Verifica se il cliente è già VIP
        $alreadyExists = false;
        foreach ($vips as $existing) {
            if ($existing['email'] === $client['email'] && 
                $existing['firstName'] === $client['firstName'] && 
                $existing['lastName'] === $client['lastName']) {
                $alreadyExists = true;
                break;
            }
        }
        
        if ($alreadyExists) {
            echo json_encode(['success' => false, 'error' => 'Cliente già presente nella lista VIP']);
            exit;
        }
        
        // Aggiungi timestamp e dati del cliente
        $clientData = [
            'firstName' => $client['firstName'],
            'lastName' => $client['lastName'],
            'email' => $client['email'],
            'phone' => $client['phone'],
            'dateAdded' => date('Y-m-d H:i:s'),
            'vipLevel' => 'Gold', // Puoi personalizzare i livelli VIP
            'benefits' => [
                'Sconto 10%',
                'Prenotazione prioritaria',
                'Servizi esclusivi'
            ]
        ];
        
        $vips[] = $clientData;
        
        // Salva nel file
        if (file_put_contents($vipsFile, json_encode($vips, JSON_PRETTY_PRINT))) {
            echo json_encode([
                'success' => true, 
                'message' => 'Cliente aggiunto alla lista VIP con successo'
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Errore nel salvataggio del file']);
        }
        
    } elseif ($action === 'remove') {
        // Rimuovi il cliente dalla lista VIP
        $originalCount = count($vips);
        $vips = array_filter($vips, function($existing) use ($client) {
            return !($existing['email'] === $client['email'] && 
                    $existing['firstName'] === $client['firstName'] && 
                    $existing['lastName'] === $client['lastName']);
        });
        
        // Riordina gli indici dell'array
        $vips = array_values($vips);
        
        if (count($vips) === $originalCount) {
            echo json_encode(['success' => false, 'error' => 'Cliente non trovato nella lista VIP']);
            exit;
        }
        
        // Salva nel file
        if (file_put_contents($vipsFile, json_encode($vips, JSON_PRETTY_PRINT))) {
            echo json_encode([
                'success' => true, 
                'message' => 'Cliente rimosso dalla lista VIP con successo'
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Errore nel salvataggio del file']);
        }
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Errore interno del server: ' . $e->getMessage()]);
}
?>