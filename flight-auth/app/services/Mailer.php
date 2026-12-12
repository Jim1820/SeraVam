<?php
/**
 * Envoi d'e-mails. En développement (pas de serveur SMTP), les messages sont écrits dans
 * storage/mails.log : ouvrez ce fichier pour récupérer les liens.
 * En production, remplacez send() par PHPMailer / Symfony Mailer (SMTP).
 */
class Mailer
{
    public function __construct(private array $config) {}

    public function send(string $to, string $subject, string $body): bool
    {
        $dir = dirname(__DIR__, 2) . '/storage';
        if (!is_dir($dir)) { mkdir($dir, 0775, true); }

        if (getenv('APP_ENV') !== 'production') {
            file_put_contents($dir . '/mails.log',
                "[" . date('c') . "] To: $to\nSubject: $subject\n$body\n---\n", FILE_APPEND | LOCK_EX);
            return true;
        }
        $headers = "From: {$this->config['mail_from']}\r\nContent-Type: text/plain; charset=UTF-8";
        return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }

    public function verification(string $to, string $prenom, string $token): bool
    {
        $link = rtrim($this->config['app_url'], '/') . '/verify-email?token=' . $token;
        return $this->send($to, 'Confirmez votre adresse e-mail',
            "Bonjour $prenom,\n\nConfirmez votre adresse en cliquant ici (valable 24 h) :\n$link\n");
    }

    public function reset(string $to, string $token): bool
    {
        $link = rtrim($this->config['app_url'], '/') . '/reset-password?token=' . $token;
        return $this->send($to, 'Réinitialisation du mot de passe',
            "Vous avez demandé à réinitialiser votre mot de passe (lien valable 30 min) :\n$link\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n");
    }
}
