<?php
class UserService
{
  private $repo;
  public function __construct(UserRepository $repo)
  {
    $this->repo = $repo;
  }

  public function register(array $values, $plainPassword)
  {
    $hash = password_hash((string) $plainPassword, PASSWORD_DEFAULT);
    return (int) $this->repo->create(
      $values['nom'],
      $values['prenom'],
      $values['email'],
      $hash,
      $values['telephone']
    );
  }

  /** Retourne le jeton en clair (pour le lien). Seul le hash est stocké. */
  public function issueVerificationToken(int $userId): string
  {
    $token = bin2hex(random_bytes(32));
    $expires = gmdate('Y-m-d\TH:i:s\Z', time() + 24 * 3600);
    $this->repo->createAuthToken($userId, 'verify_email', hash('sha256', $token), $expires);
    return $token;
  }

  /** @return string 'ok' | 'invalid' | 'expired' | 'used' */
  public function verifyEmail(string $token): string
  {
    if (!preg_match('/^[a-f0-9]{64}$/', $token))
      return 'invalid';
    $row = $this->repo->findAuthToken('verify_email', hash('sha256', $token));
    if (!$row)
      return 'invalid';
    if ($row['used_at'] !== null)
      return 'used';
    if (strtotime($row['expires_at']) < time())
      return 'expired';
    return $this->repo->consumeVerifyToken((int) $row['id'], (int) $row['user_id']) ? 'ok' : 'used';
  }

  /** Renvoi du lien : ne révèle jamais si l'e-mail existe. */
  public function resendVerification(string $email): ?array
  {
    $user = $this->repo->findByEmail($email);
    if (!$user || !empty($user['email_verified_at']))
      return null;
    return ['user' => $user, 'token' => $this->issueVerificationToken((int) $user['id'])];
  }

  public function getProfile(int $id): ?array
  {
    return $this->repo->findProfile($id);
  }

  /** @return array{ok:bool,errors:array,values:array} */
  public function updateProfile(int $id, array $in): array
  {
    $v = [
      'nom' => trim((string) ($in['nom'] ?? '')),
      'prenom' => trim((string) ($in['prenom'] ?? '')),
      'telephone' => trim((string) ($in['telephone'] ?? '')),
    ];
    $err = [];
    if ($v['nom'] === '' || mb_strlen($v['nom']) > 100)
      $err['nom'] = 'Le nom est requis (100 caractères max).';
    if ($v['prenom'] === '' || mb_strlen($v['prenom']) > 100)
      $err['prenom'] = 'Le prénom est requis (100 caractères max).';
    if ($v['telephone'] !== '' && !preg_match('/^\+?[0-9 .\-]{7,20}$/', $v['telephone']))
      $err['telephone'] = 'Numéro de téléphone invalide.';

    if (!$err) {
      $this->repo->updateProfile($id, $v['nom'], $v['prenom'], $v['telephone'] ?: null);
    }
    return ['ok' => !$err, 'errors' => $err, 'values' => $v];
  }

  /** @return array{ok:bool,errors:array} */
  public function changePassword(int $id, string $current, string $new, string $confirm): array
  {
    $err = [];
    $user = $this->repo->findById($id);
    if (!$user || !password_verify($current, $user['password_hash'])) {
      $err['current_password'] = 'Mot de passe actuel incorrect.';
    }
    if (strlen($new) < 10 || !preg_match('/[A-Z]/', $new) || !preg_match('/[a-z]/', $new) || !preg_match('/\d/', $new)) {
      $err['new_password'] = '10 caractères min., avec majuscule, minuscule et chiffre.';
    } elseif ($new === $current) {
      $err['new_password'] = 'Le nouveau mot de passe doit être différent de l’ancien.';
    }
    if ($new !== $confirm) {
      $err['confirm_password'] = 'La confirmation ne correspond pas.';
    }
    if (!$err) {
      $this->repo->updatePassword($id, password_hash($new, PASSWORD_DEFAULT));
    }
    return ['ok' => !$err, 'errors' => $err];
  }

  public function getPreferences(int $id): array
  {
    return $this->repo->findPreferences($id);
  }

  public function updatePreferences(int $id, array $input): array
  {
    $language = (string)($input['language'] ?? 'fr');
    if (!in_array($language, ['fr', 'mg'], true)) {
      $language = 'fr';
    }
    $notifications = ($input['notifications_enabled'] ?? '') === '1';
    $this->repo->savePreferences($id, $language, $notifications);
    return ['language' => $language, 'notifications_enabled' => $notifications ? 1 : 0];
  }
}
