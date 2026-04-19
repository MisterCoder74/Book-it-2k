<?php
header('Content-Type: application/json');
session_start();

// Debug: log della sessione per capire il problema
error_log("Sessione corrente: " . print_r($_SESSION, true));

// Verifica che l'utente sia autenticato
if (!isset($_SESSION['client_email'])) {
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => 'Utente non autenticato',
        'debug' => [
            'session_keys' => array_keys($_SESSION),
            'expected' => 'client_email'
        ]
    ]);
    exit;
}

// Verifica che l'utente sia admin
$isAdmin = false;
if (isset($_SESSION['client_level']) && $_SESSION['client_level'] === 'admin') {
    $isAdmin = true;
}

if (!$isAdmin) {
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => 'Accesso negato - permessi insufficienti',
        'debug' => [
            'client_email' => $_SESSION['client_email'],
            'client_level' => $_SESSION['client_level'] ?? 'non impostato',
            'expected_level' => 'admin'
        ]
    ]);
    exit;
}

// Log successo autenticazione
error_log("Admin autenticato: " . $_SESSION['client_email'] . " con livello: " . $_SESSION['client_level']);

// Leggi la richiesta JSON
$input = file_get_contents('php://input');
$requestData = json_decode($input, true);

if (!$requestData || !isset($requestData['action'])) {
    echo json_encode(['success' => false, 'message' => 'Azione non specificata']);
    exit;
}

$action = $requestData['action'];
$data = $requestData['data'] ?? null;

try {
    switch ($action) {
        case 'reschedule':
            $result = rescheduleBooking($data);
            break;
        case 'cancel':
            $result = cancelBooking($data);
            break;
        default:
            throw new Exception('Azione non riconosciuta');
    }
    
    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function rescheduleBooking($data) {
    if (!$data || !isset($data['originalBooking']) || !isset($data['newSlot'])) {
        throw new Exception('Dati insufficienti per la posticipazione');
    }
    
    $originalBooking = $data['originalBooking'];
    $newSlot = $data['newSlot'];
    
    // Carica bookings.json
    $bookingsFile = 'bookings.json';
    $bookings = [];
    if (file_exists($bookingsFile)) {
        $bookingsJson = file_get_contents($bookingsFile);
        $bookings = json_decode($bookingsJson, true) ?: [];
    }
    
    // Carica clients.json
    $clientsFile = 'clients.json';
    $clients = [];
    if (file_exists($clientsFile)) {
        $clientsJson = file_get_contents($clientsFile);
        $clients = json_decode($clientsJson, true) ?: [];
    }
    
    // Trova e aggiorna la prenotazione in bookings.json
    $bookingFound = false;
    foreach ($bookings as &$booking) {
        if ($booking['date'] === $originalBooking['date'] && 
            $booking['time'] === $originalBooking['time'] && 
            $booking['clientEmail'] === $originalBooking['clientEmail']) {
            
            $booking['date'] = $newSlot['date'];
            $booking['time'] = $newSlot['time'];
            $booking['day'] = $newSlot['day'];
            $bookingFound = true;
            break;
        }
    }
    
    if (!$bookingFound) {
        throw new Exception('Prenotazione originale non trovata');
    }
    
    // Aggiorna la prenotazione nel client specifico
    $clientFound = false;
    foreach ($clients as &$client) {
        if ($client['email'] === $originalBooking['clientEmail']) {
            foreach ($client['my_bookings'] as &$clientBooking) {
                if ($clientBooking['date'] === $originalBooking['date'] && 
                    $clientBooking['time'] === $originalBooking['time']) {
                    
                    $clientBooking['date'] = $newSlot['date'];
                    $clientBooking['time'] = $newSlot['time'];
                    $clientBooking['day'] = $newSlot['day'];
                    $clientFound = true;
                    break;
                }
            }
            break;
        }
    }
    
    if (!$clientFound) {
        throw new Exception('Cliente non trovato o prenotazione non presente nei dati del cliente');
    }
    
    // Salva i file aggiornati
    if (!file_put_contents($bookingsFile, json_encode($bookings, JSON_PRETTY_PRINT))) {
        throw new Exception('Errore nel salvare il file delle prenotazioni');
    }
    
    if (!file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT))) {
        throw new Exception('Errore nel salvare il file dei clienti');
    }
    
    // Invia email di notifica
    $emailSent = sendRescheduleEmail($originalBooking, $newSlot);
    
    return [
        'success' => true, 
        'message' => 'Prenotazione posticipata con successo',
        'emailSent' => $emailSent
    ];
}

function cancelBooking($data) {
    if (!$data) {
        throw new Exception('Dati insufficienti per la cancellazione');
    }
    
    // Carica bookings.json
    $bookingsFile = 'bookings.json';
    $bookings = [];
    if (file_exists($bookingsFile)) {
        $bookingsJson = file_get_contents($bookingsFile);
        $bookings = json_decode($bookingsJson, true) ?: [];
    }
    
    // Carica clients.json
    $clientsFile = 'clients.json';
    $clients = [];
    if (file_exists($clientsFile)) {
        $clientsJson = file_get_contents($clientsFile);
        $clients = json_decode($clientsJson, true) ?: [];
    }
    
    // Rimuovi la prenotazione da bookings.json
    $bookingFound = false;
    foreach ($bookings as $key => $booking) {
        if ($booking['date'] === $data['date'] && 
            $booking['time'] === $data['time'] && 
            $booking['clientEmail'] === $data['clientEmail']) {
            
            unset($bookings[$key]);
            $bookings = array_values($bookings); // Riordina gli indici
            $bookingFound = true;
            break;
        }
    }
    
    if (!$bookingFound) {
        throw new Exception('Prenotazione non trovata');
    }
    
    // Rimuovi la prenotazione dal client specifico
    $clientFound = false;
    foreach ($clients as &$client) {
        if ($client['email'] === $data['clientEmail']) {
            foreach ($client['my_bookings'] as $key => $clientBooking) {
                if ($clientBooking['date'] === $data['date'] && 
                    $clientBooking['time'] === $data['time']) {
                    
                    unset($client['my_bookings'][$key]);
                    $client['my_bookings'] = array_values($client['my_bookings']); // Riordina gli indici
                    $clientFound = true;
                    break;
                }
            }
            break;
        }
    }
    
    if (!$clientFound) {
        throw new Exception('Cliente non trovato o prenotazione non presente nei dati del cliente');
    }
    
    // Salva i file aggiornati
    if (!file_put_contents($bookingsFile, json_encode($bookings, JSON_PRETTY_PRINT))) {
        throw new Exception('Errore nel salvare il file delle prenotazioni');
    }
    
    if (!file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT))) {
        throw new Exception('Errore nel salvare il file dei clienti');
    }
    
    // Invia email di notifica
    $emailSent = sendCancellationEmail($data);
    
    return [
        'success' => true, 
        'message' => 'Prenotazione cancellata con successo',
        'emailSent' => $emailSent
    ];
}

function sendRescheduleEmail($originalBooking, $newSlot) {
    try {
        $to = $originalBooking['clientEmail'];
        $subject = "Proposta di Posticipazione Appuntamento";
        
        // Formatta le date in modo leggibile
        $originalDate = date('d/m/Y', strtotime($originalBooking['date']));
        $newDate = date('d/m/Y', strtotime($newSlot['date']));
        
        $message = "
Gentile {$originalBooking['clientName']} {$originalBooking['clientSurname']},

Speriamo che questo messaggio la trovi bene.

Ci scusiamo per l'inconveniente, ma abbiamo la necessità di posticipare il suo appuntamento.

DETTAGLI APPUNTAMENTO ORIGINALE:
- Data: {$originalDate} ({$originalBooking['day']})
- Orario: {$originalBooking['time']}
- Servizio: {$originalBooking['service']}

NUOVA PROPOSTA:
- Data: {$newDate} ({$newSlot['day']})
- Orario: {$newSlot['time']}
- Servizio: {$originalBooking['service']} (invariato)

La prenotazione è già stata aggiornata nel nostro sistema con il nuovo orario proposto.

Se questo nuovo orario non dovesse andare bene, la preghiamo di contattarci al più presto per trovare una soluzione alternativa.

Ci scusiamo nuovamente per l'inconveniente e la ringraziamo per la comprensione.

Cordiali saluti,
Il Team di Prenotazioni
        ";
        
        $headers = "From: noreply@yourdomain.com\r\n";
        $headers .= "Reply-To: noreply@yourdomain.com\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        return mail($to, $subject, $message, $headers);
        
    } catch (Exception $e) {
        error_log("Errore invio email posticipazione: " . $e->getMessage());
        return false;
    }
}

function sendCancellationEmail($booking) {
    try {
        $to = $booking['clientEmail'];
        $subject = "Cancellazione Appuntamento";
        
        // Formatta la data in modo leggibile
        $bookingDate = date('d/m/Y', strtotime($booking['date']));
        
        $message = "
Gentile {$booking['clientName']} {$booking['clientSurname']},

Ci dispiace informarla che siamo costretti a cancellare il suo appuntamento.

DETTAGLI APPUNTAMENTO CANCELLATO:
- Data: {$bookingDate} ({$booking['day']})
- Orario: {$booking['time']}
- Servizio: {$booking['service']}

La prenotazione è stata rimossa dal nostro sistema.

Se desidera riprogrammare l'appuntamento, la preghiamo di contattarci o di utilizzare il nostro sistema di prenotazione online per selezionare un nuovo orario.

Ci scusiamo per l'inconveniente causato e la ringraziamo per la comprensione.

Cordiali saluti,
Il Team di Prenotazioni
        ";
        
        $headers = "From: noreply@yourdomain.com\r\n";
        $headers .= "Reply-To: noreply@yourdomain.com\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        return mail($to, $subject, $message, $headers);
        
    } catch (Exception $e) {
        error_log("Errore invio email cancellazione: " . $e->getMessage());
        return false;
    }
}
?>