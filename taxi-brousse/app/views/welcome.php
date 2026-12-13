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

    <form class="hero-search" method="get" action="<?= $e($baseUrl) ?>trajets">
        <input
            type="text"
            name="q"
            placeholder="<?= $e($tr('home.search_ph', 'Ex : Antsirabe, Toamasina, Mahajanga...')) ?>"
            aria-label="<?= $e($tr('trips.search', 'Recherche')) ?>"
        >
        <input type="date" name="date" aria-label="<?= $e($tr('trips.date', 'Date de départ')) ?>">
        <button type="submit"><?= $e($tr('home.search_btn', 'Rechercher un trajet')) ?></button>
    </form>

    <div class="quick-routes" aria-label="Trajets populaires">
        <a class="route-chip" href="<?= $e($baseUrl) ?>trajets?q=Antsirabe">Tana → Antsirabe</a>
        <a class="route-chip" href="<?= $e($baseUrl) ?>trajets?q=Toamasina">Tana → Toamasina</a>
        <a class="route-chip" href="<?= $e($baseUrl) ?>trajets?q=Mahajanga">Tana → Mahajanga</a>
        <a class="route-chip" href="<?= $e($baseUrl) ?>trajets?q=Fianarantsoa">Tana → Fianarantsoa</a>
    </div>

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

<div class="section-head">
    <div>
        <h2><?= $e($tr('home.fleet_title', 'Notre flotte pour votre voyage')) ?></h2>
        <p class="muted"><?= $e($tr('home.fleet_sub', 'Choisissez le niveau de confort adapté à votre trajet et réservez votre siège directement dans la cabine.')) ?></p>
    </div>
    <div class="fleet-tabs" role="tablist" aria-label="Filtrer par catégorie de véhicule">
        <button type="button" class="fleet-tab active" data-fleet-filter="all"><?= $e($tr('home.fleet_all', 'Toutes')) ?></button>
        <button type="button" class="fleet-tab" data-fleet-filter="standard">Standard</button>
        <button type="button" class="fleet-tab" data-fleet-filter="classe">Classe</button>
        <button type="button" class="fleet-tab" data-fleet-filter="premium">Premium</button>
    </div>
</div>

<div class="grid-3" id="fleet-grid">
    <article class="card interactive fleet-card" data-fleet-category="standard">
        <div class="fleet-media">
            <img class="fleet-img" src="<?= $e($baseUrl) ?>img/fleet/standard.jpg" alt="Taxi-Brousse catégorie Standard — Mercedes Sprinter" loading="lazy">
            <span class="fleet-badge">Standard</span>
        </div>
        <div class="fleet-body">
            <h3>Mercedes Sprinter · Standard</h3>
            <p class="muted"><?= $e($tr('home.std_desc', 'Minibus fiable et ponctuel pour vos liaisons quotidiennes inter-villes au meilleur tarif.')) ?></p>
            <div class="fleet-specs">
                <span class="badge">16–18 places</span>
                <span class="badge">Bagages inclus</span>
                <span class="badge">Départs quotidiens</span>
            </div>
            <div class="fleet-footer">
                <span class="fleet-price"><?= $e($tr('home.from_price', 'Dès')) ?> 15 000 Ar</span>
                <a class="button" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('home.fleet_book', 'Réserver')) ?></a>
            </div>
        </div>
    </article>

    <article class="card interactive fleet-card" data-fleet-category="classe">
        <div class="fleet-media">
            <img class="fleet-img" src="<?= $e($baseUrl) ?>img/fleet/classe.jpg" alt="Taxi-Brousse catégorie Classe — Volkswagen Crafter" loading="lazy">
            <span class="fleet-badge accent">Classe</span>
        </div>
        <div class="fleet-body">
            <h3>VW Crafter · Classe Confort</h3>
            <p class="muted"><?= $e($tr('home.cls_desc', 'Espace jambes élargi, climatisation et soute sécurisée pour voyager détendu sur longue distance.')) ?></p>
            <div class="fleet-specs">
                <span class="badge">14–16 places</span>
                <span class="badge">Climatisation</span>
                <span class="badge">Soute sécurisée</span>
            </div>
            <div class="fleet-footer">
                <span class="fleet-price"><?= $e($tr('home.from_price', 'Dès')) ?> 25 000 Ar</span>
                <a class="button" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('home.fleet_book', 'Réserver')) ?></a>
            </div>
        </div>
    </article>

    <article class="card interactive fleet-card" data-fleet-category="premium">
        <div class="fleet-media">
            <img class="fleet-img" src="<?= $e($baseUrl) ?>img/fleet/premium.jpg" alt="Taxi-Brousse catégorie Premium VIP — Sprinter Grand Confort" loading="lazy">
            <span class="fleet-badge">Premium VIP</span>
        </div>
        <div class="fleet-body">
            <h3>Sprinter VIP · Premium</h3>
            <p class="muted"><?= $e($tr('home.prm_desc', 'Confort VIP : sièges inclinables grand format, climatisation, prises USB et arrêt express.')) ?></p>
            <div class="fleet-specs">
                <span class="badge">12 places VIP</span>
                <span class="badge">Prises USB</span>
                <span class="badge">Express</span>
            </div>
            <div class="fleet-footer">
                <span class="fleet-price"><?= $e($tr('home.from_price', 'Dès')) ?> 40 000 Ar</span>
                <a class="button" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('home.fleet_book', 'Réserver')) ?></a>
            </div>
        </div>
    </article>
</div>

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

<script nonce="<?= $e($cspNonce) ?>">
(function () {
    var tabs = document.querySelectorAll('.fleet-tab');
    var cards = document.querySelectorAll('.fleet-card');
    if (!tabs.length || !cards.length) {
        return;
    }
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var filter = tab.getAttribute('data-fleet-filter');
            tabs.forEach(function (t) { t.classList.remove('active'); });
            tab.classList.add('active');
            cards.forEach(function (card) {
                var cat = card.getAttribute('data-fleet-category');
                card.hidden = (filter !== 'all' && cat !== filter);
            });
        });
    });
})();
</script>
<?php include __DIR__ . '/footer.php'; ?>
