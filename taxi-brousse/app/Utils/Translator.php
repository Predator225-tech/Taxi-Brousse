<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Dictionnaire bilingue simple (français / anglais) pour les libellés principaux.
 */
class Translator
{
    /** @var array<string, array<string, string>> */
    private static array $messages = [
        'fr' => [
            'nav.home' => 'Accueil',
            'nav.users' => 'Utilisateurs',
            'nav.slots' => 'Créneaux',
            'nav.dashboard' => 'Tableau de bord',
            'nav.trash' => 'Corbeille',
            'nav.admin' => 'Administration',
            'nav.accounts' => 'Comptes',
            'nav.journal' => 'Journal',
            'nav.trips' => 'Trajets',
            'nav.bookings' => 'Réservations',
            'nav.logout' => 'Se déconnecter',
            'nav.login' => 'Se connecter',
            'nav.register' => 'Inscription',
        ],
        'en' => [
            'nav.home' => 'Home',
            'nav.users' => 'Users',
            'nav.slots' => 'Slots',
            'nav.dashboard' => 'Dashboard',
            'nav.trash' => 'Trash',
            'nav.admin' => 'Admin',
            'nav.accounts' => 'Accounts',
            'nav.journal' => 'Audit Log',
            'nav.trips' => 'Trips',
            'nav.bookings' => 'Bookings',
            'nav.logout' => 'Logout',
            'nav.login' => 'Login',
            'nav.register' => 'Register',
        ],
    ];

    public static function translate(string $lang, string $key): string
    {
        $code = ($lang === 'en') ? 'en' : 'fr';
        if (isset(self::$messages[$code][$key])) {
            return self::$messages[$code][$key];
        }
        if (isset(self::$messages['fr'][$key])) {
            return self::$messages['fr'][$key];
        }
        return $key;
    }
}

