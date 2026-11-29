<?php
/*********************************************************************
    class.mfa.php

    MFA management for staff

    Copyright (c)  2024 Compumatik
    http://www.compumatik.com/

*********************************************************************/

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class StaffMFA {
    private $staff_id;
    private $code;
    private $expires;
    
    public function __construct($staff_id) {
        $this->staff_id = $staff_id;
    }
    
    public  function generateCode() {
        $this->code = sprintf("%06d", mt_rand(0, 999999));
        
        // Use UTC for consistency
        $now = new DateTime('now', new DateTimeZone('UTC'));
        $expires = clone $now;
        $expires->modify('+5 minutes');
        
        $this->expires = $expires->format('Y-m-d H:i:s');
        
        
        $sql = 'INSERT INTO '.STAFF_MFA_TABLE.' SET staff_id='.db_input($this->staff_id).
               ', code='.db_input($this->code).
               ', created=UTC_TIMESTAMP()'.
               ', expires='.db_input($this->expires);
        
        if(!db_query($sql)){
            
            //var_dump($sql);
            return false;
            
        }
            
        return $this->code;
    }
    
    public function sendCode($email) {
        
        
        error_log("Starting MFA code sending process for email: $email");
        
        // Générer un nouveau code si nécessaire
        if (!$this->generateCode()) {
                    var_dump("pb gen code");
            error_log("Failed to generate MFA code");
            return false;
        }
        
        error_log("Using MFA code: " . $this->code);
        
        // FALLBACK: Si l'envoi d'email échoue, utiliser un code de secours
        $email_sent = $this->sendEmailCode($email);
        
        if (!$email_sent) {
                    var_dump("le mail passe pas");
            error_log("Email sending failed, using fallback method");
            return $this->useFallbackMethod($email);
        }
        
        
        return true;
    }
    
    private function sendEmailCode($email) {
        // Récupérer la configuration SMTP active
        $smtp_config = $this->getSmtpConfig();
        
        // Inclure PHPMailer
        require_once(INCLUDE_DIR . 'phpmailer/src/PHPMailer.php');
        require_once(INCLUDE_DIR . 'phpmailer/src/SMTP.php');
        require_once(INCLUDE_DIR . 'phpmailer/src/Exception.php');

        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            
            // Configuration de debug (réduire après test)
            $mail->SMTPDebug = 1;  // Debug minimal en production
            $mail->Debugoutput = function($str, $level) {
                error_log("PHPMailer Debug: " . $str);
            };
            
            // Configuration SMTP dynamique
            $mail->isSMTP();
            $mail->Host = $smtp_config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $smtp_config['username'];
            $mail->Password = $smtp_config['password'];
            $mail->Port = $smtp_config['port'];
            $mail->Timeout = $smtp_config['timeout'];
            
            // Configuration du chiffrement
            switch ($smtp_config['encryption']) {
                case 'ssl':
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                    break;
                case 'tls':
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    break;
                default:
                    $mail->SMTPSecure = false;
            }
            
            // Force PLAIN authentication (plus compatible)
            $mail->AuthType = 'PLAIN';
            
            // Paramètres de connexion
            $mail->SMTPKeepAlive = false;
            $mail->CharSet = 'UTF-8';
            
            // Configuration des emails
            $mail->setFrom($smtp_config['from_email'], $smtp_config['from_name']);
            $mail->addAddress($email);
            
            if ($smtp_config['reply_to_email']) {
                $mail->addReplyTo($smtp_config['reply_to_email'], $smtp_config['reply_to_name']);
            }
            
            // Contenu
            $mail->isHTML(true);
            $mail->Subject = 'Code de vérification MFA - ' . ($smtp_config['from_name'] ?: 'Compumatik');
            $mail->Body = $this->getEmailTemplate($this->code);
            $mail->AltBody = 'Votre code de vérification MFA est: ' . $this->code . '. Ce code expire dans 10 minutes.';
            
            error_log("Attempting to send email via PHPMailer with config ID: " . $smtp_config['id']);
            $result = $mail->send();
            
            if ($result) {
                error_log("Email sent successfully to: $email using config: " . $smtp_config['host']);
                return true;
            } else {
                error_log("Email sending failed: " . $mail->ErrorInfo);
                return false;
            }
            
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            error_log("PHPMailer Error: " . $e->getMessage());
            return false;
        } catch (Exception $e) {
            error_log("General Error: " . $e->getMessage());
            return false;
        }
    }
    
    private function getSmtpConfig() {
        $sql = "SELECT * FROM ost_mfa_credential WHERE active=1 ORDER BY updated DESC LIMIT 1";
        $res = db_query($sql);
        
        if ($res && ($row = db_fetch_array($res))) {
            return $row;
        }
        
        // Configuration par défaut si aucune n'est trouvée
        error_log("No active SMTP configuration found, using fallback config");
        return [
            'id' => 0,
            'host' => 'mail.smtp2go.com',
            'port' => 2525,
            'username' => 'compu-mfa',
            'password' => defined('MFA_SMTP_PASS') ? MFA_SMTP_PASS : '', // set in include/ost-config.php
            'encryption' => 'tls',
            'from_email' => 'compu-mfa@compumatik.com',
            'from_name' => 'Compumatik MFA',
            'reply_to_email' => 'noreply@compumatik.com',
            'reply_to_name' => 'Compumatik Support',
            'timeout' => 30
        ];
    }
    
    
    private function useFallbackMethod($email) {
        // Méthode de secours : stocker le code dans la session et le logs
        $_SESSION['mfa_fallback_code'] = $this->code;
        $_SESSION['mfa_fallback_email'] = $email;
        $_SESSION['mfa_fallback_time'] = time();
        
        // Log du code pour l'administrateur (à des fins de dépannage)
        error_log("MFA FALLBACK CODE for $email: " . $this->code . " (expires in 10 minutes)");
        
        // Envoyer un email d'alerte à l'administrateur
        $this->sendAdminAlert($email);
        
        return true;
    }
    
    private function sendAdminAlert($email) {
        error_log("ALERT: MFA fallback activated for user email: $email - SMTP service unavailable");
        // Ici, vous pouvez ajouter d'autres notifications d'alerte
    }
    
    private function getEmailTemplate($code) {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
                .header { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
                .code { font-size: 24px; font-weight: bold; color: #007bff; text-align: center; padding: 20px; background-color: #f8f9fa; border-radius: 5px; margin: 20px 0; }
                .footer { font-size: 12px; color: #666; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Code de vérification MFA - Compumatik</h2>
                </div>
                
                <p>Bonjour,</p>
                
                <p>Voici votre code de vérification pour accéder au panneau d'administration :</p>
                
                <div class='code'>$code</div>
                
                <p><strong>Important :</strong></p>
                <ul>
                    <li>Ce code expire dans 5 minutes</li>
                    <li>N'utilisez ce code que si vous venez de vous connecter</li>
                    <li>Ne partagez jamais ce code avec personne</li>
                </ul>
                
                <p>Si vous n'avez pas demandé ce code, ignorez cet email.</p>
                
                <div class='footer'>
                    <p>Cet email a été envoyé automatiquement par le système Compumatik.<br>
                    Ne répondez pas à cet email.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    
    public function verifyCode($code) {
        $sql = 'SELECT id FROM '.STAFF_MFA_TABLE.
               ' WHERE staff_id='.db_input($this->staff_id).
               ' AND code='.db_input($code).
               ' AND expires > UTC_TIMESTAMP()'.  // Compare with UTC
               ' AND used=0'.
               ' ORDER BY created DESC LIMIT 1';
               
        if($res = db_query($sql)) {
            if($row = db_fetch_array($res)) {
                // Mark code as used
                db_query('UPDATE '.STAFF_MFA_TABLE.' SET used=1 WHERE id='.$row['id']);
                return true;
            }
        }
        return false;
    }
    
    public static function isEnabled($staff_id) {
        // Bypass MFA si activé globalement
        if(defined('MFA_BYPASS_ENABLED') && MFA_BYPASS_ENABLED) return false;
        
        // Vérifier si la MFA est activée pour cet utilisateur
        $sql = 'SELECT mfa_enabled, last_mfa_check FROM '.STAFF_TABLE.' WHERE staff_id='.db_input($staff_id);
        $res = db_query($sql);
        $row = db_fetch_array($res);
        
        if(!$row || !$row['mfa_enabled']) {
            return false; // MFA désactivée pour cet utilisateur
        }
        
        // Vérifier la fréquence de vérification
        return self::isMFACheckRequired($staff_id, $row['last_mfa_check']);
    }
    
    public static function isMFACheckRequired($staff_id, $last_mfa_check) {
        // Récupérer la fréquence configurée
        $sql = 'SELECT mfa_frequency_days FROM ost_mfa_credential WHERE active=1 LIMIT 1';
        $res = db_query($sql);
        $config = db_fetch_array($res);
        
        if(!$config) {
            return true; // Pas de configuration, demander la MFA
        }
        
        $frequency_days = $config['mfa_frequency_days'] ?? 7;
        
        // Si jamais vérifié, demander la MFA
        if(!$last_mfa_check) {
            return true;
        }
        
        // Calculer le nombre de jours depuis la dernière vérification
        $last_check_timestamp = strtotime($last_mfa_check);
        $days_since_last_check = (time() - $last_check_timestamp) / (24 * 60 * 60);
        
        // Demander la MFA si la fréquence est dépassée
        return $days_since_last_check >= $frequency_days;
    }
    
    public static function recordMFACheck($staff_id) {
        // Enregistrer la vérification MFA réussie
        $sql = 'UPDATE '.STAFF_TABLE.' SET last_mfa_check=NOW() WHERE staff_id='.db_input($staff_id);
        return db_query($sql);
    }
    
    public static function getMFAEmail($staff_id) {
        $sql = 'SELECT mfa_email FROM '.STAFF_TABLE.' WHERE staff_id='.db_input($staff_id);
        $res = db_query($sql);
        list($email) = db_fetch_row($res);
        return $email;
    }
    
    public static function cleanupOldCodes() {
        return db_query('DELETE FROM '.STAFF_MFA_TABLE.' WHERE expires < NOW()');
    }
} 