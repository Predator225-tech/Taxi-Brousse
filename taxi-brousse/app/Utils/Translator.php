<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Dictionnaire bilingue (français / anglais) pour la navigation et les contenus principaux.
 */
class Translator
{
    /** @var array<string, array<string, string>> */
    private static array $messages = [
        'fr' => [
            // Navigation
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

            // Accueil
            'home.title' => 'Voyagez sereinement avec Taxi-Brousse',
            'home.subtitle' => 'Consultez les départs et tarifs en temps réel, réservez vos places facilement et gérez vos trajets entre les grandes villes de Madagascar.',
            'home.cta_trips' => 'Voir les trajets',
            'home.cta_clients' => 'Gérer les utilisateurs',
            'home.cta_book' => 'Réserver un trajet',
            'home.cta_register' => 'Créer un compte',
            'home.card1_tag' => 'Billetterie',
            'home.card1_title' => 'Trajets & Tarifs',
            'home.card1_desc' => 'Recherchez par ville de départ, destination, catégorie (Standard, Classe, Premium) et places disponibles.',
            'home.card1_btn' => 'Explorer les trajets',
            'home.card2_tag' => 'Réservation',
            'home.card2_title' => 'Places & Sièges',
            'home.card2_desc' => 'Réservez rapidement vos places avec plan interactif de la cabine et mise à jour immédiate.',
            'home.card2_btn' => 'Réserver maintenant',
            'home.card3_tag' => 'Espace sécurisé',
            'home.card3_title' => 'Accès par rôle',
            'home.card3_desc' => 'Gestion dédiée pour les voyageurs, agents de guichet, gestionnaires de coopérative et administrateurs.',
            'home.card3_btn_clients' => 'Ouvrir les utilisateurs',
            'home.card3_btn_bookings' => 'Mes réservations',
            'home.card3_btn_login' => 'Se connecter',

            // Trajets
            'trips.title' => 'Trajets & Billetterie',
            'trips.count' => 'trajet(s)',
            'trips.new' => 'Nouveau trajet',
            'trips.book' => 'Réserver un trajet',
            'trips.book_row' => 'Réserver',
            'trips.unavailable' => 'Indisponible',
            'trips.search' => 'Recherche',
            'trips.search_ph' => 'Trajet, code, ville, véhicule',
            'trips.category' => 'Catégorie',
            'trips.all' => 'Toutes',
            'trips.status' => 'Statut',
            'trips.date' => 'Date de départ',
            'trips.filter' => 'Filtrer',
            'trips.empty' => 'Aucun trajet ne correspond aux filtres.',
            'trips.col_trip' => 'Trajet',
            'trips.col_from' => 'Départ',
            'trips.col_to' => 'Arrivée',
            'trips.col_date' => 'Départ prévu',
            'trips.col_price' => 'Tarif',
            'trips.col_seats' => 'Places',
            'trips.col_status' => 'Statut',
            'trips.col_action' => 'Action',

            // Réservations
            'bookings.title' => 'Réservations',
            'bookings.count' => 'réservation(s)',
            'bookings.new' => 'Nouvelle réservation',
            'bookings.empty' => 'Aucune réservation enregistrée pour le moment.',
            'bookings.col_client' => 'Client',
            'bookings.col_trip' => 'Trajet',
            'bookings.col_seats' => 'Places',
            'bookings.col_seat_num' => 'Siège',
            'bookings.col_total' => 'Total',
            'bookings.col_status' => 'Statut',
            'bookings.col_date' => 'Date',

            // Tableau de bord
            'dash.title' => 'Tableau de bord',
            'dash.subtitle' => 'Indicateurs clés et évolution du chiffre d’affaires (hors réservations annulées).',
            'dash.period' => 'Période',
            'dash.p7' => '7 derniers jours',
            'dash.p30' => '30 derniers jours',
            'dash.pall' => 'Tout l’historique',
            'dash.refresh' => 'Actualiser',
            'dash.today' => 'Aujourd’hui',
            'dash.today_desc' => 'Réservations créées aujourd’hui.',
            'dash.revenue' => 'Chiffre d’affaires',
            'dash.pending' => 'En attente',
            'dash.alerts' => 'Alertes opérationnelles',
            'dash.chart_title' => 'Évolution du chiffre d’affaires par jour',
            'dash.chart_empty' => 'Aucune réservation enregistrée sur cette période.',

            // Profil
            'profile.title' => 'Mon profil',
            'profile.role' => 'Rôle actuel',
            'profile.sec_info' => '1. Informations personnelles',
            'profile.name' => 'Nom complet',
            'profile.email' => 'Adresse e-mail',
            'profile.save_info' => 'Enregistrer mes informations',
            'profile.sec_pwd' => '2. Changer de mot de passe',
            'profile.cur_pwd' => 'Ancien mot de passe',
            'profile.new_pwd' => 'Nouveau mot de passe (min. 8 car.)',
            'profile.confirm_pwd' => 'Confirmer le nouveau mot de passe',
            'profile.save_pwd' => 'Mettre à jour le mot de passe',
            'profile.sec_prefs' => '3. Préférences (langue et notifications)',
            'profile.lang_label' => 'Langue de l’interface',
            'profile.notif_label' => 'Activer les notifications (e-mails simulés et alertes)',
            'profile.save_prefs' => 'Enregistrer mes préférences',

            // Authentification
            'auth.login_title' => 'Connexion',
            'auth.login_sub' => 'Accédez à votre espace Taxi-Brousse pour réserver ou gérer les trajets.',
            'auth.password' => 'Mot de passe',
            'auth.remember' => 'Se souvenir de moi',
            'auth.forgot' => 'Mot de passe oublié ?',
            'auth.login_btn' => 'Se connecter',
            'auth.register_title' => 'Inscription',
            'auth.register_sub' => 'Créez votre compte voyageur pour réserver vos trajets Taxi-Brousse.',
            'auth.register_btn' => 'Créer mon compte',
            'auth.already' => 'Déjà inscrit ?',

            // Corbeille & Utilisateurs
            'trash.title' => 'Corbeille & restauration',
            'trash.sub' => 'Éléments supprimés logiquement. La suppression définitive est réservée à l’administrateur.',
            'trash.restore' => 'Restaurer',
            'trash.force_del' => 'Supprimer définitivement',
            'users.title' => 'Utilisateurs',
            'users.new' => 'Nouvel utilisateur',
            'users.manage_roles' => 'Ajouter un gestionnaire / rôles',
            'footer.env' => 'Environnement',
        ],
        'en' => [
            // Navigation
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

            // Home
            'home.title' => 'Travel smoothly with Taxi-Brousse',
            'home.subtitle' => 'Check departures and fares in real time, book your seats easily, and manage trips across Madagascar.',
            'home.cta_trips' => 'Browse trips',
            'home.cta_clients' => 'Manage users',
            'home.cta_book' => 'Book a trip',
            'home.cta_register' => 'Create an account',
            'home.card1_tag' => 'Ticketing',
            'home.card1_title' => 'Trips & Fares',
            'home.card1_desc' => 'Search by departure city, destination, category (Standard, Classe, Premium) and available seats.',
            'home.card1_btn' => 'Explore trips',
            'home.card2_tag' => 'Booking',
            'home.card2_title' => 'Seats & Cabin',
            'home.card2_desc' => 'Book your seats quickly with an interactive vehicle seat map and instant availability updates.',
            'home.card2_btn' => 'Book now',
            'home.card3_tag' => 'Secure space',
            'home.card3_title' => 'Role-based access',
            'home.card3_desc' => 'Dedicated interface for passengers, ticket agents, managers, and administrators.',
            'home.card3_btn_clients' => 'Open users',
            'home.card3_btn_bookings' => 'My bookings',
            'home.card3_btn_login' => 'Sign in',

            // Trips
            'trips.title' => 'Trips & Ticketing',
            'trips.count' => 'trip(s)',
            'trips.new' => 'New trip',
            'trips.book' => 'Book a trip',
            'trips.book_row' => 'Book',
            'trips.unavailable' => 'Unavailable',
            'trips.search' => 'Search',
            'trips.search_ph' => 'Trip, code, city, vehicle',
            'trips.category' => 'Category',
            'trips.all' => 'All',
            'trips.status' => 'Status',
            'trips.date' => 'Departure date',
            'trips.filter' => 'Filter',
            'trips.empty' => 'No trips match the selected filters.',
            'trips.col_trip' => 'Trip',
            'trips.col_from' => 'Departure',
            'trips.col_to' => 'Arrival',
            'trips.col_date' => 'Scheduled departure',
            'trips.col_price' => 'Fare',
            'trips.col_seats' => 'Seats',
            'trips.col_status' => 'Status',
            'trips.col_action' => 'Action',

            // Bookings
            'bookings.title' => 'Bookings',
            'bookings.count' => 'booking(s)',
            'bookings.new' => 'New booking',
            'bookings.empty' => 'No bookings recorded yet.',
            'bookings.col_client' => 'Passenger',
            'bookings.col_trip' => 'Trip',
            'bookings.col_seats' => 'Seats',
            'bookings.col_seat_num' => 'Seat',
            'bookings.col_total' => 'Total',
            'bookings.col_status' => 'Status',
            'bookings.col_date' => 'Date',

            // Dashboard
            'dash.title' => 'Dashboard',
            'dash.subtitle' => 'Key metrics and daily revenue evolution (excluding cancelled bookings).',
            'dash.period' => 'Period',
            'dash.p7' => 'Last 7 days',
            'dash.p30' => 'Last 30 days',
            'dash.pall' => 'All time',
            'dash.refresh' => 'Refresh',
            'dash.today' => 'Today',
            'dash.today_desc' => 'Bookings created today.',
            'dash.revenue' => 'Revenue',
            'dash.pending' => 'Pending',
            'dash.alerts' => 'Operational alerts',
            'dash.chart_title' => 'Daily revenue evolution',
            'dash.chart_empty' => 'No bookings recorded for this period.',

            // Profile
            'profile.title' => 'My Profile',
            'profile.role' => 'Current role',
            'profile.sec_info' => '1. Personal information',
            'profile.name' => 'Full name',
            'profile.email' => 'Email address',
            'profile.save_info' => 'Save my information',
            'profile.sec_pwd' => '2. Change password',
            'profile.cur_pwd' => 'Current password',
            'profile.new_pwd' => 'New password (min. 8 chars)',
            'profile.confirm_pwd' => 'Confirm new password',
            'profile.save_pwd' => 'Update password',
            'profile.sec_prefs' => '3. Preferences (language and notifications)',
            'profile.lang_label' => 'Interface language',
            'profile.notif_label' => 'Enable notifications (simulated emails and alerts)',
            'profile.save_prefs' => 'Save my preferences',

            // Auth
            'auth.login_title' => 'Login',
            'auth.login_sub' => 'Sign in to your Taxi-Brousse account to book or manage trips.',
            'auth.password' => 'Password',
            'auth.remember' => 'Remember me',
            'auth.forgot' => 'Forgot password?',
            'auth.login_btn' => 'Sign in',
            'auth.register_title' => 'Register',
            'auth.register_sub' => 'Create your passenger account to book Taxi-Brousse trips.',
            'auth.register_btn' => 'Create my account',
            'auth.already' => 'Already registered?',

            // Trash & Users
            'trash.title' => 'Trash & Restore',
            'trash.sub' => 'Soft-deleted items. Permanent deletion is restricted to administrators.',
            'trash.restore' => 'Restore',
            'trash.force_del' => 'Delete permanently',
            'users.title' => 'Users',
            'users.new' => 'New user',
            'users.manage_roles' => 'Add manager / roles',
            'footer.env' => 'Environment',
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
