<?php
$pageTitle = 'Connexion — Taxi-Brousse';
$actionBase = '/';
if (isset($base_url)) {
    $actionBase = $base_url;
}
include __DIR__ . '/../header.php';
?>
<div class="card">
    <h1>Connexion</h1>
    <?php if (!empty($error)): ?>
        <p style="color:#ff6b6b;"><?= $e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $e($actionBase) ?>login">
        <p><label>Email<br><input type="email" name="email" required></label></p>
        <p><label>Mot de passe<br><input type="password" name="password" required></label></p>
        <button type="submit">Se connecter</button>
    </form>
</div>
<?php include __DIR__ . '/../footer.php'; ?>