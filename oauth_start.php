<?php

require_once __DIR__ . '/config/auth.php';

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit('Accès interdit.');
}

// Configuration Google OAuth
$clientId = getenv('GOOGLE_CLIENT_ID');
$redirectUri = getenv('GOOGLE_REDIRECT_URI');

if (!$clientId || !$redirectUri) {
    http_response_code(500);
    exit('Configuration OAuth manquante.');
}

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Générer un état sécurisé
$state = bin2hex(random_bytes(32));

$_SESSION['google_oauth_state'] = $state;

// Paramètres Google OAuth
$params = [
    'client_id' => $clientId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'https://www.googleapis.com/auth/gmail.send',
    'access_type' => 'offline',
    'prompt' => 'consent',
    'state' => $state
];

// Construire URL Google
$url = 'https://accounts.google.com/o/oauth2/v2/auth?'
    . http_build_query($params);

// Redirection vers Google
header('Location: ' . $url);
exit;