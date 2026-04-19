<?php
// Questo script controlla i permessi sui file del sistema di prenotazioni
// Eseguilo una volta sul server per verificare che tutto sia configurato correttamente

echo "<h1>Verifica permessi sistema di prenotazioni</h1>";

// Directory corrente
$currentDir = dirname(__FILE__);
echo "<p>Directory corrente: $currentDir</p>";

// Verifica permessi directory
$dirWritable = is_writable($currentDir);
echo "<p>Permessi scrittura directory: " . ($dirWritable ? "OK" : "NO") . "</p>";

// Verifica file bookings.json
$bookingsFile = 'bookings.json';
$bookingsExists = file_exists($bookingsFile);

if (!$bookingsExists) {
    // Prova a creare il file
    $emptyArray = json_encode([]);
    $created = file_put_contents($bookingsFile, $emptyArray);
    
    if ($created) {
        echo "<p>File bookings.json creato con successo</p>";
        $bookingsExists = true;
    } else {
        echo "<p style='color:red'>Impossibile creare il file bookings.json - Controlla i permessi</p>";
    }
} else {
    echo "<p>File bookings.json esiste</p>";
}

if ($bookingsExists) {
    // Verifica che il file sia leggibile e scrivibile
    $readable = is_readable($bookingsFile);
    $writable = is_writable($bookingsFile);
    
    echo "<p>File bookings.json leggibile: " . ($readable ? "OK" : "NO") . "</p>";
    echo "<p>File bookings.json scrivibile: " . ($writable ? "OK" : "NO") . "</p>";
    
    // Verifica contenuto del file
    $content = file_get_contents($bookingsFile);
    $json = json_decode($content, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "<p style='color:red'>Contenuto del file bookings.json non è JSON valido: " . json_last_error_msg() . "</p>";
    } else {
        echo "<p>Contenuto del file bookings.json valido: " . count($json) . " prenotazioni trovate</p>";
    }
}

// Verifica funzione mail()
echo "<h2>Verifica configurazione email</h2>";

if (function_exists('mail')) {
    echo "<p>Funzione mail() disponibile</p>";
    
    // Controlla il php.ini per sendmail_path
    $sendmailPath = ini_get('sendmail_path');
    if (empty($sendmailPath)) {
        echo "<p style='color:orange'>Attenzione: sendmail_path non impostato in php.ini</p>";
    } else {
        echo "<p>sendmail_path: $sendmailPath</p>";
    }
    
    // Controlla SMTP settings se disponibili
    $smtpHost = ini_get('SMTP');
    $smtpPort = ini_get('smtp_port');
    
    if (!empty($smtpHost)) {
        echo "<p>Configurazione SMTP: $smtpHost:$smtpPort</p>";
    }
} else {
    echo "<p style='color:red'>Funzione mail() non disponibile. L'invio di email non funzionerà.</p>";
}

echo "<h2>Riassunto</h2>";
if ($dirWritable && $bookingsExists && is_readable($bookingsFile) && is_writable($bookingsFile)) {
    echo "<p style='color:green'>✓ Tutti i permessi dei file sono corretti</p>";
} else {
    echo "<p style='color:red'>✗ Ci sono problemi con i permessi dei file</p>";
}

if (function_exists('mail')) {
    echo "<p style='color:green'>✓ L'invio di email sembra configurato</p>";
} else {
    echo "<p style='color:red'>✗ L'invio di email non è configurato</p>";
}

echo "<p>Per risolvere eventuali problemi di permessi, esegui:</p>";
echo "<pre>chmod 755 $currentDir<br>chmod 664 $currentDir/bookings.json</pre>";
?>