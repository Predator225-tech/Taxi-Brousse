<?php
$pageTitle = 'Inscription — Taxi-Brousse';
$actionBase = '/';
if (isset($base_url)) {
    $actionBase = $base_url;
}
include __DIR__ . '/../header.php';
?>
<div class="card">
    <h1>Inscription</h1>
    <?php if (!empty($error)): ?>
        <p style="color:#ff6b6b;"><?= $e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $e($actionBase) ?>register">
        <p><label>Nom complet<br><input type="text" name="full_name" required></label></p>
        <p><label>Email<br><input type="email" name="email" required></label></p>
        <p><label>Téléphone<br><input type="text" name="phone"></label></p>
        <p><label>CIN / Identifiant<br><input type="text" name="cin_or_id"></label></p>
        <p><label>Adresse<br><input type="text" name="address"></label></p>
        <p><label>Mot de passe<br><input type="password" name="password" required></label></p>
        <button type="submit">Créer mon compte</button>
    </form>
</div>
<?php include __DIR__ . '/../footer.php'; ?>