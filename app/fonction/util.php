<?php
function redirectWithDelay(string $url, int $seconds): void
{
    $ms = $seconds * 1000;
    echo "
    <style>
        .loader {
            border: 6px solid #eee;
            border-top: 6px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            100% { transform: rotate(360deg); }
        }
    </style>

    <div class='loader'></div>
    <p style='text-align:center'>Redirection en cours...</p>

    <script>
        setTimeout(() => {
            window.location.href = '{$url}';
        }, {$ms});
    </script>";
    exit;
}

function checkRedirect(string $url): void
{
    if (!isset($_SESSION['user'])) {
        Flight::redirect('/login');
        return;
    }

    Flight::render("pages/{$url}", [
        'prenom' => $_SESSION['user']['prenom']
    ]);
}

function logout(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        session_destroy();
    }

    Flight::redirect('/login');
    exit;
}






?>