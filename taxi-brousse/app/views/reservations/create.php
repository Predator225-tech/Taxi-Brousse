<?php
/** @var \Closure(mixed): string $e */
/** @var string $baseUrl */
/** @var string $cspNonce */
/** @var array<int, array<string, mixed>> $trajets */
/** @var int $selectedTrajetId */
/** @var int $selectedStatusId */
$pageTitle = 'Réserver un trajet — Taxi-Brousse';

$selectedTrajet = null;
if (isset($selectedTrajetId) && (int) $selectedTrajetId > 0) {
    foreach ($trajets as $t) {
        if ((int) $t['id'] === (int) $selectedTrajetId) {
            $selectedTrajet = $t;
            break;
        }
    }
}

$initialBannerClass = 'tariff-bg-default';
$initialTariffLabel = '';
$pageBackdropClass = 'backdrop-fleet-standard';
if ($selectedTrajet !== null && !empty($selectedTrajet['tarifs'])) {
    foreach ($selectedTrajet['tarifs'] as $tarifItem) {
        if ((int) $selectedStatusId === (int) $tarifItem['status_voiture_id']) {
            $slug = strtolower((string) $tarifItem['status_voiture_nom']);
            if (in_array($slug, ['standard', 'classe', 'premium'], true)) {
                $initialBannerClass = 'tariff-bg-' . $slug;
                $pageBackdropClass = 'backdrop-fleet-' . $slug;
            }
            $initialTariffLabel = (string) $tarifItem['status_voiture_nom'];
            break;
        }
    }
}

include __DIR__ . '/../header.php';

$prefilledName = '';
if (isset($authUser) && is_array($authUser) && isset($authUser['full_name'])) {
    $prefilledName = (string) $authUser['full_name'];
}

$cityBgMap = [
    'antsirabe' => 'city-bg-antsirabe',
    'toamasina' => 'city-bg-toamasina',
    'mahajanga' => 'city-bg-mahajanga',
    'fianarantsoa' => 'city-bg-fianarantsoa',
    'antananarivo' => 'city-bg-antananarivo',
];
$cityBackdropMap = [
    'antsirabe' => 'backdrop-city-antsirabe',
    'toamasina' => 'backdrop-city-toamasina',
    'mahajanga' => 'backdrop-city-mahajanga',
    'fianarantsoa' => 'backdrop-city-fianarantsoa',
    'antananarivo' => 'backdrop-city-antananarivo',
];
?>
<div class="form-shell">
    <section id="tariff-hero-banner" class="photo-banner immersive-head <?= $e($initialBannerClass) ?>">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
            <a href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('nav.trips', 'Trajets')) ?></a> ›
            <span><?= $e($tr('bookings.new', 'Nouvelle réservation')) ?></span>
        </nav>
        <h1><?= $e($tr('bookings.create_title', 'Réserver un trajet')) ?></h1>
        <?php if ($selectedTrajet !== null): ?>
            <p class="meta">
                <?= $e($tr('bookings.selected_trip', 'Trajet choisi')) ?> : <strong><?= $e($selectedTrajet['name']) ?></strong>
                <span id="tariff-banner-badge"><?= $initialTariffLabel !== '' ? ' · ' . $e($tr('bookings.category_prefix', 'Catégorie')) . ' ' . $e($trVal($initialTariffLabel)) : '' ?></span>
                · <a href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('bookings.change_trip', 'Changer de trajet')) ?></a>
            </p>
        <?php else: ?>
            <p class="muted"><?= $e($tr('bookings.create_sub', 'Cliquez directement sur l’itinéraire de votre choix pour commencer votre réservation.')) ?></p>
        <?php endif; ?>
    </section>

    <section class="card immersive-body">
        <?php if (!empty($error)): ?>
            <div class="notice error"><?= $e($error) ?></div>
        <?php endif; ?>

        <?php if ($selectedTrajet === null): ?>
            <div class="field">
                <label for="trip-picker-search"><?= $e($tr('bookings.filter_trips', 'Filtrer les trajets disponibles')) ?></label>
                <input id="trip-picker-search" type="search" autocomplete="off" placeholder="<?= $e($tr('bookings.filter_trips_ph', 'Tapez une ville : Antsirabe, Toamasina, Mahajanga...')) ?>">
            </div>

            <?php if (empty($trajets)): ?>
                <p class="empty"><?= $e($tr('bookings.no_active_trips', 'Aucun trajet actif avec des places disponibles pour le moment.')) ?></p>
            <?php else: ?>
                <div class="trip-picker-grid" id="trip-picker-grid">
                    <?php foreach ($trajets as $trajet): ?>
                        <?php
                        $cityKey = isset($trajet['arrival_city']) ? strtolower(trim((string) $trajet['arrival_city'])) : '';
                        $tripCityClass = isset($cityBgMap[$cityKey]) ? $cityBgMap[$cityKey] : 'city-bg-default';
                        $tripBackdropClass = isset($cityBackdropMap[$cityKey]) ? $cityBackdropMap[$cityKey] : 'backdrop-fleet-standard';
                        ?>
                        <a
                            class="trip-picker-card"
                            href="<?= $e($baseUrl) ?>reservations/create?trajet_id=<?= (int) $trajet['id'] ?>"
                            data-trip-search="<?= $e(strtolower($trajet['name'] . ' ' . $trajet['departure_city'] . ' ' . $trajet['arrival_city'])) ?>"
                            data-backdrop-class="<?= $e($tripBackdropClass) ?>"
                        >
                            <div class="trip-card-head <?= $e($tripCityClass) ?>">
                                <span class="trip-picker-route">
                                    <?= $e($trajet['departure_city']) ?> → <?= $e($trajet['arrival_city']) ?>
                                </span>
                            </div>
                            <div class="trip-card-body">
                                <span class="meta">
                                    <?= $e($trajet['name']) ?>
                                    <?php if (!empty($trajet['departure_at'])): ?>
                                        · <?= $e($trajet['departure_at']) ?>
                                    <?php endif; ?>
                                </span>
                                <div class="trip-picker-meta">
                                    <span class="badge success"><?= (int) $trajet['available_seats'] ?> <?= $e($tr('bookings.seats_unit', 'place(s)')) ?></span>
                                    <strong><?= $e($tr('home.from_price', 'Dès')) ?> <?= number_format((float) $trajet['unit_price'], 0, ',', ' ') ?> Ar</strong>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
                <p id="trip-picker-empty" class="empty" hidden><?= $e($tr('bookings.filter_trips_empty', 'Aucun trajet ne correspond à votre recherche.')) ?></p>
            <?php endif; ?>
        <?php elseif (empty($selectedTrajet['tarifs'])): ?>
            <div class="notice error"><?= $e($tr('bookings.no_tariffs', 'Aucun tarif par catégorie n’est configuré pour ce trajet. Contactez un gestionnaire.')) ?></div>
            <a class="button secondary" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('bookings.choose_other_trip', 'Choisir un autre trajet')) ?></a>
        <?php else: ?>
            <form method="post" action="<?= $e($baseUrl) ?>reservations/select-seats">
                <input type="hidden" name="product_id" value="<?= (int) $selectedTrajet['id'] ?>">

                <div class="form-section">
                    <p class="form-section-title"><?= $e($tr('bookings.step1_tariff', '1. Choisissez votre catégorie de tarif')) ?></p>

                    <div class="tariff-cards" role="radiogroup" aria-label="<?= $e($tr('bookings.category_prefix', 'Catégorie')) ?>">
                        <?php foreach ($selectedTrajet['tarifs'] as $idx => $tarif): ?>
                            <?php
                            $slug = strtolower((string) $tarif['status_voiture_nom']);
                            $isChecked = ((int) $selectedStatusId === (int) $tarif['status_voiture_id'])
                                || ((int) $selectedStatusId <= 0 && $idx === 0);
                            ?>
                            <label
                                class="tariff-option <?= $isChecked ? 'selected' : '' ?>"
                                data-tariff-slug="<?= $e($slug) ?>"
                                data-tariff-name="<?= $e($trVal($tarif['status_voiture_nom'])) ?>"
                            >
                                <input
                                    type="radio"
                                    name="status_voiture_id"
                                    value="<?= (int) $tarif['status_voiture_id'] ?>"
                                    <?= $isChecked ? 'checked' : '' ?>
                                    required
                                >
                                <span class="tariff-option-name"><?= $e($trVal($tarif['status_voiture_nom'])) ?></span>
                                <span class="tariff-option-price"><?= number_format((float) $tarif['prix'], 0, ',', ' ') ?> Ar</span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="field">
                        <label for="quantity"><?= $e($tr('bookings.quantity', 'Nombre de places')) ?></label>
                        <input
                            id="quantity"
                            type="number"
                            name="quantity"
                            min="1"
                            max="<?= (int) $selectedTrajet['available_seats'] ?>"
                            value="1"
                            required
                        >
                        <p class="meta"><?= (int) $selectedTrajet['available_seats'] ?> <?= $e($tr('bookings.available_on_trip', 'place(s) disponible(s) sur ce trajet.')) ?></p>
                    </div>
                </div>

                <div class="form-section">
                    <p class="form-section-title"><?= $e($tr('bookings.step2_passenger', '2. Informations du voyageur')) ?></p>

                    <div class="field">
                        <label for="customer_name"><?= $e($tr('bookings.passenger_name', 'Nom du voyageur (Client)')) ?></label>
                        <input
                            id="customer_name"
                            type="text"
                            name="customer_name"
                            value="<?= $e($prefilledName) ?>"
                            <?= $prefilledName !== '' ? 'readonly' : 'required' ?>
                        >
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="customer_phone"><?= $e($tr('bookings.phone_opt', 'Téléphone (optionnel)')) ?></label>
                            <input
                                id="customer_phone"
                                type="text"
                                name="customer_phone"
                                value="<?= isset($defaultPhone) ? $e($defaultPhone) : '' ?>"
                                placeholder="Ex: 034 00 000 00"
                            >
                        </div>

                        <div class="field">
                            <label for="customer_cin"><?= $e($tr('bookings.cin_opt', 'CIN / Identifiant (optionnel)')) ?></label>
                            <input
                                id="customer_cin"
                                type="text"
                                name="customer_cin"
                                value="<?= isset($defaultCin) ? $e($defaultCin) : '' ?>"
                                placeholder="Ex: 101 234 567 890"
                            >
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <p class="form-section-title"><?= $e($tr('bookings.step3_notes', '3. Remarques')) ?></p>

                    <div class="field">
                        <label for="notes"><?= $e($tr('bookings.notes_opt', 'Notes (optionnel)')) ?></label>
                        <textarea id="notes" name="notes" placeholder="<?= $e($tr('bookings.notes_ph', 'Bagages, point de ramassage, remarques...')) ?>"></textarea>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit"><?= $e($tr('bookings.next_seats', 'Choisir le créneau et les places →')) ?></button>
                    <a class="button secondary" href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>

<script nonce="<?= $e($cspNonce) ?>">
(function () {
    var pageBackdrop = document.getElementById('page-backdrop');
    var allBackdropClasses = [
        'backdrop-city-antsirabe',
        'backdrop-city-toamasina',
        'backdrop-city-mahajanga',
        'backdrop-city-fianarantsoa',
        'backdrop-city-antananarivo',
        'backdrop-fleet-standard',
        'backdrop-fleet-classe',
        'backdrop-fleet-premium'
    ];
    function setPageBackdrop(cls) {
        if (!pageBackdrop || !cls) {
            return;
        }
        allBackdropClasses.forEach(function (c) { pageBackdrop.classList.remove(c); });
        pageBackdrop.classList.add(cls);
    }

    // 1. Filtrage instantané lettre par lettre des cartes de trajets + aperçu immersif au survol
    function normalizeText(str) {
        return (str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }
    var searchInput = document.getElementById('trip-picker-search');
    var tripCards = document.querySelectorAll('.trip-picker-card');
    var tripEmpty = document.getElementById('trip-picker-empty');
    if (searchInput && tripCards.length) {
        function filterTrips() {
            var q = normalizeText(searchInput.value);
            var terms = q === '' ? [] : q.split(/\s+/);
            var visibleCount = 0;
            tripCards.forEach(function (card) {
                var hay = normalizeText((card.getAttribute('data-trip-search') || '') + ' ' + (card.textContent || ''));
                var match = true;
                for (var i = 0; i < terms.length; i++) {
                    if (hay.indexOf(terms[i]) === -1) {
                        match = false;
                        break;
                    }
                }
                card.hidden = !match;
                if (match) {
                    visibleCount++;
                }
            });
            if (tripEmpty) {
                tripEmpty.hidden = (visibleCount > 0);
            }
        }
        searchInput.addEventListener('input', filterTrips);
        searchInput.addEventListener('keyup', filterTrips);
        searchInput.addEventListener('search', filterTrips);
    }
    tripCards.forEach(function (card) {
        card.addEventListener('mouseenter', function () {
            setPageBackdrop(card.getAttribute('data-backdrop-class'));
        });
        card.addEventListener('focus', function () {
            setPageBackdrop(card.getAttribute('data-backdrop-class'));
        });
    });

    // 2. Changement dynamique de l'arrière-plan selon la catégorie de tarif choisie
    var banner = document.getElementById('tariff-hero-banner');
    var badge = document.getElementById('tariff-banner-badge');
    var options = document.querySelectorAll('.tariff-option');
    if (banner && options.length) {
        function applyTariffBanner(option) {
            options.forEach(function (o) { o.classList.remove('selected'); });
            option.classList.add('selected');
            var slug = option.getAttribute('data-tariff-slug') || '';
            var name = option.getAttribute('data-tariff-name') || '';
            banner.classList.remove('tariff-bg-default', 'tariff-bg-standard', 'tariff-bg-classe', 'tariff-bg-premium');
            if (slug === 'standard' || slug === 'classe' || slug === 'premium') {
                banner.classList.add('tariff-bg-' + slug);
                setPageBackdrop('backdrop-fleet-' + slug);
            } else {
                banner.classList.add('tariff-bg-default');
                setPageBackdrop('backdrop-fleet-standard');
            }
            if (badge && name !== '') {
                badge.textContent = ' · ' + <?= json_encode($tr('bookings.category_prefix', 'Catégorie')) ?> + ' ' + name;
            }
        }

        options.forEach(function (option) {
            var radio = option.querySelector('input[type="radio"]');
            if (radio && radio.checked) {
                applyTariffBanner(option);
            }
            option.addEventListener('click', function () {
                if (radio) {
                    radio.checked = true;
                }
                applyTariffBanner(option);
            });
        });
    }
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>
