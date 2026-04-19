<?php
// Imposta l'header per restituire JSON
header('Content-Type: application/json');

/**
* Funzione per inviare l'email di conferma al cliente
*
* @param array $booking I dati della prenotazione
* @return array Risultato dell'invio dell'email
*/
function sendConfirmationEmail($booking) {
// Configura i parametri dell'email
$to = $booking['clientEmail'];
$subject = "Conferma prenotazione - " . $booking['service'];

// Formatta la data in modo leggibile
$date = new DateTime($booking['date']);
$formattedDate = $date->format('d/m/Y');

// Durata e prezzo
$durata = isset($booking['durata']) ? (int)$booking['durata'] : 0;
$prezzo = isset($booking['prezzo']) ? (float)$booking['prezzo'] : 0.0;
$prezzoFormatted = number_format($prezzo, 2, ',', '.'); // es. 50,00

// Prepara il corpo dell'email
$message = "
<html>
<head>
<title>Conferma della tua prenotazione</title>
<style>
body { font-family: Arial, sans-serif; line-height: 1.6; }
.container { max-width: 600px; margin: 0 auto; padding: 20px; }
h1 { color: #4CAF50; }
.details { background-color: #f9f9f9; padding: 15px; margin: 20px 0; border-left: 4px solid #4CAF50; }
.footer { font-size: 12px; color: #666; margin-top: 30px; }
</style>
</head>
<body>
<div class='container'>
<h1>Conferma Prenotazione</h1>
<p>Gentile {$booking['clientName']} {$booking['clientSurname']},</p>
<p>grazie per aver prenotato con noi. Di seguito i dettagli della tua prenotazione:</p>

<div class='details'>
<p><strong>Servizio:</strong> {$booking['service']}</p>
<p><strong>Durata:</strong> {$durata} min</p>
<p><strong>Prezzo:</strong> €{$prezzoFormatted}</p>
<p><strong>Data:</strong> {$formattedDate}</p>
<p><strong>Giorno:</strong> {$booking['day']}</p>
<p><strong>Orario:</strong> {$booking['time']}</p>
" . (!empty($booking['notes']) ? "<p><strong>Note:</strong> {$booking['notes']}</p>" : "") . "
</div>

<p>Ti aspettiamo!</p>

<div class='footer'>
<p>Per modificare o cancellare la prenotazione, contattaci al nostro numero di telefono o rispondi a questa email.</p>
</div>
</div>
</body>
</html>
";

// Intestazioni per email HTML
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
$headers .= "From: Il Tuo Negozio <loasi.pomezia@gmail.com>\r\n";
$headers .= "Bcc: loasi.pomezia@gmail.com\r\n";        
$headers .= "Reply-To: loasi.pomezia@gmail.com\r\n";

// Invia l'email
try {
$mailSent = mail($to, $subject, $message, $headers);

if ($mailSent) {
return ['success' => true, 'message' => 'Email di conferma inviata con successo'];
} else {
return ['success' => false, 'message' => 'Impossibile inviare l\'email di conferma'];
}
} catch (Exception $e) {
return ['success' => false, 'message' => 'Errore nell\'invio dell\'email: ' . $e->getMessage()];
}
}

/**
* Funzione per aggiornare il file clients.json con la nuova prenotazione
*
* @param array $booking I dati della prenotazione
* @return bool True se l'aggiornamento è riuscito, False altrimenti
*/
function updateClientBookings($booking) {
$clientsFile = __DIR__ . '/clients.json';

// Carica i clienti esistenti
$clients = [];
if (file_exists($clientsFile)) {
$jsonContent = file_get_contents($clientsFile);
$clients = json_decode($jsonContent, true) ?: [];
}

// Trova il cliente tramite email e aggiungi la prenotazione
$clientFound = false;
for ($i = 0; $i < count($clients); $i++) {
if (isset($clients[$i]['email']) && $clients[$i]['email'] === $booking['clientEmail']) {
// Inizializza l'array my_bookings se non esiste
if (!isset($clients[$i]['my_bookings'])) {
$clients[$i]['my_bookings'] = [];
}
// Aggiungi la prenotazione
$clients[$i]['my_bookings'][] = $booking;
$clientFound = true;
break;
}
}

// Se il cliente non è stato trovato, significa che è stato creato dall'admin
// In questo caso non aggiorniamo il clients.json
if (!$clientFound) {
return true; // Non è un errore, semplicemente il cliente non è registrato
}

// Salva il file aggiornato
return file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT)) !== false;
}

// Controlla se la richiesta è POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
echo json_encode(['success' => false, 'message' => 'Metodo non consentito, utilizzare POST']);
exit;
}

// Ottiene i dati JSON dal corpo della richiesta
$inputData = file_get_contents('php://input');
$booking = json_decode($inputData, true);

// Verifica se i dati sono stati decodificati correttamente
if (!$booking) {
echo json_encode(['success' => false, 'message' => 'Dati JSON non validi']);
exit;
}

// Verifica che tutti i campi richiesti siano presenti
$requiredFields = ['date', 'time', 'day', 'clientName', 'clientSurname', 'clientEmail', 'clientPhone', 'service', 'durata', 'prezzo'];
foreach ($requiredFields as $field) {
if (!isset($booking[$field]) || $booking[$field] === '') {
echo json_encode(['success' => false, 'message' => 'Campo obbligatorio mancante: ' . $field]);
exit;
}
}

// Verifica che l'email sia valida
if (!filter_var($booking['clientEmail'], FILTER_VALIDATE_EMAIL)) {
echo json_encode(['success' => false, 'message' => 'Indirizzo email non valido']);
exit;
}

// Il percorso del file JSON per salvare le prenotazioni
$bookingsFile = 'bookings.json';

// Carica le prenotazioni esistenti, se il file esiste
$existingBookings = [];
if (file_exists($bookingsFile)) {
$jsonContent = file_get_contents($bookingsFile);
$existingBookings = json_decode($jsonContent, true) ?: [];
}

// Verifica se lo slot è già prenotato (stesso giorno/time)
foreach ($existingBookings as $existingBooking) {
if (isset($existingBooking['date'], $existingBooking['time']) &&
$existingBooking['date'] === $booking['date'] && $existingBooking['time'] === $booking['time']) {
echo json_encode([
'success' => false,
'message' => 'Questo slot è già prenotato'
]);
exit;
}
}

// Aggiungi la nuova prenotazione
$existingBookings[] = $booking;

// Salva tutte le prenotazioni nel file JSON
if (file_put_contents($bookingsFile, json_encode($existingBookings, JSON_PRETTY_PRINT))) {
// Aggiorna anche il clients.json con la prenotazione
$clientUpdateSuccess = updateClientBookings($booking);
if (!$clientUpdateSuccess) {
error_log('Errore nell\'aggiornamento del file clients.json per l\'email: ' . $booking['clientEmail']);
}

// Invia email di conferma
$sendEmailResult = sendConfirmationEmail($booking);

echo json_encode([
'success' => true,
'message' => 'Prenotazione salvata con successo',
'emailSent' => $sendEmailResult['success'],
'emailMessage' => $sendEmailResult['message'],
'clientUpdated' => $clientUpdateSuccess
]);
} else {
echo json_encode(['success' => false, 'message' => 'Errore nel salvare la prenotazione']);
}
?>