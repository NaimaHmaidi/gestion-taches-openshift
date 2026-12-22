<?php

/**
 * Envoie un email après l'activation d'un utilisateur.
 * API Brevo HTTPS - OpenShift
 */
function envoyerEmailActivation($nom, $email, $role)
{
    // Configuration Brevo
    $apiKey = getenv('BREVO_API_KEY');
    $senderEmail = 'hmaidinaima2000@gmail.com';

    if (empty($apiKey)) {
        error_log("TaskManager : BREVO_API_KEY absente.");
        return false;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        error_log("TaskManager : Email destinataire invalide.");
        return false;
    }

    if (!function_exists('curl_init')) {
        error_log("TaskManager : Extension PHP cURL absente.");
        return false;
    }

    // Rôle utilisateur
    $roleLabel = ($role === 'admin')
        ? 'Administrateur'
        : 'Utilisateur';

    // Sécurisation HTML
    $nomSafe = htmlspecialchars(
        $nom,
        ENT_QUOTES,
        'UTF-8'
    );

    $roleSafe = htmlspecialchars(
        $roleLabel,
        ENT_QUOTES,
        'UTF-8'
    );

    // Contenu HTML
    $htmlContent = '
    <div style="
        font-family:Arial,sans-serif;
        max-width:600px;
        margin:30px auto;
        padding:30px;
        background:#f8fafc;
    ">

        <div style="
            background:#6366f1;
            color:white;
            padding:25px;
            border-radius:12px 12px 0 0;
            text-align:center;
        ">
            <h1 style="margin:0;">
                TaskManager
            </h1>
        </div>

        <div style="
            background:white;
            padding:30px;
            border-radius:0 0 12px 12px;
        ">

            <h2>Bonjour ' . $nomSafe . ',</h2>

            <p>
                Votre compte TaskManager a été validé
                par un administrateur.
            </p>

            <p>
                Vous pouvez maintenant vous connecter
                à votre espace TaskManager.
            </p>

            <div style="
                background:#f1f5f9;
                padding:15px;
                border-radius:8px;
                margin:20px 0;
            ">
                <strong>Rôle attribué :</strong>
                ' . $roleSafe . '
            </div>

            <p>
                Vous pouvez accéder à TaskManager
                avec votre adresse email et votre mot de passe.
            </p>

            <p style="margin-top:30px;">
                Cordialement,<br>
                <strong>Équipe TaskManager</strong>
            </p>

        </div>
    </div>';

    // Version texte
    $textContent =
        "Bonjour $nom,\n\n"
        . "Votre compte TaskManager a été validé.\n"
        . "Votre rôle : $roleLabel\n\n"
        . "Vous pouvez maintenant vous connecter.\n\n"
        . "Équipe TaskManager";

    // Données envoyées à Brevo
    $data = [
        'sender' => [
            'name' => 'TaskManager',
            'email' => $senderEmail
        ],
        'to' => [
            [
                'email' => $email,
                'name' => $nom
            ]
        ],
        'subject' => 'Votre compte TaskManager a été activé',
        'htmlContent' => $htmlContent,
        'textContent' => $textContent
    ];

    $jsonData = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    if ($jsonData === false) {
        error_log("TaskManager : Erreur encodage JSON.");
        return false;
    }

    // Connexion API Brevo
    $ch = curl_init('https://api.brevo.com/v3/smtp/email');

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'accept: application/json',
            'api-key: ' . $apiKey,
            'content-type: application/json'
        ],
        CURLOPT_POSTFIELDS => $jsonData,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        error_log(
            "TaskManager : Erreur connexion Brevo : "
            . curl_error($ch)
        );

        curl_close($ch);
        return false;
    }

    curl_close($ch);

    // Vérifier la réponse API
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log(
            "TaskManager : Erreur Brevo HTTP "
            . $httpCode
            . " - "
            . $response
        );

        return false;
    }

    error_log(
        "TaskManager : Email accepté par Brevo."
    );

    return true;
}