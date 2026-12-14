<?php
/** @var \Closure(mixed): string $e */
$pageTitle = ($title ?? 'Erreur') . ' — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<section class="card">
    <h1><?= isset($title) ? $e($title) : $e($tr('common.error', 'Erreur')) ?></h1>
    <p><?= isset($message) ? $e($message) : $e($tr('common.error_generic', 'Une erreur est survenue.')) ?></p>
    <a class="button secondary" href="<?= $e($baseUrl) ?>"><?= $e($tr('common.back_home', 'Retour à l’accueil')) ?></a>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
