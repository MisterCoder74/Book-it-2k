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

$blacklistFile = 'blacklisted.json';

// Carica la blacklist esistente
$blacklist = [];
if (file_exists($blacklistFile)) {
    $blacklistJson = file_get_contents($blacklistFile);
    $blacklist = json_decode($blacklistJson, true);
    if (!is_array($blacklist)) {
        $blacklist = [];
    }
}

try {
    if ($action === 'add') {
        // Verifica se il cliente è già in blacklist
        $alreadyExists = false;
        foreach ($blacklist as $existing) {
            if ($existing['email'] === $client['email'] && 
                $existing['firstName'] === $client['firstName'] && 
                $existing['lastName'] === $client['lastName']) {
                $alreadyExists = true;
                break;
            }
        }
        
        if ($alreadyExists) {
            echo json_encode(['success' => false, 'error' => 'Cliente già presente nella blacklist']);
            exit;
        }
        
        // Aggiungi timestamp e dati del cliente
        $clientData = [
            'firstName' => $client['firstName'],
            'lastName' => $client['lastName'],
            'email' => $client['email'],
            'phone' => $client['phone'],
            'dateAdded' => date('Y-m-d H:i:s'),
            'reason' => 'Aggiunto manualmente'
        ];
        
        $blacklist[] = $clientData;
        
        // Salva nel file
        if (file_put_contents($blacklistFile, json_encode($blacklist, JSON_PRETTY_PRINT))) {
            echo json_encode([
                'success' => true, 
                'message' => 'Cliente aggiunto alla blacklist con successo'
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Errore nel salvataggio del file']);
        }
        
    } elseif ($action === 'remove') {
        // Rimuovi il cliente dalla blacklist
        $originalCount = count($blacklist);
        $blacklist = array_filter($blacklist, function($existing) use ($client) {
            return !($existing['email'] === $client['email'] && 
                    $existing['firstName'] === $client['firstName'] && 
                    $existing['lastName'] === $client['lastName']);
        });
        
        // Riordina gli indici dell'array
        $blacklist = array_values($blacklist);
        
        if (count($blacklist) === $originalCount) {
            echo json_encode(['success' => false, 'error' => 'Cliente non trovato nella blacklist']);
            exit;
        }
        
        // Salva nel file
        if (file_put_contents($blacklistFile, json_encode($blacklist, JSON_PRETTY_PRINT))) {
            echo json_encode([
                'success' => true, 
                'message' => 'Cliente rimosso dalla blacklist con successo'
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