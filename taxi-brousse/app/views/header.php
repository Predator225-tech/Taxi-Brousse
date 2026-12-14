<?php
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$pageTitle = 'Taxi-Brousse';
if (isset($title)) {
    $pageTitle = (string) $title;
}
$baseUrl = '/';
if (isset($base_url)) {
    $baseUrl = (string) $base_url;
}
$cspNonce = '';
if (isset($csp_nonce)) {
    $cspNonce = (string) $csp_nonce;
}
$currentPath = '/';
if (isset($_SERVER['REQUEST_URI'])) {
    $parsedPath = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_string($parsedPath) && $parsedPath !== '') {
        $currentPath = $parsedPath;
    }
}
$isManagerNav = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);
$isAdminNav = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && $authUser['role'] === 'administrateur';
$htmlLang = isset($userLang) && $userLang === 'en' ? 'en' : 'fr';
$tr = static function (string $key, string $fallback) use (&$t): string {
    if (isset($t) && is_callable($t)) {
        return (string) $t($key);
    }
    return $fallback;
};
$trVal = static function ($value) use ($htmlLang): string {
    return \App\Utils\Translator::translateValue($htmlLang, (string) $value);
};
$resolvedBackdropClass = 'backdrop-city-antananarivo';
if (isset($pageBackdropClass) && is_string($pageBackdropClass) && $pageBackdropClass !== '') {
    $resolvedBackdropClass = $pageBackdropClass;
} elseif (strpos($currentPath, '/trajets') === 0) {
    $resolvedBackdropClass = 'backdrop-fleet-classe';
} elseif (strpos($currentPath, '/reservations') === 0) {
    $resolvedBackdropClass = 'backdrop-fleet-standard';
}
?>
<!doctype html>
<html lang="<?= $e($htmlLang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($pageTitle) ?></title>
    <style nonce="<?= $e($cspNonce) ?>">
        :root {
            color-scheme: light;
            /* Palette officielle Taxi-Brousse */
            --navy: #10233f;
            --navy-light: #18345c;
            --accent: #1457c5;
            --accent-hover: #0e449e;
            --accent-soft: #e8f0fe;
            --bg: #dce3ec;
            --panel: #f2f5f9;
            --text: #172033;
            --muted: #52627a;
            --border: #c8d2df;
            --danger: #b42318;
            --danger-hover: #8f1c13;
            --success: #067647;
            /* Grille 8 points (8px) */
            --space-1: 8px;
            --space-2: 16px;
            --space-3: 24px;
            --space-4: 32px;
            --space-5: 40px;
            --space-6: 48px;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --shadow-sm: 0 2px 8px rgba(16, 35, 63, 0.06);
            --shadow-md: 0 8px 24px rgba(16, 35, 63, 0.10);
            --transition: 0.2s ease;
        }
        * { box-sizing: border-box; }
        [hidden] { display: none !important; }
        html, body { height: 100%; }
        body {
            margin: 0;
            min-height: 100vh;
            position: relative;
            display: flex;
            flex-direction: column;
            background: linear-gradient(180deg, #dce3ec 0%, #e1e7ef 55%, #d4dce7 100%);
            background-attachment: fixed;
            color: var(--text);
            font: 16px/1.5 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        /* Arrière-plan photo net pleine largeur avec courbe fluide moderne */
        .page-backdrop-wrap {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 360px;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }
        .page-backdrop {
            position: absolute;
            inset: 0;
            background-color: var(--navy);
            background-size: cover;
            background-position: center;
            transition: background-image 0.45s ease;
        }
        .page-backdrop-wrap::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                rgba(16, 35, 63, 0.40) 0%,
                rgba(16, 35, 63, 0.56) 100%
            );
        }
        .backdrop-wave {
            position: absolute;
            left: 0;
            right: 0;
            bottom: -1px;
            width: 100%;
            height: 64px;
            z-index: 1;
            display: block;
        }
        .backdrop-wave-back {
            fill: rgba(220, 227, 236, 0.42);
        }
        .backdrop-wave-front {
            fill: var(--bg);
        }
        .backdrop-city-antsirabe { background-image: url('/img/cities/antsirabe.jpg'); }
        .backdrop-city-toamasina { background-image: url('/img/cities/toamasina.jpg'); }
        .backdrop-city-mahajanga { background-image: url('/img/cities/mahajanga.jpg'); }
        .backdrop-city-fianarantsoa { background-image: url('/img/cities/fianarantsoa.jpg'); }
        .backdrop-city-antananarivo { background-image: url('/img/cities/antananarivo.jpg'); }
        .backdrop-fleet-standard { background-image: url('/img/fleet/standard.jpg'); }
        .backdrop-fleet-classe { background-image: url('/img/fleet/classe.jpg'); }
        .backdrop-fleet-premium { background-image: url('/img/fleet/premium.jpg'); }
        a {
            color: var(--accent);
            text-decoration: none;
            transition: color var(--transition), background-color var(--transition), transform var(--transition);
        }
        a:hover { text-decoration: underline; }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
            outline: 3px solid rgba(20, 87, 197, 0.35);
            outline-offset: 2px;
        }

        /* Header & Navigation */
        header {
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-light) 100%);
            color: #ffffff;
            border-bottom: 3px solid var(--accent);
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .nav {
            max-width: 1160px;
            margin: 0 auto;
            padding: var(--space-2) var(--space-3);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-2);
        }
        .brand {
            color: #ffffff;
            font-weight: 800;
            font-size: 1.2rem;
            letter-spacing: 0.01em;
            display: inline-flex;
            align-items: center;
            gap: var(--space-1);
        }
        .brand:hover { text-decoration: none; opacity: 0.92; }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: var(--radius-sm);
            background: var(--accent);
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 800;
        }
        nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: var(--space-1);
        }
        nav a {
            color: #e5edfb;
            padding: var(--space-1) var(--space-2);
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-sm);
            font-weight: 500;
        }
        nav a:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            text-decoration: none;
        }
        nav a.active {
            background: var(--accent);
            color: #ffffff;
        }
        .nav-user {
            color: #cbd8ec;
            font-size: 0.875rem;
            padding: var(--space-1) var(--space-2);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            display: inline-flex;
            align-items: center;
        }
        .nav-cta {
            background: var(--accent);
            color: #ffffff;
            font-weight: 600;
        }
        .nav-cta:hover {
            background: var(--accent-hover);
            color: #ffffff;
        }

        /* Layout principal */
        main {
            position: relative;
            z-index: 1;
            flex: 1;
            width: min(1160px, 100%);
            margin: 0 auto;
            padding: var(--space-4) var(--space-3);
            display: flex;
            flex-direction: column;
        }
        footer {
            position: relative;
            z-index: 1;
        }
        /* Contraste blanc garanti pour les en-têtes posés directement sur la photo d'arrière-plan */
        main > .toolbar h1,
        main > h1 {
            color: #ffffff;
            text-shadow: 0 2px 10px rgba(16, 35, 63, 0.55);
        }
        main > .toolbar .muted,
        main > .toolbar .meta,
        main > .toolbar p,
        main > .breadcrumb,
        main > .breadcrumb span {
            color: #eef4ff;
            text-shadow: 0 1px 6px rgba(16, 35, 63, 0.55);
        }
        main > .breadcrumb a,
        main > .toolbar a:not(.button) {
            color: #ffffff;
        }
        main > .toolbar .button {
            box-shadow: 0 6px 18px rgba(16, 35, 63, 0.28);
        }
        h1 {
            margin: 0 0 var(--space-2);
            font-size: clamp(1.5rem, 3vw, 2.1rem);
            line-height: 1.25;
            color: var(--navy);
        }
        h2 {
            margin: 0 0 var(--space-2);
            font-size: 1.25rem;
            color: var(--navy);
        }
        p { margin: 0 0 var(--space-2); }

        /* Cartes & Composants */
        .card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: var(--space-3);
            margin-bottom: var(--space-3);
            box-shadow: var(--shadow-sm);
            transition: box-shadow var(--transition), transform var(--transition);
        }
        .card.interactive:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }
        .auth-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-2) 0;
        }
        .auth-card {
            width: min(480px, 100%);
            margin-bottom: 0;
            padding: var(--space-4);
            box-shadow: var(--shadow-md);
        }
        .form-shell {
            width: min(760px, 100%);
            margin: 0 auto;
        }
        .form-section {
            padding-top: var(--space-2);
            margin-top: var(--space-2);
            border-top: 1px solid var(--border);
        }
        .form-section:first-of-type {
            padding-top: 0;
            margin-top: 0;
            border-top: 0;
        }
        .form-section-title {
            font-size: 0.9rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--accent);
            margin: 0 0 var(--space-2);
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: var(--space-2);
        }

        /* Sélection interactive de créneau et de sièges (Taxi-Brousse) */
        .slot-row { cursor: pointer; }
        .slot-row.selected { background: var(--accent-soft); }
        .slot-row input[type="radio"] { width: 18px; height: 18px; min-height: auto; cursor: pointer; }
        .seat-legend {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
            margin-bottom: var(--space-3);
            font-size: 0.9rem;
        }
        .seat-legend-item {
            display: inline-flex;
            align-items: center;
            gap: var(--space-1);
        }
        .seat-dot {
            width: 16px;
            height: 16px;
            border-radius: 4px;
            border: 2px solid var(--border);
            display: inline-block;
        }
        .seat-dot.free { background: var(--panel); border-color: var(--accent); }
        .seat-dot.selected { background: var(--accent); border-color: var(--accent); }
        .seat-dot.occupied { background: #fee4e2; border-color: #f0b4ae; }
        .seat-dot.driver { background: var(--navy); border-color: var(--navy); }
        .cabin {
            max-width: 460px;
            margin: 0 auto var(--space-3);
            padding: var(--space-3);
            background: var(--bg);
            border: 2px solid var(--navy);
            border-radius: 24px 24px 16px 16px;
            box-shadow: var(--shadow-sm);
        }
        .cabin-windshield {
            text-align: center;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            padding-bottom: var(--space-2);
            margin-bottom: var(--space-2);
            border-bottom: 2px dashed var(--border);
        }
        .cabin-row {
            display: grid;
            grid-template-columns: 1fr 1fr 44px 1fr 1fr;
            gap: var(--space-1);
            margin-bottom: var(--space-1);
            align-items: stretch;
        }
        .cabin-row.front-row {
            margin-bottom: var(--space-2);
            padding-bottom: var(--space-2);
            border-bottom: 1px solid var(--border);
        }
        .cabin-row.front-row .seat-btn.driver {
            grid-column: 1 / 3;
        }
        .cabin-aisle {
            background: rgba(16, 35, 63, 0.06);
            border-left: 1px dashed #b9c5d5;
            border-right: 1px dashed #b9c5d5;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--muted);
            writing-mode: vertical-rl;
            user-select: none;
        }
        .seat-btn {
            min-height: 48px;
            padding: var(--space-1);
            border-radius: var(--radius-sm);
            border: 2px solid var(--accent);
            background: var(--panel);
            color: var(--navy);
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color var(--transition), color var(--transition), transform var(--transition);
        }
        .seat-btn:hover:not(:disabled) {
            background: var(--accent-soft);
            color: var(--navy);
            transform: translateY(-2px);
        }
        .seat-btn.selected, .seat-btn.selected:hover {
            background: var(--accent);
            color: #ffffff;
            border-color: var(--accent);
        }
        .seat-btn.occupied {
            background: #fee4e2;
            color: var(--danger);
            border-color: #f0b4ae;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        .seat-btn.driver {
            background: var(--navy);
            color: #ffffff;
            border-color: var(--navy);
            cursor: default;
            font-size: 0.8rem;
        }
        .seat-summary {
            text-align: center;
            padding: var(--space-2);
            border-radius: var(--radius-sm);
            background: var(--accent-soft);
            color: var(--navy);
            font-weight: 600;
            margin-bottom: var(--space-2);
        }
        .button:disabled, button:disabled {
            opacity: 0.55;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Hero & Grille Taxi-Brousse */
        .hero {
            background: linear-gradient(135deg, var(--navy) 0%, var(--accent) 100%);
            color: #ffffff;
            border: 0;
            border-radius: var(--radius-lg);
            padding: var(--space-5) var(--space-4);
            margin-bottom: var(--space-3);
            box-shadow: var(--shadow-md);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .hero h1 {
            color: #ffffff;
            margin-bottom: var(--space-2);
        }
        .hero p {
            color: #e5edfb;
            max-width: 640px;
            margin-bottom: var(--space-3);
        }
        .hero .actions {
            justify-content: center;
            margin-top: 0;
        }
        .hero .button {
            background: #ffffff;
            color: var(--navy);
            font-weight: 700;
        }
        .hero .button:hover {
            background: var(--accent-soft);
            color: var(--navy);
        }
        .hero .button.secondary {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.35);
        }
        .hero .button.secondary:hover {
            background: rgba(255, 255, 255, 0.28);
            color: #ffffff;
        }
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: var(--space-3);
            margin-bottom: var(--space-3);
        }
        .feature-card {
            margin-bottom: 0;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--space-2);
        }
        .feature-tag {
            display: inline-flex;
            align-items: center;
            padding: 4px var(--space-2);
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* Barre d'outils, actions, pagination */
        .toolbar, .actions, .pagination {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: var(--space-2);
        }
        .toolbar {
            justify-content: space-between;
            margin-bottom: var(--space-3);
        }
        .actions { margin-top: var(--space-3); }
        .muted, .meta { color: var(--muted); }
        .meta { font-size: 0.9rem; }

        /* Boutons accessibles (>= 44px tactile) */
        .button, button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-1);
            min-height: 44px;
            border: 0;
            border-radius: var(--radius-sm);
            padding: var(--space-1) var(--space-3);
            background: var(--accent);
            color: #ffffff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: background-color var(--transition), transform var(--transition), box-shadow var(--transition);
        }
        .button:hover, button:hover {
            color: #ffffff;
            background: var(--accent-hover);
            text-decoration: none;
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }
        .button:active, button:active { transform: translateY(0); }
        .button.secondary {
            background: #e8eef7;
            color: var(--navy);
        }
        .button.secondary:hover {
            background: #d7e2f2;
            color: var(--navy);
        }
        .button.danger, button.danger { background: var(--danger); }
        .button.danger:hover, button.danger:hover { background: var(--danger-hover); }

        /* Formulaires */
        form.filters {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-2);
            align-items: flex-end;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: var(--space-1);
            color: var(--navy);
        }
        input, select, textarea {
            width: 100%;
            max-width: 100%;
            min-height: 44px;
            border: 1px solid #b9c5d5;
            border-radius: var(--radius-sm);
            padding: var(--space-1) var(--space-2);
            font: inherit;
            color: var(--text);
            background: #f7f9fc;
            transition: border-color var(--transition), box-shadow var(--transition);
        }
        input:hover, select:hover, textarea:hover { border-color: var(--accent); }
        input[readonly] {
            background: var(--bg);
            color: var(--muted);
            cursor: not-allowed;
        }
        input[type="checkbox"] { width: auto; min-height: auto; }
        textarea { min-height: 96px; resize: vertical; padding-top: var(--space-2); }
        .field { margin-bottom: var(--space-2); }
        .field small, .error { display: block; color: var(--danger); margin-top: 4px; }
        .filter-field { min-width: 160px; }
        .filter-field.search { flex: 1 1 256px; }
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* Listes de définition */
        dl {
            display: grid;
            grid-template-columns: minmax(140px, 220px) 1fr;
            gap: var(--space-1) var(--space-3);
            margin: 0;
        }
        dt { font-weight: 600; color: var(--muted); padding: var(--space-1) 0; }
        dd { margin: 0; padding: var(--space-1) 0; border-bottom: 1px solid var(--border); }

        /* Tableaux interactifs */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            padding: var(--space-2);
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: middle;
        }
        th {
            white-space: nowrap;
            color: var(--navy);
            background: var(--bg);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        tbody tr { transition: background-color var(--transition); }
        tbody tr:hover { background: #e9eff7; }

        /* Badges & Notices */
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 4px 12px;
            background: #e8eef7;
            color: var(--navy);
            font-size: 0.82rem;
            font-weight: 600;
        }
        .badge.success { background: #dcfae6; color: var(--success); }
        .badge.danger { background: #fee4e2; color: var(--danger); }
        .notice {
            border-radius: var(--radius-sm);
            padding: var(--space-2);
            margin-bottom: var(--space-3);
            background: var(--accent-soft);
            color: var(--navy);
            border-left: 4px solid var(--accent);
            font-weight: 500;
        }
        .notice.success { background: #dcfae6; color: #05603a; border-left-color: var(--success); }
        .notice.error { background: #fee4e2; color: #912018; border-left-color: var(--danger); }

        .pagination { justify-content: center; margin-top: var(--space-3); }
        .pagination .current { font-weight: 700; color: var(--navy); }
        .empty {
            color: var(--muted);
            padding: var(--space-4) var(--space-2);
            text-align: center;
        }

        /* Footer */
        footer {
            width: 100%;
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-light) 100%);
            border-top: 3px solid var(--accent);
            padding: var(--space-3);
            color: #e5edfb;
            font-size: 0.9rem;
            text-align: center;
        }
        footer a { color: #ffffff; }

        /* Responsive Mobile & Tablette */
        @media (max-width: 900px) {
            .grid-3 { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .nav { padding: var(--space-2); gap: var(--space-1); }
            nav { width: 100%; justify-content: flex-start; }
            main { padding: var(--space-3) var(--space-2); }
            .card { padding: var(--space-2); }
            .auth-card { padding: var(--space-3); }
            .hero { padding: var(--space-4) var(--space-2); }
            dl { grid-template-columns: 1fr; }
            dd { padding-top: 0; margin-bottom: var(--space-1); }
            .toolbar { flex-direction: column; align-items: stretch; }
            .toolbar .button { width: 100%; }
            .form-grid { grid-template-columns: 1fr; }
        }

        .breadcrumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: var(--space-1);
            margin-bottom: var(--space-2);
            font-size: 0.9rem;
            color: var(--muted);
        }
        nav.breadcrumb a {
            color: var(--accent);
            font-weight: 500;
            padding: 0;
            min-height: auto;
        }
        nav.breadcrumb a:hover {
            color: var(--accent-hover);
            background: transparent;
            text-decoration: underline;
        }
        .notice.success::before { content: "✓ "; font-weight: 800; }
        .notice.error::before { content: "⚠ "; font-weight: 800; }
        .password-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .password-wrap input { padding-right: 48px; }
        .password-toggle {
            position: absolute;
            right: 4px;
            min-height: 36px;
            min-width: 36px;
            padding: 4px 8px;
            background: transparent;
            color: var(--muted);
            border: 0;
            border-radius: var(--radius-sm);
            font-size: 1rem;
        }
        .password-toggle:hover {
            background: var(--accent-soft);
            color: var(--navy);
            transform: none;
            box-shadow: none;
        }
        .checkbox-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: var(--space-1);
            margin-bottom: var(--space-2);
        }
        .checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: var(--space-1);
            margin-bottom: 0;
            font-weight: 500;
            cursor: pointer;
        }
        .lang-dropdown {
            position: relative;
            display: inline-block;
        }
        .lang-dropdown summary {
            list-style: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 40px;
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            background: rgba(255, 255, 255, 0.10);
            color: #ffffff;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
        }
        .lang-dropdown summary::-webkit-details-marker { display: none; }
        .lang-dropdown summary:hover { background: rgba(255, 255, 255, 0.18); }
        .lang-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            min-width: 150px;
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-md);
            padding: 4px;
            display: flex;
            flex-direction: column;
            gap: 2px;
            z-index: 50;
        }
        .lang-menu a {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            padding: 8px 12px;
            min-height: 36px;
            color: var(--text);
            border-radius: 6px;
            font-weight: 500;
        }
        .lang-menu a:hover {
            background: var(--accent-soft);
            color: var(--navy);
            text-decoration: none;
        }
        .lang-menu a.active-lang {
            background: var(--accent-soft);
            color: var(--accent);
            font-weight: 700;
        }
        .flag-icon {
            width: 20px;
            height: 14px;
            border-radius: 2px;
            object-fit: cover;
            box-shadow: 0 0 0 1px rgba(16, 35, 63, 0.18);
            flex-shrink: 0;
        }

        /* Accueil moderne & vitrine flotte Taxi-Brousse */
        .hero-search {
            width: min(760px, 100%);
            background: var(--panel);
            padding: var(--space-2);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-md);
            display: grid;
            grid-template-columns: 1.5fr 1fr auto;
            gap: var(--space-1);
            margin-bottom: var(--space-3);
            text-align: left;
        }
        .hero-search input { border-color: var(--border); }
        .hero-search button {
            background: var(--accent);
            color: #ffffff;
            white-space: nowrap;
        }
        .hero-search button:hover {
            background: var(--accent-hover);
            color: #ffffff;
        }
        .quick-routes {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: var(--space-1);
            margin-bottom: var(--space-3);
        }
        .route-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff;
            font-size: 0.875rem;
            font-weight: 500;
            transition: background-color var(--transition), transform var(--transition);
        }
        .route-chip:hover {
            background: rgba(255, 255, 255, 0.26);
            color: #ffffff;
            text-decoration: none;
            transform: translateY(-1px);
        }
        .section-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-2);
            margin: var(--space-2) 0 var(--space-3);
        }
        .section-head h2 { margin-bottom: 4px; }
        .section-head p { margin-bottom: 0; }
        .fleet-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-1);
        }
        .fleet-tab {
            min-height: 40px;
            padding: 6px var(--space-2);
            border-radius: 999px;
            background: var(--panel);
            color: var(--navy);
            border: 1px solid var(--border);
            font-weight: 600;
            font-size: 0.9rem;
        }
        .fleet-tab:hover {
            background: var(--accent-soft);
            color: var(--accent);
            border-color: var(--accent);
        }
        .fleet-tab.active {
            background: var(--navy);
            color: #ffffff;
            border-color: var(--navy);
        }
        .fleet-card {
            padding: 0;
            overflow: hidden;
            margin-bottom: 0;
            display: flex;
            flex-direction: column;
        }
        .fleet-media {
            position: relative;
            aspect-ratio: 16 / 9;
            overflow: hidden;
            background: var(--navy);
        }
        .fleet-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.35s ease;
        }
        .fleet-card:hover .fleet-img { transform: scale(1.05); }
        .fleet-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 4px 12px;
            border-radius: 999px;
            background: rgba(16, 35, 63, 0.88);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .fleet-badge.accent { background: var(--accent); }
        .fleet-body {
            padding: var(--space-3);
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: var(--space-2);
        }
        .fleet-body h3 {
            margin: 0;
            font-size: 1.15rem;
            color: var(--navy);
        }
        .fleet-specs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .fleet-footer {
            margin-top: auto;
            padding-top: var(--space-2);
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-1);
        }
        .fleet-price {
            font-weight: 800;
            color: var(--navy);
            font-size: 1rem;
        }
        @media (max-width: 720px) {
            .hero-search { grid-template-columns: 1fr; }
            .hero-search button { width: 100%; }
        }

        /* Bannières photo accueillantes & arrière-plan dynamique par tarif */
        .photo-banner {
            position: relative;
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            margin-bottom: var(--space-3);
            color: #ffffff;
            background-color: var(--navy);
            background-size: cover;
            background-position: center;
            box-shadow: var(--shadow-md);
            transition: background-image 0.35s ease;
        }
        .photo-banner h1, .photo-banner h2 {
            color: #ffffff;
            margin-bottom: var(--space-1);
            text-shadow: 0 2px 10px rgba(16, 35, 63, 0.45);
        }
        .photo-banner p, .photo-banner .muted, .photo-banner .meta {
            color: #eef4ff;
            text-shadow: 0 1px 6px rgba(16, 35, 63, 0.45);
        }
        .photo-banner .breadcrumb, .photo-banner .breadcrumb span { color: #eef4ff; }
        .photo-banner .breadcrumb a { color: #ffffff; }
        .photo-banner a:not(.button) { color: #ffffff; text-decoration: underline; }
        .photo-banner .button { background: #ffffff; color: var(--navy); font-weight: 700; }
        .photo-banner .button:hover { background: var(--accent-soft); color: var(--navy); }
        .detail-shell {
            width: min(860px, 100%);
            margin: 0 auto;
        }
        .photo-banner.immersive-head,
        .photo-banner.trajets-hero {
            background: transparent;
            background-image: none;
            border: 0;
            box-shadow: none;
            border-radius: 0;
        }
        .photo-banner.immersive-head {
            min-height: 170px;
            padding: var(--space-2) 0 var(--space-4);
            margin-bottom: 0;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }
        .card.immersive-body {
            position: relative;
            z-index: 2;
            margin-top: 0;
            border-radius: var(--radius-lg);
            border-color: rgba(220, 227, 237, 0.95);
            box-shadow: 0 12px 32px rgba(16, 35, 63, 0.12);
        }
        .city-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            align-self: flex-start;
            padding: 4px 12px;
            margin-bottom: var(--space-1);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.32);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            backdrop-filter: blur(4px);
        }
        .city-bg-antsirabe {
            background-image: linear-gradient(180deg, rgba(16, 35, 63, 0.32) 0%, rgba(16, 35, 63, 0.84) 100%), url('/img/cities/antsirabe.jpg');
        }
        .city-bg-toamasina {
            background-image: linear-gradient(180deg, rgba(16, 35, 63, 0.32) 0%, rgba(16, 35, 63, 0.84) 100%), url('/img/cities/toamasina.jpg');
        }
        .city-bg-mahajanga {
            background-image: linear-gradient(180deg, rgba(16, 35, 63, 0.32) 0%, rgba(16, 35, 63, 0.84) 100%), url('/img/cities/mahajanga.jpg');
        }
        .city-bg-fianarantsoa {
            background-image: linear-gradient(180deg, rgba(16, 35, 63, 0.32) 0%, rgba(16, 35, 63, 0.84) 100%), url('/img/cities/fianarantsoa.jpg');
        }
        .city-bg-antananarivo {
            background-image: linear-gradient(180deg, rgba(16, 35, 63, 0.32) 0%, rgba(16, 35, 63, 0.84) 100%), url('/img/cities/antananarivo.jpg');
        }
        .city-bg-default {
            background-image: linear-gradient(180deg, rgba(16, 35, 63, 0.42) 0%, rgba(16, 35, 63, 0.86) 100%), url('/img/fleet/classe.jpg');
        }
        .trajets-hero {
            background-image: linear-gradient(135deg, rgba(16, 35, 63, 0.86) 0%, rgba(20, 87, 197, 0.68) 100%), url('/img/fleet/classe.jpg');
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-2);
        }
        .tariff-bg-default {
            background-image: linear-gradient(135deg, rgba(16, 35, 63, 0.88) 0%, rgba(20, 87, 197, 0.72) 100%), url('/img/fleet/standard.jpg');
        }
        .tariff-bg-standard {
            background-image: linear-gradient(135deg, rgba(16, 35, 63, 0.84) 0%, rgba(20, 87, 197, 0.62) 100%), url('/img/fleet/standard.jpg');
        }
        .tariff-bg-classe {
            background-image: linear-gradient(135deg, rgba(16, 35, 63, 0.84) 0%, rgba(20, 87, 197, 0.68) 100%), url('/img/fleet/classe.jpg');
        }
        .tariff-bg-premium {
            background-image: linear-gradient(135deg, rgba(16, 35, 63, 0.86) 0%, rgba(14, 68, 158, 0.58) 100%), url('/img/fleet/premium.jpg');
        }

        /* Sélecteur interactif de trajets en cartes */
        .trip-picker-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: var(--space-2);
            margin-top: var(--space-2);
        }
        .trip-picker-card {
            display: flex;
            flex-direction: column;
            padding: 0;
            overflow: hidden;
            border: 2px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--panel);
            color: var(--text);
            transition: border-color var(--transition), transform var(--transition), box-shadow var(--transition), background-color var(--transition);
        }
        .trip-picker-card:hover {
            border-color: var(--accent);
            background: #e9eff7;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            text-decoration: none;
        }
        .trip-card-head {
            min-height: 108px;
            padding: var(--space-2) var(--space-2) var(--space-3);
            background-color: var(--navy);
            background-size: cover;
            background-position: center;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }
        .trip-card-head .trip-picker-route {
            color: #ffffff;
            text-shadow: 0 1px 4px rgba(16, 35, 63, 0.55);
        }
        .trip-card-body {
            position: relative;
            z-index: 2;
            margin-top: -12px;
            padding: var(--space-2);
            border-radius: var(--radius-md) var(--radius-md) 0 0;
            background: var(--panel);
            display: flex;
            flex-direction: column;
            gap: var(--space-1);
            flex: 1;
        }
        .trip-picker-card:hover .trip-card-body {
            background: #e9eff7;
        }
        .trip-picker-route {
            font-weight: 800;
            font-size: 1.05rem;
            color: var(--navy);
        }
        .trip-picker-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-1);
            margin-top: auto;
            padding-top: var(--space-1);
            border-top: 1px solid var(--border);
            font-size: 0.875rem;
        }
        .tariff-cards {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: var(--space-2);
            margin-bottom: var(--space-2);
        }
        .tariff-option {
            position: relative;
            border: 2px solid var(--border);
            border-radius: var(--radius-md);
            padding: var(--space-2);
            background: var(--panel);
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: border-color var(--transition), background-color var(--transition), transform var(--transition);
        }
        .tariff-option:hover {
            border-color: var(--accent);
            transform: translateY(-1px);
        }
        .tariff-option.selected {
            border-color: var(--accent);
            background: var(--accent-soft);
            box-shadow: var(--shadow-sm);
        }
        .tariff-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .tariff-option-name {
            font-weight: 800;
            color: var(--navy);
            font-size: 1rem;
        }
        .tariff-option-price {
            font-weight: 700;
            color: var(--accent);
            font-size: 0.95rem;
        }
        @media (max-width: 640px) {
            .trip-picker-grid, .tariff-cards { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<header>
    <div class="nav">
        <a class="brand" href="<?= $e($baseUrl) ?>">
            <span class="brand-badge" aria-hidden="true">TB</span>
            <span>Taxi-Brousse</span>
        </a>
        <nav aria-label="Navigation principale">
            <a class="<?= $currentPath === '/' ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>"><?= $e($tr('nav.home', 'Accueil')) ?></a>
            <?php if ($isManagerNav): ?>
                <a class="<?= strpos($currentPath, '/clients') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>clients"><?= $e($tr('nav.users', 'Utilisateurs')) ?></a>
                <a class="<?= strpos($currentPath, '/disponibilites') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>disponibilites"><?= $e($tr('nav.slots', 'Créneaux')) ?></a>
                <a class="<?= strpos($currentPath, '/dashboard') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>dashboard"><?= $e($tr('nav.dashboard', 'Tableau de bord')) ?></a>
                <a class="<?= strpos($currentPath, '/corbeille') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>corbeille"><?= $e($tr('nav.trash', 'Corbeille')) ?></a>
            <?php endif; ?>
            <?php if ($isAdminNav): ?>
                <a class="<?= strpos($currentPath, '/admin/voitures') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('nav.admin', 'Administration')) ?></a>
                <a class="<?= strpos($currentPath, '/admin/utilisateurs') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>admin/utilisateurs"><?= $e($tr('nav.accounts', 'Comptes')) ?></a>
                <a class="<?= strpos($currentPath, '/admin/journal') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>admin/journal"><?= $e($tr('nav.journal', 'Journal')) ?></a>
            <?php endif; ?>
            <a class="<?= strpos($currentPath, '/trajets') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('nav.trips', 'Trajets')) ?></a>
            <?php if (isset($authUser) && is_array($authUser)): ?>
                <a class="<?= strpos($currentPath, '/reservations') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>reservations"><?= $e($tr('nav.bookings', 'Réservations')) ?></a>
                <a class="nav-user <?= strpos($currentPath, '/profile') === 0 ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>profile"><?= $e($authUser['full_name']) ?> · <?= $e($tr('role.' . $authUser['role'], (string) $authUser['role'])) ?></a>
                <a href="<?= $e($baseUrl) ?>logout"><?= $e($tr('nav.logout', 'Se déconnecter')) ?></a>
            <?php else: ?>
                <a class="<?= $currentPath === '/login' ? 'active' : '' ?>" href="<?= $e($baseUrl) ?>login"><?= $e($tr('nav.login', 'Se connecter')) ?></a>
                <a class="nav-cta" href="<?= $e($baseUrl) ?>register"><?= $e($tr('nav.register', 'Inscription')) ?></a>
            <?php endif; ?>
            <details class="lang-dropdown">
                <summary aria-label="Changer de langue">
                    <img class="flag-icon" src="<?= $e($baseUrl) ?>img/flags/<?= $htmlLang === 'en' ? 'en' : 'fr' ?>.svg" alt="<?= $htmlLang === 'en' ? 'EN' : 'FR' ?>">
                    <span><?= $htmlLang === 'en' ? 'EN' : 'FR' ?> ▾</span>
                </summary>
                <div class="lang-menu">
                    <a class="<?= $htmlLang === 'fr' ? 'active-lang' : '' ?>" href="<?= $e($baseUrl) ?>language/fr">
                        <img class="flag-icon" src="<?= $e($baseUrl) ?>img/flags/fr.svg" alt="FR">
                        <span>Français</span>
                    </a>
                    <a class="<?= $htmlLang === 'en' ? 'active-lang' : '' ?>" href="<?= $e($baseUrl) ?>language/en">
                        <img class="flag-icon" src="<?= $e($baseUrl) ?>img/flags/en.svg" alt="EN">
                        <span>English</span>
                    </a>
                </div>
            </details>
        </nav>
    </div>
</header>
<div class="page-backdrop-wrap" aria-hidden="true">
    <div id="page-backdrop" class="page-backdrop <?= $e($resolvedBackdropClass) ?>"></div>
    <svg class="backdrop-wave" viewBox="0 0 1440 80" preserveAspectRatio="none" focusable="false">
        <path class="backdrop-wave-back" d="M0,48 C320,10 680,78 1080,34 C1240,16 1360,24 1440,36 L1440,80 L0,80 Z"></path>
        <path class="backdrop-wave-front" d="M0,58 C360,22 760,82 1140,42 C1280,28 1380,36 1440,48 L1440,80 L0,80 Z"></path>
    </svg>
</div>
<main>
<div id="offline-banner" class="notice error" role="alert" hidden>
    <span id="offline-message"><?= $e($tr('common.offline_banner', 'Connexion réseau perdue : vous êtes hors ligne. Vos saisies sont conservées.')) ?></span>
    <button type="button" id="retry-network-btn" class="button secondary"><?= $e($tr('common.retry', 'Réessayer')) ?></button>
</div>
