<?php
$pageTitle = 'Créneaux & Disponibilités des voitures — Taxi-Brousse';
include __DIR__ . '/../header.php';
$isAdmin = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && $authUser['role'] === 'administrateur';
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="<?= $e($baseUrl) ?>">Accueil</a> ›
    <span>Créneaux des voitures</span>
</nav>

<div class="toolbar">
    <div>
        <h1>Créneaux &amp; disponibilités des voitures</h1>
        <p class="muted">Le gestionnaire remet la voiture disponible après le voyage ; l’administrateur valide ou bloque les créneaux.</p>
    </div>
    <?php if ($isAdmin): ?>
        <a class="button" href="<?= $e($baseUrl) ?>admin/voitures">Gérer les voitures (Admin)</a>
    <?php endif; ?>
</div>

<section class="card">
    <?php if (empty($slots)): ?>
        <p class="empty">Aucun créneau de voiture enregistré.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date et heure</th>
                        <th>Voiture</th>
                        <th>Immatriculation</th>
                        <th>Catégorie</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($slots as $slot): ?>
                    <tr>
                        <td><strong><?= $e($slot['date_heure']) ?></strong></td>
                        <td><?= $e($slot['marque']) ?> <?= $e($slot['modele']) ?> (<?= (int) $slot['places'] ?> pl.)</td>
                        <td><span class="badge"><?= $e($slot['numero_immatriculation']) ?></span></td>
                        <td><?= $e($slot['statut_nom']) ?></td>
                        <td>
                            <?php if ((int) $slot['disponible'] === 1): ?>
                                <span class="badge success">Disponible</span>
                            <?php else: ?>
                                <span class="badge danger">Indisponible / En voyage</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <?php if ((int) $slot['disponible'] === 0): ?>
                                <form method="post" action="<?= $e($baseUrl) ?>disponibilites/<?= (int) $slot['id'] ?>/remettre-disponible">
                                    <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                                    <button type="submit" class="button">Remettre disponible</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($isAdmin): ?>
                                <form method="post" action="<?= $e($baseUrl) ?>admin/disponibilites/<?= (int) $slot['id'] ?>/toggle">
                                    <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                                    <button type="submit" class="button secondary">
                                        <?= (int) $slot['disponible'] === 1 ? 'Bloquer le créneau' : 'Valider le créneau' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../footer.php'; ?>

