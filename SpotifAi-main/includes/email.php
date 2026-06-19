<?php
// includes/email.php
// Fonctionnalité : Envoi d'emails via Resend API
//Templates dans includes/templates-mail/

// Charger la configuration sécurisée
$config = require_once __DIR__ . '/../config/secret.php';

// Configuration Resend
define('RESEND_API_URL', 'https://api.resend.com/emails');
define('DEFAULT_FROM_EMAIL', 'onboarding@resend.dev');
define('DEFAULT_FROM_NAME', 'SpotifAi');

class EmailService
{
    private $apiKey;
    private $apiUrl;
    private $defaultFromEmail;
    private $defaultFromName;

    //Constructeur - Initialise la configuration Resend
    public function __construct()
    {
        global $config;
        $this->apiKey = $config['resend_api_key'] ?? null;

        if (!$this->apiKey) {
            throw new Exception('Clé API Resend manquante dans config/secret.php');
        }

        $this->apiUrl = RESEND_API_URL;
        $this->defaultFromEmail = DEFAULT_FROM_EMAIL;
        $this->defaultFromName = DEFAULT_FROM_NAME;
    }

    /**
     * Send email via Resend API
     * @param array $emailData
     * @return array RESTful response
     */
    public function sendEmail($emailData)
    {
        // Vérifier que to, subject, html sont présents
        $requiredFields = ['to', 'subject', 'html'];
        foreach ($requiredFields as $field) {
            if (empty($emailData[$field])) {
                return [
                    'success' => false,
                    'error' => "Le champ '$field' est requis",
                    'code' => 'MISSING_FIELD'
                ];
            }
        }

        // Préparer données pour Resend API
        $from = $emailData['from'] ?? $this->defaultFromName . ' <' . $this->defaultFromEmail . '>';

        $data = [
            'from' => $from,
            'to' => is_array($emailData['to']) ? $emailData['to'] : [$emailData['to']], // Resend veut un array
            'subject' => $emailData['subject'],
            'html' => $emailData['html']
        ];

        return $this->callResendApi($data);
    }

    /**
     * Appel direct à l'API Resend via cURL
     * Gère les erreurs de connexion et les réponses HTTP
     * 
     * @param array $data Données à envoyer à Resend (from, to, subject, html)
     * @return array Réponse standardisée avec success, message, data/error
     */
    private function callResendApi($data)
    {
        // Configuration cURL pour Resend
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json'
            ],
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        // Erreur de connexion cURL
        if ($curlError) {
            error_log("RESEND ERROR - cURL: " . $curlError);
            return [
                'success' => false,
                'error' => 'Erreur de connexion à l\'API email',
                'code' => 'CURL_ERROR'
            ];
        }

        $responseData = json_decode($response, true);

        // Succès (codes 2xx)
        if ($httpCode >= 200 && $httpCode < 300) {
            error_log("RESEND SUCCESS - Email ID: " . ($responseData['id'] ?? 'N/A'));
            return [
                'success' => true,
                'message' => 'Email envoyé avec succès',
                'data' => $responseData
            ];
        }

        // Erreur API (codes 4xx/5xx)
        error_log("RESEND ERROR - HTTP $httpCode: " . $response);
        return [
            'success' => false,
            'error' => $responseData['message'] ?? 'Erreur API Resend',
            'code' => 'API_ERROR',
            'http_code' => $httpCode
        ];
    }

    /**
     * Send verification email
     * @param string $email
     * @param string $token
     * @param string $username
     * @return array RESTful response
     */
    public function sendVerificationEmail($email, $token, $username)
    {
        $template = $this->getVerificationTemplate($token, $username);

        return $this->sendEmail([
            'to' => $email,
            'subject' => 'Vérifiez votre email - SpotifAi',
            'html' => $template
        ]);
    }

    /**
     * Send password reset email
     * @param string $email
     * @param string $token
     * @param string $username
     * @return array RESTful response
     */
    public function sendPasswordResetEmail($email, $token, $username)
    {
        $template = $this->getPasswordResetTemplate($token, $email, $username);

        return $this->sendEmail([
            'to' => $email,
            'subject' => 'Réinitialisation de mot de passe - SpotifAi',
            'html' => $template
        ]);
    }

    //Charge le template de vérification et remplace {{username}}, {{token}}, {{verifyUrl}}

    private function getVerificationTemplate($token, $username)
    {
        $templatePath = __DIR__ . '/templates-mail/email-verification.html';

        // Si pas de template → email basique
        if (!file_exists($templatePath)) {
            $verifyUrl = "http://localhost:8080/api/user/auth/verify-email?token=" . urlencode($token);
            return "<h1>SpotifAi</h1><p>Bonjour " . htmlspecialchars($username) . ",</p><p><a href='$verifyUrl'>Vérifier mon email</a></p>";
        }

        // Remplacer variables dans template HTML
        $template = file_get_contents($templatePath);
        $verifyUrl = "http://localhost:8080/api/user/auth/verify-email";

        return str_replace(
            ['{{username}}', '{{token}}', '{{verifyUrl}}'],
            [htmlspecialchars($username), htmlspecialchars($token), $verifyUrl],
            $template
        );
    }

    // Charge le template de reset et remplace {{username}}, {{resetUrl}}

    private function getPasswordResetTemplate($token, $email, $username)
    {
        $templatePath = __DIR__ . '/templates-mail/email-password-reset.html';
        $resetUrl = "http://localhost/SpotifAi/pages/reset-password.php?token=" . urlencode($token) . "&email=" . urlencode($email);

        // Si pas de template → email basique
        if (!file_exists($templatePath)) {
            return "<h1>SpotifAi</h1><p>Bonjour " . htmlspecialchars($username) . ",</p><p><a href='$resetUrl'>Réinitialiser mon mot de passe</a></p>";
        }

        // Remplacer variables dans template HTML
        $template = file_get_contents($templatePath);

        return str_replace(
            ['{{username}}', '{{resetUrl}}'],
            [htmlspecialchars($username), $resetUrl],
            $template
        );
    }
}

// Instance globale
$emailService = new EmailService();

// ==========================================
// FONCTIONS PUBLIQUES
// ==========================================

// Envoi d'email générique avec réponse détaillée
function sendEmail($emailData)
{
    global $emailService;
    return $emailService->sendEmail($emailData);
}

// Email de vérification

function sendVerificationEmail($email, $token, $username)
{
    global $emailService;
    return $emailService->sendVerificationEmail($email, $token, $username);
}

// Email de reset de mot de passe

function sendPasswordResetEmail($email, $token, $username)
{
    global $emailService;
    return $emailService->sendPasswordResetEmail($email, $token, $username);
}
