<?php
$pageTitle = 'Accueil — Taxi-Brousse';
include __DIR__ . '/header.php';
$isManager = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);
?>
<section class="hero">
    <h1><?= $e($tr('home.title', 'Voyagez sereinement avec Taxi-Brousse')) ?></h1>
    <p><?= $e($tr('home.subtitle', 'Consultez les départs et tarifs en temps réel, réservez vos places facilement et gérez vos trajets entre les grandes villes de Madagascar.')) ?></p>
    <div class="actions">
        <a class="button" href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('home.cta_trips', 'Voir les trajets')) ?></a>
        <?php if ($isManager): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>clients"><?= $e($tr('home.cta_clients', 'Gérer les utilisateurs')) ?></a>
        <?php elseif (isset($authUser) && is_array($authUser)): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('home.cta_book', 'Réserver un trajet')) ?></a>
        <?php else: ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>register"><?= $e($tr('home.cta_register', 'Créer un compte')) ?></a>
        <?php endif; ?>
    </div>
</section>

<div class="grid-3">
    <article class="card interactive feature-card">
        <div>
            <span class="feature-tag"><?= $e($tr('home.card1_tag', 'Billetterie')) ?></span>
            <h2><?= $e($tr('home.card1_title', 'Trajets & Tarifs')) ?></h2>
            <p class="muted"><?= $e($tr('home.card1_desc', 'Recherchez par ville de départ, destination, catégorie et places disponibles.')) ?></p>
        </div>
        <a class="button secondary" href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('home.card1_btn', 'Explorer les trajets')) ?></a>
    </article>

    <article class="card interactive feature-card">
        <div>
            <span class="feature-tag"><?= $e($tr('home.card2_tag', 'Réservation')) ?></span>
            <h2><?= $e($tr('home.card2_title', 'Places & Sièges')) ?></h2>
            <p class="muted"><?= $e($tr('home.card2_desc', 'Réservez rapidement vos places avec plan interactif de la cabine et mise à jour immédiate.')) ?></p>
        </div>
        <a class="button secondary" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('home.card2_btn', 'Réserver maintenant')) ?></a>
    </article>

    <article class="card interactive feature-card">
        <div>
            <span class="feature-tag"><?= $e($tr('home.card3_tag', 'Espace sécurisé')) ?></span>
            <h2><?= $e($tr('home.card3_title', 'Accès par rôle')) ?></h2>
            <p class="muted"><?= $e($tr('home.card3_desc', 'Gestion dédiée pour les voyageurs, agents de guichet, gestionnaires de coopérative et administrateurs.')) ?></p>
        </div>
        <?php if ($isManager): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>clients"><?= $e($tr('home.card3_btn_clients', 'Ouvrir les utilisateurs')) ?></a>
        <?php elseif (isset($authUser) && is_array($authUser)): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>reservations"><?= $e($tr('home.card3_btn_bookings', 'Mes réservations')) ?></a>
        <?php else: ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>login"><?= $e($tr('home.card3_btn_login', 'Se connecter')) ?></a>
        <?php endif; ?>
    </article>
</div>
<?php include __DIR__ . '/footer.php'; ?>
