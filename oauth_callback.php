<?php

session_start();

require_once __DIR__ . '/config/auth.php';

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit('Accès interdit.');
}

$expectedState = $_SESSION['google_oauth_state'] ?? '';
$receivedState = $_GET['state'] ?? '';

unset($_SESSION['google_oauth_state']);

if (
    !is_string($receivedState) ||
    $expectedState === '' ||
    !hash_equals($expectedState, $receivedState)
) {
    http_response_code(403);
    exit('Échec de vérification OAuth.');
}

if (isset($_GET['error'])) {
    exit('Autorisation Google refusée.');
}

$code = $_GET['code'] ?? '';

if (!is_string($code) || $code === '') {
    http_response_code(400);
    exit('Code OAuth manquant.');
}

$clientId = getenv('GOOGLE_CLIENT_ID');
$clientSecret = getenv('GOOGLE_CLIENT_SECRET');
$redirectUri = getenv('GOOGLE_REDIRECT_URI');

if (!$clientId || !$clientSecret || !$redirectUri) {
    http_response_code(500);
    exit('Configuration OAuth manquante.');
}

$ch = curl_init('https://oauth2.googleapis.com/token');

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $code,
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
        'grant_type' => 'authorization_code'
    ]),
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($response === false) {
    error_log('Erreur réseau OAuth Google.');
    curl_close($ch);
    http_response_code(502);
    exit('Connexion à Google impossible.');
}

curl_close($ch);

$data = json_decode($response, true);

if ($httpCode !== 200 || !is_array($data)) {
    error_log('Échec de l’échange OAuth Google.');
    http_response_code(502);
    exit('Autorisation Google impossible.');
}

if (empty($data['refresh_token'])) {
    exit(
        'Autorisation reçue, mais aucun refresh token fourni. '
        . 'Vérifiez les autorisations OAuth.'
    );
}

// Ne jamais afficher ni enregistrer le refresh token dans les logs.
$_SESSION['google_oauth_refresh_pending'] = true;

echo 'Autorisation Google reçue. '
   . 'Le jeton doit maintenant être stocké de manière sécurisée.';