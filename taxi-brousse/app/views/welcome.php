<?php
$pageTitle = 'Accueil — Taxi-Brousse';
include __DIR__ . '/header.php';
$isManager = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);
?>
<section class="hero">
    <h1>Voyagez sereinement avec Taxi-Brousse</h1>
    <p>
        Consultez les départs et tarifs en temps réel, réservez vos places facilement
        et gérez vos trajets entre les grandes villes de Madagascar.
    </p>
    <div class="actions">
        <a class="button" href="<?= $e($baseUrl) ?>trajets">Voir les trajets</a>
        <?php if ($isManager): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>clients">Gérer les clients</a>
        <?php elseif (isset($authUser) && is_array($authUser)): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>reservations/create">Réserver un trajet</a>
        <?php else: ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>register">Créer un compte</a>
        <?php endif; ?>
    </div>
</section>

<div class="grid-3">
    <article class="card interactive feature-card">
        <div>
            <span class="feature-tag">Billetterie</span>
            <h2>Trajets &amp; Tarifs</h2>
            <p class="muted">Recherchez par ville de départ, destination, catégorie (Standard, Premium, VIP) et places disponibles.</p>
        </div>
        <a class="button secondary" href="<?= $e($baseUrl) ?>trajets">Explorer les trajets</a>
    </article>

    <article class="card interactive feature-card">
        <div>
            <span class="feature-tag">Réservation</span>
            <h2>Places &amp; Sièges</h2>
            <p class="muted">Réservez rapidement vos places avec sélection de siège disponible et mise à jour immédiate.</p>
        </div>
        <a class="button secondary" href="<?= $e($baseUrl) ?>reservations/create">Réserver maintenant</a>
    </article>

    <article class="card interactive feature-card">
        <div>
            <span class="feature-tag">Espace sécurisé</span>
            <h2>Accès par rôle</h2>
            <p class="muted">Gestion dédiée pour les voyageurs, agents de guichet, gestionnaires de coopérative et administrateurs.</p>
        </div>
        <?php if ($isManager): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>clients">Ouvrir les clients</a>
        <?php elseif (isset($authUser) && is_array($authUser)): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>reservations">Mes réservations</a>
        <?php else: ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>login">Se connecter</a>
        <?php endif; ?>
    </article>
</div>
<?php include __DIR__ . '/footer.php'; ?>
