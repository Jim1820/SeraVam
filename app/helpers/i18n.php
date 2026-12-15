<?php
function current_language(): string
{
    $language = $_SESSION['language'] ?? 'fr';
    return in_array($language, ['fr', 'mg'], true) ? $language : 'fr';
}

function t(string $key): string
{
    $translations = [
        'fr' => [
            'profile.title' => 'Mon profil',
            'profile.edit' => 'Modifier mes informations',
            'profile.password' => 'Changer mon mot de passe',
            'profile.language' => 'Langue',
            'profile.notifications' => 'Notifications',
            'profile.notifications_help' => 'Recevoir les notifications liées aux opérations.',
            'profile.save' => 'Enregistrer les préférences',
        ],
        'mg' => [
            'profile.title' => 'Ny mombamomba',
            'profile.edit' => 'Hanova ny mombamomba',
            'profile.password' => 'Hanova ny teny miafina',
            'profile.language' => 'Fiteny',
            'profile.notifications' => 'Fampandrenesana',
            'profile.notifications_help' => 'Handray fampandrenesana momba ny asa.',
            'profile.save' => 'Hitahiry ny safidy',
        ],
    ];
    $language = current_language();
    return $translations[$language][$key] ?? $translations['fr'][$key] ?? $key;
}
