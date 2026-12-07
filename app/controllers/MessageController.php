<?php
class MessageController
{
    public function showMessage()
    {
        // Render the message view
        Flight::render('pages/message', [
            'title' => 'Message',
            'user_name' => $_SESSION['user_name'] ?? 'Guest',
        ]);
    }
}