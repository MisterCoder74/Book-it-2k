<?php
// Imposta l'header per restituire JSON
header('Content-Type: application/json');

// Il percorso del file JSON con le prenotazioni
$bookingsFile = 'bookings.json';

// Se il file esiste, leggi il suo contenuto
if (file_exists($bookingsFile)) {
    $jsonContent = file_get_contents($bookingsFile);
    
    // Verifica che il file contenga un JSON valido
    $bookings = json_decode($jsonContent, true);
    
    if ($bookings === null && json_last_error() !== JSON_ERROR_NONE) {
        // Se c'è un errore nel JSON, restituisce un array vuoto e registra l'errore
        error_log('Errore nel file JSON delle prenotazioni: ' . json_last_error_msg());
        echo json_encode([]);
    } else {
        // Restituisce il JSON delle prenotazioni
        echo $jsonContent;
    }
} else {
    // Se il file non esiste, restituisci un array vuoto
    echo json_encode([]);
}
?>