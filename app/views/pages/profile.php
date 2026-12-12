<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Metis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .profile-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .profile-header {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            padding: 40px 20px;
            text-align: center;
            color: white;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid white;
            margin-bottom: 15px;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: auto;
            margin-right: auto;
        }
        .profile-avatar i {
            font-size: 60px;
            color: white;
        }
        .profile-body {
            padding: 30px;
        }
        .info-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 20px;
        }
        .info-icon.user {
            background: rgba(99, 102, 241, 0.1);
            color: #6366f1;
        }
        .info-icon.email {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }
        .info-icon.id {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }
        .info-label {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
        }
        .btn-back {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(99, 102, 241, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="profile-card">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <h2 class="mb-1"><?php echo htmlspecialchars($user['prenom'] ?? 'Utilisateur'); ?></h2>
                        <p class="mb-0 opacity-75">Membre Metis</p>
                    </div>
                    
                    <div class="profile-body">
                        <div class="info-item">
                            <div class="info-icon user">
                                <i class="bi bi-person"></i>
                            </div>
                            <div>
                                <div class="info-label">Prénom</div>
                                <div class="info-value"><?php echo htmlspecialchars($user['prenom'] ?? 'Non défini'); ?></div>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon email">
                                <i class="bi bi-envelope"></i>
                            </div>
                            <div>
                                <div class="info-label">Email</div>
                                <div class="info-value"><?php echo htmlspecialchars($user['email'] ?? 'Non défini'); ?></div>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon id">
                                <i class="bi bi-hash"></i>
                            </div>
                            <div>
                                <div class="info-label">ID Utilisateur</div>
                                <div class="info-value">#<?php echo htmlspecialchars($user['id'] ?? '0'); ?></div>
                            </div>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="/home" class="btn btn-back">
                                <i class="bi bi-arrow-left me-2"></i>Retour à l'accueil
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
