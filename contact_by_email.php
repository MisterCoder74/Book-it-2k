<?php
header('Content-Type: application/json');

// Leggi input JSON
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['email']) || !isset($input['subject']) || !isset($input['message'])) {
echo json_encode(['success' => false, 'error' => 'Dati mancanti']);
exit;
}

$email = trim($input['email']);
$name = isset($input['name']) ? trim($input['name']) : '';
$subject = trim($input['subject']);
$message = trim($input['message']);

if (empty($email) || empty($subject) || empty($message)) {
echo json_encode(['success' => false, 'error' => 'Dati non validi']);
exit;
}

// Preparazione mail
$to = $email;
$recipientName = $name ?: $email;
$headers = [];
$headers[] = 'Content-Type: text/plain; charset=UTF-8';
$headers[] = 'From: info@vivacitydesign.net';
$headers[] = 'Reply-To: info@vivacitydesign.net';
$headersStr = implode("\r\n", $headers);

// Invia email
$mailSent = mail($to, $subject, $message, $headersStr);

if ($mailSent) {
echo json_encode(['success' => true, 'message' => 'Email inviata con successo a ' . $to]);
} else {
echo json_encode(['success' => false, 'error' => 'Impossibile inviare l\'email']);
}
?>