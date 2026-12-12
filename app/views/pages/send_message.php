<?php
session_start();
include __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user']['id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['receiver_id'], $_POST['message'])) {
    $pdo = Database::getConnection();
    
    $user1 = $_SESSION['user']['id'];
    $user2 = (int)$_POST['receiver_id'];
    $content = trim($_POST['message']);
    
    if ($user1 == $user2) {
        die("Vous ne pouvez pas vous envoyer un message à vous-même.");
    }
    
    if (!empty($content)) {
        try {
            // Vérifier si une conversation existe déjà
            $stmt = $pdo->prepare('
                SELECT id FROM conversations 
                WHERE (user_1 = ? AND user_2 = ?) 
                   OR (user_1 = ? AND user_2 = ?)
                LIMIT 1
            ');
            $stmt->execute([$user1, $user2, $user2, $user1]);
            $existing_conv = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing_conv) {
                // Utiliser la conversation existante
                $conversation_id = $existing_conv['id'];
            } else {
                // Créer une nouvelle conversation
                $stmt = $pdo->prepare('INSERT INTO conversations (user_1, user_2) VALUES (?, ?)');
                $stmt->execute([$user1, $user2]);
                $conversation_id = $pdo->lastInsertId();
            }
            
            // Ajouter le message
            $stmt = $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, content) VALUES (?, ?, ?)');
            $stmt->execute([$conversation_id, $user1, $content]);
            
            // Rediriger vers la conversation
            header('Location: message.php?conv_id=' . $conversation_id);
            exit();
            
        } catch (PDOException $e) {
            die("Erreur : " . $e->getMessage());
        }
    }
}

header('Location: message.php');
exit();
?>