<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Envoie un email lorsque le rôle d'un utilisateur est attribué.
 */
function envoyerEmailActivation($nom, $email, $role)
{
    $mail = new PHPMailer(true);

    try {

        // =========================================================
        // CONFIGURATION SMTP GMAIL
        // =========================================================

        $mail->isSMTP();

        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        // Adresse Gmail qui envoie les emails
        $mail->Username = 'hedirbnms@gmail.com';

        // IMPORTANT :
        // Utiliser un MOT DE PASSE D'APPLICATION Google
        // et non le mot de passe normal du compte Gmail.
        $mail->Password = 'higc tjat zitc jtgj';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // =========================================================
        // EXPÉDITEUR
        // =========================================================

        $mail->setFrom(
            'hedirbnms@gmail.com',
            'TaskManager'
        );

        // =========================================================
        // DESTINATAIRE
        // =========================================================

        $mail->addAddress($email, $nom);

        // =========================================================
        // CONFIGURATION EMAIL
        // =========================================================

        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        $mail->Subject = 'Votre compte TaskManager a été activé';

        // =========================================================
        // RÔLE
        // =========================================================

        if ($role === 'admin') {
            $roleLabel = 'Administrateur';
        } else {
            $roleLabel = 'Utilisateur';
        }

        // =========================================================
        // CONTENU HTML
        // =========================================================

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

        $mail->Body = '
        <div style="
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 30px auto;
            padding: 30px;
            background: #f8fafc;
        ">

            <div style="
                background: #6366f1;
                color: white;
                padding: 25px;
                border-radius: 12px 12px 0 0;
                text-align: center;
            ">
                <h1 style="margin:0;">
                    TaskManager
                </h1>
            </div>

            <div style="
                background: white;
                padding: 30px;
                border-radius: 0 0 12px 12px;
            ">

                <h2>
                    Bonjour ' . $nomSafe . ',
                </h2>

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
                    Vous pouvez maintenant accéder à TaskManager
                    avec votre adresse email et votre mot de passe.
                </p>

                <p style="margin-top:30px;">
                    Cordialement,<br>
                    <strong>Équipe TaskManager</strong>
                </p>

            </div>

        </div>
        ';

        // =========================================================
        // VERSION TEXTE
        // =========================================================

        $mail->AltBody =
            "Bonjour $nom,\n\n"
            . "Votre compte TaskManager a été validé.\n"
            . "Votre rôle : $roleLabel\n\n"
            . "Vous pouvez maintenant vous connecter.\n\n"
            . "Équipe TaskManager";

        // =========================================================
        // ENVOI
        // =========================================================

        $mail->send();

        return true;

    } catch (Exception $e) {

        // Afficher l'erreur SMTP pendant le test
        die(
            "Erreur d'envoi email : "
            . htmlspecialchars(
                $mail->ErrorInfo,
                ENT_QUOTES,
                'UTF-8'
            )
        );
    }
}