<?php

session_start();

require_once __DIR__ . '/config/auth.php';

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit('Accès interdit.');
}

$clientId = getenv('GOOGLE_CLIENT_ID');
$redirectUri = getenv('GOOGLE_REDIRECT_URI');

if (!$clientId || !$redirectUri) {
    http_response_code(500);
    exit('Configuration OAuth manquante.');
}

$state = bin2hex(random_bytes(32));

$_SESSION['google_oauth_state'] = $state;

$params = [
    'client_id' => $clientId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'https://www.googleapis.com/auth/gmail.send',
    'access_type' => 'offline',
    'prompt' => 'consent',
    'state' => $state
];

$url = 'https://accounts.google.com/o/oauth2/v2/auth?'
    . http_build_query($params);

header('Location: ' . $url);
exit;