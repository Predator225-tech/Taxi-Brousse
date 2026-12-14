<?php
$pageTitle = 'Gestion des comptes & rôles — Administration';
include __DIR__ . '/../../header.php';
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
    <a href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('nav.admin', 'Administration')) ?></a> ›
    <span><?= $e($tr('accounts.crumb', 'Comptes & Rôles')) ?></span>
</nav>

<div class="toolbar">
    <div>
        <h1><?= $e($tr('accounts.title', 'Gestion des comptes & rôles')) ?></h1>
        <p class="muted"><?= $e($tr('accounts.sub', 'Ajoutez un nouveau gestionnaire ou modifiez le rôle des comptes existants.')) ?></p>
    </div>
    <a class="button secondary" href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('accounts.manage_cars', 'Gérer les voitures')) ?></a>
</div>

<?php if (!empty($error)): ?>
    <div class="notice error"><?= $e($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="notice success"><?= $e($success) ?></div>
<?php endif; ?>

<section class="card">
    <h2><?= $e($tr('accounts.add_title', 'Ajouter un nouveau gestionnaire (ou compte)')) ?></h2>
    <form method="post" action="<?= $e($baseUrl) ?>admin/utilisateurs">
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
        <div class="form-grid">
            <div class="field">
                <label for="full_name"><?= $e($tr('profile.name', 'Nom complet')) ?></label>
                <input id="full_name" type="text" name="full_name" placeholder="Ex: Responsable Gare" required>
            </div>
            <div class="field">
                <label for="email"><?= $e($tr('profile.email', 'Adresse e-mail')) ?></label>
                <input id="email" type="email" name="email" placeholder="gestionnaire2@demo.mg" required>
            </div>
        </div>
        <div class="form-grid">
            <div class="field">
                <label for="password"><?= $e($tr('accounts.pwd_min', 'Mot de passe (min. 8 caractères)')) ?></label>
                <input id="password" type="password" name="password" minlength="8" required>
            </div>
            <div class="field">
                <label for="role"><?= $e($tr('accounts.role_assigned', 'Rôle attribué')) ?></label>
                <select id="role" name="role" required>
                    <option value="gestionnaire" selected><?= $e($tr('accounts.role_manager_label', 'Gestionnaire')) ?></option>
                    <option value="utilisateur"><?= $e($tr('accounts.role_user_label', 'Utilisateur (Guichetier / Voyageur)')) ?></option>
                    <option value="administrateur"><?= $e($tr('accounts.role_admin_label', 'Administrateur')) ?></option>
                </select>
            </div>
        </div>
        <button type="submit"><?= $e($tr('accounts.create_btn', 'Créer le compte')) ?></button>
    </form>
</section>

<section class="card">
    <h2><?= $e($tr('accounts.list_title', 'Comptes enregistrés')) ?> (<?= count($users) ?>)</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= $e($tr('clients.col_name', 'Nom')) ?></th>
                    <th><?= $e($tr('accounts.col_email', 'Email')) ?></th>
                    <th><?= $e($tr('clients.col_role', 'Catégorie / Rôle')) ?></th>
                    <th><?= $e($tr('common.status', 'Statut')) ?></th>
                    <th><?= $e($tr('accounts.col_change_role', 'Modifier le rôle')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?= (int) $u['id'] ?></td>
                    <td><strong><?= $e($u['full_name']) ?></strong></td>
                    <td><?= $e($u['email']) ?></td>
                    <td><span class="badge"><?= $e($trVal($u['role'])) ?></span></td>
                    <td>
                        <?php if ((int) $u['is_active'] === 1): ?>
                            <span class="badge success"><?= $e($tr('common.active', 'Actif')) ?></span>
                        <?php else: ?>
                            <span class="badge danger"><?= $e($tr('common.inactive', 'Inactif')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= $e($baseUrl) ?>admin/utilisateurs/<?= (int) $u['id'] ?>/role" class="actions">
                            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                            <select name="role" aria-label="<?= $e($tr('accounts.role_assigned', 'Rôle')) ?>">
                                <?php foreach (['utilisateur', 'gestionnaire', 'administrateur'] as $r): ?>
                                    <option value="<?= $e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $e($trVal($r)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="button secondary"><?= $e($tr('common.apply', 'Appliquer')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>

