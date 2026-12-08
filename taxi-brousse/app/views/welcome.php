<?php
/** @var \Closure(mixed): string $e */
$pageTitle = 'Accueil — Taxi-Brousse';
include __DIR__ . '/header.php';
?>
<section class="card">
    <h1>Bienvenue sur Taxi-Brousse</h1>
    <?php if (!empty($message)): ?>
        <p><?= $e($message) ?></p>
    <?php endif; ?>
    <p class="muted">
        Environnement : <?= $e($env ?? $app_env ?? 'development') ?>
        · Debug : <?= !empty($debug) ? 'activé' : 'désactivé' ?>
    </p>
    <div class="actions">
        <a class="button" href="<?= $e($base_url ?? '/') ?>clients">Gérer les clients</a>
        <a class="button secondary" href="<?= $e($base_url ?? '/') ?>trajets">Voir les trajets</a>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
