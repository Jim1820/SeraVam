<?php
class Validator
{
    private static function s($v): string { return trim((string)($v ?? '')); }

    public static function passwordErrors(string $pwd, int $min): ?string
    {
        if (strlen($pwd) < $min)            return "Le mot de passe doit contenir au moins $min caractères.";
        if (!preg_match('/[a-z]/', $pwd))   return 'Ajoutez au moins une lettre minuscule.';
        if (!preg_match('/[A-Z]/', $pwd))   return 'Ajoutez au moins une lettre majuscule.';
        if (!preg_match('/\d/', $pwd))      return 'Ajoutez au moins un chiffre.';
        return null;
    }

    public static function validateRegister(array $in, UserRepository $repo, int $pwdMin): array
    {
        $v = [
            'nom'       => self::s($in['nom'] ?? ''),
            'prenom'    => self::s($in['prenom'] ?? ''),
            'email'     => mb_strtolower(self::s($in['email'] ?? '')),
            'telephone' => self::s($in['telephone'] ?? ''),
        ];
        $password = (string)($in['password'] ?? '');
        $confirm  = (string)($in['confirm_password'] ?? '');
        $err = ['nom' => '', 'prenom' => '', 'email' => '', 'password' => '', 'confirm_password' => '', 'telephone' => ''];

        if ($v['nom'] === '' || mb_strlen($v['nom']) > 100)       $err['nom'] = 'Le nom est requis (100 caractères max).';
        if ($v['prenom'] === '' || mb_strlen($v['prenom']) > 100) $err['prenom'] = 'Le prénom est requis (100 caractères max).';

        if ($v['email'] === '')                                    $err['email'] = "L'adresse e-mail est requise.";
        elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL))   $err['email'] = "Le format de l'adresse e-mail est invalide.";
        elseif ($repo->emailExists($v['email']))                   $err['email'] = 'Cette adresse e-mail est déjà utilisée.';

        if ($v['telephone'] !== '' && !preg_match('/^\+?[0-9 .\-]{7,20}$/', $v['telephone']))
            $err['telephone'] = 'Numéro de téléphone invalide.';

        if ($password === '')                                      $err['password'] = 'Le mot de passe est requis.';
        elseif (($m = self::passwordErrors($password, $pwdMin)))   $err['password'] = $m;

        if ($confirm === '' || $confirm !== $password)             $err['confirm_password'] = 'La confirmation ne correspond pas au mot de passe.';

        return ['ok' => !array_filter($err), 'errors' => $err, 'values' => $v];
    }

    public static function validateLogin(array $in): array
    {
        $v = ['email' => mb_strtolower(self::s($in['email'] ?? ''))];
        $err = ['email' => '', 'password' => '', 'log' => ''];
        if ($v['email'] === '' || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Saisissez une adresse e-mail valide.';
        if ((string)($in['password'] ?? '') === '')                                $err['password'] = 'Saisissez votre mot de passe.';
        return ['ok' => !array_filter($err), 'errors' => $err, 'values' => $v];
    }
}
