<?php

/**
 * =========================================================
 * TASKMANAGER - SERVICE EMAIL BREVO
 * PHP + PostgreSQL + OpenShift
 * =========================================================
 */

/**
 * Envoyer un email transactionnel via Brevo API.
 */
function envoyerEmailBrevo(
    $email,
    $nom,
    $subject,
    $htmlContent,
    $textContent
) {

    /* =====================================================
       CONFIGURATION BREVO
    ===================================================== */

    $apiKey = getenv("BREVO_API_KEY");

    // Adresse d'envoi Brevo utilisée lors du test réussi.
    // Peut être remplacée par MAIL_FROM_ADDRESS dans OpenShift.
    $senderEmail = getenv("MAIL_FROM_ADDRESS")
        ?: "hmaidinaima2000@13193875.brevosend.com";

    $replyToEmail = getenv("MAIL_REPLY_TO")
        ?: "hmaidinaima2000@gmail.com";

    /* =====================================================
       VÉRIFICATIONS
    ===================================================== */

    if (empty($apiKey)) {

        error_log(
            "[BREVO] BREVO_API_KEY absente."
        );

        return false;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        error_log(
            "[BREVO] Adresse destinataire invalide."
        );

        return false;
    }

    if (!filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {

        error_log(
            "[BREVO] Adresse expéditeur invalide."
        );

        return false;
    }

    if (!filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {

        error_log(
            "[BREVO] Adresse Reply-to invalide."
        );

        return false;
    }

    if (!function_exists("curl_init")) {

        error_log(
            "[BREVO] Extension PHP cURL absente."
        );

        return false;
    }

    /* =====================================================
       CONSTRUCTION EMAIL
    ===================================================== */

    $data = [

        "sender" => [
            "name" => "TaskManager",
            "email" => $senderEmail
        ],

        "replyTo" => [
            "email" => $replyToEmail,
            "name" => "TaskManager"
        ],

        "to" => [
            [
                "email" => $email,
                "name" => $nom
            ]
        ],

        "subject" => $subject,

        "htmlContent" => $htmlContent,

        "textContent" => $textContent
    ];

    $jsonData = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($jsonData === false) {

        error_log(
            "[BREVO] Erreur encodage JSON."
        );

        return false;
    }

    /* =====================================================
       APPEL API BREVO
    ===================================================== */

    $ch = curl_init(
        "https://api.brevo.com/v3/smtp/email"
    );

    curl_setopt_array($ch, [

        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_POST => true,

        CURLOPT_HTTPHEADER => [
            "accept: application/json",
            "api-key: " . $apiKey,
            "content-type: application/json"
        ],

        CURLOPT_POSTFIELDS => $jsonData,

        CURLOPT_CONNECTTIMEOUT => 10,

        CURLOPT_TIMEOUT => 30

    ]);

    $response = curl_exec($ch);

    $httpCode = curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );

    if ($response === false) {

        error_log(
            "[BREVO] Erreur connexion : "
            . curl_error($ch)
        );

        curl_close($ch);

        return false;
    }

    curl_close($ch);

    /* =====================================================
       VÉRIFICATION RÉPONSE
    ===================================================== */

    if ($httpCode < 200 || $httpCode >= 300) {

        error_log(
            "[BREVO] Erreur HTTP : "
            . $httpCode
        );

        return false;
    }

    error_log(
        "[BREVO] Email accepté par API Brevo."
    );

    return true;
}


/**
 * =========================================================
 * EMAIL ACTIVATION UTILISATEUR
 * =========================================================
 */

function envoyerEmailActivation(
    $nom,
    $email,
    $role
) {

    $roleLabel = ($role === "admin")
        ? "Administrateur"
        : "Utilisateur";

    $nomSafe = htmlspecialchars(
        $nom,
        ENT_QUOTES,
        "UTF-8"
    );

    $roleSafe = htmlspecialchars(
        $roleLabel,
        ENT_QUOTES,
        "UTF-8"
    );

    $subject = "Votre compte TaskManager a été activé";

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
                avec votre adresse email
                et votre mot de passe.
            </p>

            <p style="margin-top:30px;">
                Cordialement,<br>
                <strong>Équipe TaskManager</strong>
            </p>

        </div>

    </div>';

    $textContent =
        "Bonjour " . $nom . ",\n\n"
        . "Votre compte TaskManager a été validé.\n"
        . "Votre rôle : " . $roleLabel . "\n\n"
        . "Vous pouvez maintenant vous connecter.\n\n"
        . "Équipe TaskManager";

    return envoyerEmailBrevo(
        $email,
        $nom,
        $subject,
        $htmlContent,
        $textContent
    );
}


/**
 * =========================================================
 * EMAIL AFFECTATION NOUVELLE TÂCHE
 * =========================================================
 */

function envoyerEmailAffectation(
    $nom,
    $email,
    $titre,
    $description,
    $priorite,
    $dateFin
) {

    /* =====================================================
       SÉCURISATION DES DONNÉES
    ===================================================== */

    $nomSafe = htmlspecialchars(
        (string)$nom,
        ENT_QUOTES,
        "UTF-8"
    );

    $titreSafe = htmlspecialchars(
        (string)$titre,
        ENT_QUOTES,
        "UTF-8"
    );

    $descriptionSafe = nl2br(
        htmlspecialchars(
            (string)$description,
            ENT_QUOTES,
            "UTF-8"
        )
    );

    $prioriteSafe = htmlspecialchars(
        (string)$priorite,
        ENT_QUOTES,
        "UTF-8"
    );

    $dateFinLabel = !empty($dateFin)
        ? date("d/m/Y", strtotime($dateFin))
        : "Non définie";

    $dateFinSafe = htmlspecialchars(
        $dateFinLabel,
        ENT_QUOTES,
        "UTF-8"
    );

    /* =====================================================
       OBJET EMAIL
    ===================================================== */

    $subject = "Nouvelle tâche assignée - TaskManager";

    /* =====================================================
       CONTENU HTML
    ===================================================== */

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

            <p style="margin-top:10px;">
                Nouvelle tâche assignée
            </p>

        </div>

        <div style="
            background:white;
            padding:30px;
            border-radius:0 0 12px 12px;
        ">

            <h2>
                Bonjour ' . $nomSafe . ',
            </h2>

            <p>
                Une nouvelle tâche vous a été
                assignée par un administrateur.
            </p>

            <p>
                Voici les informations
                concernant votre tâche :
            </p>

            <div style="
                background:#f1f5f9;
                padding:20px;
                border-radius:10px;
                margin:20px 0;
            ">

                <p>
                    <strong>Titre :</strong><br>
                    ' . $titreSafe . '
                </p>

                <p>
                    <strong>Description :</strong><br>
                    ' . $descriptionSafe . '
                </p>

                <p>
                    <strong>Priorité :</strong><br>
                    ' . $prioriteSafe . '
                </p>

                <p>
                    <strong>Date limite :</strong><br>
                    ' . $dateFinSafe . '
                </p>

            </div>

            <p>
                Connectez-vous à votre espace
                TaskManager pour consulter
                et gérer cette tâche.
            </p>

            <p style="margin-top:30px;">
                Cordialement,<br>
                <strong>Équipe TaskManager</strong>
            </p>

        </div>

    </div>';

    /* =====================================================
       VERSION TEXTE
    ===================================================== */

    $textContent =
        "Bonjour " . $nom . ",\n\n"
        . "Une nouvelle tâche vous a été assignée.\n\n"
        . "Titre : " . $titre . "\n"
        . "Description : " . $description . "\n"
        . "Priorité : " . $priorite . "\n"
        . "Date limite : " . $dateFinLabel . "\n\n"
        . "Connectez-vous à TaskManager "
        . "pour consulter votre tâche.\n\n"
        . "Équipe TaskManager";

    /* =====================================================
       ENVOI EMAIL
    ===================================================== */

    return envoyerEmailBrevo(
        $email,
        $nom,
        $subject,
        $htmlContent,
        $textContent
    );
}