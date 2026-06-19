<?php

/**
 * Classe EmailService
 *
 * Gère l'envoi d'emails via SMTP pour l'application.
 * Permet d'envoyer :
 *  - emails de vérification de compte
 *  - emails de réinitialisation de mot de passe
 *  - emails personnalisés via templates HTML
 *
 * Configure automatiquement la connexion SMTP depuis config/secret.php.
 * Utilise des templates HTML pour un rendu professionnel.
 */

class EmailService
{
    private $smtpHost;
    private $smtpPort;
    private $smtpUsername;
    private $smtpPassword;
    private $fromEmail;
    private $fromName;
    private $appUrl;
    private $devMode = false;

    public function __construct()
    {
        require_once __DIR__ . '/../../../config/secret.php';
        $this->smtpHost = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $this->smtpPort = defined('SMTP_PORT') ? SMTP_PORT : 587;
        $this->smtpUsername = defined('SMTP_USER') ? SMTP_USER : null;
        $this->smtpPassword = defined('SMTP_PASS') ? SMTP_PASS : null;
        $this->fromEmail = defined('FROM_EMAIL') ? FROM_EMAIL : 'noreply@test.com';
        $this->fromName = defined('FROM_NAME') ? FROM_NAME : 'SpotifAi';
        $this->appUrl = defined('APP_URL') ? APP_URL : 'http://localhost/SpotifAi';

        // Mode développement : si SMTP n'est pas configuré, on log les liens au lieu d'envoyer
        if (!$this->smtpUsername || !$this->smtpPassword) {
            $this->devMode = true;
        }
    }

    /**
     * Envoyer un email de vérification
     */
    public function sendVerificationEmail($email, $username, $verificationToken)
    {
        $verifyUrl = $this->appUrl . '/index.php?page=email-verified';
        $fullVerifyLink = $verifyUrl . '&token=' . $verificationToken;

        // En mode dev, logger le lien dans la console PHP (serveur) et retourner dans la réponse
        if ($this->devMode) {
            error_log('LIEN DE VERIFICATION EMAIL (MODE DEV)');
            error_log('Pour: ' . $email);
            error_log('Username: ' . $username);
            error_log('Lien: ' . $fullVerifyLink);


            return [
                'success' => true,
                'message' => 'Mode dev: Vérifiez la console du serveur pour le lien de vérification',
                'dev_link' => $fullVerifyLink
            ];
        }

        $subject = 'Vérifiez votre adresse email - SpotifAi';
        $html = $this->loadTemplate('email-verification.html', [
            'username' => $username,
            'verifyUrl' => $verifyUrl,
            'token' => $verificationToken
        ]);

        $result = $this->sendEmail($email, $subject, $html);

        // Si l'envoi échoue, logger le lien comme fallback
        if (!$result['success']) {
            error_log('ECHEC ENVOI EMAIL - LIEN DE VERIFICATION');
            error_log('Pour: ' . $email);
            error_log('Username: ' . $username);
            error_log('Lien: ' . $fullVerifyLink);
        }

        return $result;
    }

    /**
     * Envoyer un email de réinitialisation de mot de passe
     */
    public function sendPasswordResetEmail($email, $username, $resetToken)
    {
        $resetUrl = $this->appUrl . '/index.php?page=reset-password&token=' . $resetToken;

        // En mode dev, afficher le lien dans les logs
        if ($this->devMode) {
            error_log('EMAIL DE REINITIALISATION (MODE DEV)');
            error_log('Pour: ' . $email);
            error_log('Username: ' . $username);
            error_log('LIEN DE REINITIALISATION:');
            error_log($resetUrl);

            return [
                'success' => true,
                'message' => 'Mode dev: Lien affiché dans les logs',
                'dev_link' => $resetUrl
            ];
        }

        $subject = 'Réinitialisation de votre mot de passe - SpotifAi';
        $html = $this->loadTemplate('email-password-reset.html', [
            'username' => $username,
            'resetUrl' => $resetUrl
        ]);

        $result = $this->sendEmail($email, $subject, $html);

        // Si l'envoi échoue, afficher le lien dans les logs comme fallback
        if (!$result['success']) {
            error_log('ECHEC ENVOI EMAIL - LIEN DE REINITIALISATION (FALLBACK)');
            error_log('Pour: ' . $email);
            error_log('Username: ' . $username);
            error_log('LIEN DE REINITIALISATION:');
            error_log($resetUrl);
            error_log('Erreur: ' . $result['error']);
        }

        return $result;
    }

    /**
     * Charger un template HTML et remplacer les variables
     */
    private function loadTemplate($templateName, $variables = [])
    {
        $templatePath = __DIR__ . '/../../../includes/templates-mail/' . $templateName;

        if (!file_exists($templatePath)) {
            throw new Exception("Template email introuvable: $templateName");
        }

        $html = file_get_contents($templatePath);

        // Remplacer les variables {{variableName}} par leurs valeurs
        foreach ($variables as $key => $value) {
            $html = str_replace('{{' . $key . '}}', htmlspecialchars($value), $html);
        }

        return $html;
    }

    /**
     * Méthode générique pour envoyer un email via SMTP
     */
    private function sendEmail($to, $subject, $html)
    {
        try {
            // Connexion au serveur SMTP
            $smtp = fsockopen($this->smtpHost, $this->smtpPort, $errno, $errstr, 30);

            if (!$smtp) {
                throw new Exception("Connexion SMTP impossible: $errstr ($errno)");
            }

            // Lecture de la réponse initiale
            $this->readSMTP($smtp);

            // EHLO
            fputs($smtp, "EHLO " . $this->smtpHost . "\r\n");
            $this->readSMTP($smtp);

            // STARTTLS
            fputs($smtp, "STARTTLS\r\n");
            $this->readSMTP($smtp);
            stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);

            // EHLO après TLS
            fputs($smtp, "EHLO " . $this->smtpHost . "\r\n");
            $this->readSMTP($smtp);

            // AUTH LOGIN
            fputs($smtp, "AUTH LOGIN\r\n");
            $this->readSMTP($smtp);

            fputs($smtp, base64_encode($this->smtpUsername) . "\r\n");
            $this->readSMTP($smtp);

            fputs($smtp, base64_encode($this->smtpPassword) . "\r\n");
            $this->readSMTP($smtp);

            // MAIL FROM
            fputs($smtp, "MAIL FROM: <" . $this->fromEmail . ">\r\n");
            $this->readSMTP($smtp);

            // RCPT TO
            fputs($smtp, "RCPT TO: <" . $to . ">\r\n");
            $this->readSMTP($smtp);

            // DATA
            fputs($smtp, "DATA\r\n");
            $this->readSMTP($smtp);

            // Headers et contenu
            $headers = "From: {$this->fromName} <{$this->fromEmail}>\r\n";
            $headers .= "To: <{$to}>\r\n";
            $headers .= "Subject: {$subject}\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "\r\n";

            fputs($smtp, $headers . $html . "\r\n.\r\n");
            $this->readSMTP($smtp);

            // QUIT
            fputs($smtp, "QUIT\r\n");
            $this->readSMTP($smtp);

            fclose($smtp);

            return [
                'success' => true,
                'message' => 'Email envoyé avec succès'
            ];
        } catch (Exception $e) {
            error_log('SMTP Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Lire la réponse SMTP
     */
    private function readSMTP($smtp)
    {
        $response = '';
        while ($line = fgets($smtp, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }
}
