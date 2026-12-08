<?php
/** @var \Closure(mixed): string $e */
$pageTitle = ($title ?? 'Erreur') . ' — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<section class="card">
    <h1><?= $e($title ?? 'Erreur') ?></h1>
    <p><?= $e($message ?? 'Une erreur est survenue.') ?></p>
    <a class="button secondary" href="<?= $e($base_url ?? '/') ?>">Retour à l’accueil</a>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
