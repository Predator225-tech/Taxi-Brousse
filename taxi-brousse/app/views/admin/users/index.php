<?php
$pageTitle = 'Gestion des comptes & rôles — Administration';
include __DIR__ . '/../../header.php';
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="<?= $e($baseUrl) ?>">Accueil</a> ›
    <a href="<?= $e($baseUrl) ?>admin/voitures">Administration</a> ›
    <span>Comptes &amp; Rôles</span>
</nav>

<div class="toolbar">
    <div>
        <h1>Gestion des comptes &amp; rôles</h1>
        <p class="muted">Ajoutez un nouveau gestionnaire ou modifiez le rôle des comptes existants.</p>
    </div>
    <a class="button secondary" href="<?= $e($baseUrl) ?>admin/voitures">Gérer les voitures</a>
</div>

<?php if (!empty($error)): ?>
    <div class="notice error"><?= $e($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="notice success"><?= $e($success) ?></div>
<?php endif; ?>

<section class="card">
    <h2>Ajouter un nouveau gestionnaire (ou compte)</h2>
    <form method="post" action="<?= $e($baseUrl) ?>admin/utilisateurs">
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
        <div class="form-grid">
            <div class="field">
                <label for="full_name">Nom complet</label>
                <input id="full_name" type="text" name="full_name" placeholder="Ex: Responsable Gare" required>
            </div>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input id="email" type="email" name="email" placeholder="gestionnaire2@demo.mg" required>
            </div>
        </div>
        <div class="form-grid">
            <div class="field">
                <label for="password">Mot de passe (min. 8 caractères)</label>
                <input id="password" type="password" name="password" minlength="8" required>
            </div>
            <div class="field">
                <label for="role">Rôle attribué</label>
                <select id="role" name="role" required>
                    <option value="gestionnaire" selected>Gestionnaire</option>
                    <option value="utilisateur">Utilisateur (Guichetier / Voyageur)</option>
                    <option value="administrateur">Administrateur</option>
                </select>
            </div>
        </div>
        <button type="submit">Créer le compte</button>
    </form>
</section>

<section class="card">
    <h2>Comptes enregistrés (<?= count($users) ?>)</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Catégorie / Rôle</th>
                    <th>Statut</th>
                    <th>Modifier le rôle</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?= (int) $u['id'] ?></td>
                    <td><strong><?= $e($u['full_name']) ?></strong></td>
                    <td><?= $e($u['email']) ?></td>
                    <td><span class="badge"><?= $e($u['role']) ?></span></td>
                    <td>
                        <?php if ((int) $u['is_active'] === 1): ?>
                            <span class="badge success">Actif</span>
                        <?php else: ?>
                            <span class="badge danger">Inactif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= $e($baseUrl) ?>admin/utilisateurs/<?= (int) $u['id'] ?>/role" class="actions">
                            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                            <select name="role" aria-label="Rôle">
                                <?php foreach (['utilisateur', 'gestionnaire', 'administrateur'] as $r): ?>
                                    <option value="<?= $e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $e($r) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="button secondary">Appliquer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>

