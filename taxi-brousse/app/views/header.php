<?php
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$pageTitle = $pageTitle ?? $title ?? 'Taxi-Brousse';
$baseUrl = $base_url ?? '/';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($pageTitle) ?></title>
    <style nonce="<?= $e($csp_nonce ?? '') ?>">
        :root {
            color-scheme: light;
            --bg: #f3f6fa;
            --panel: #fff;
            --text: #172033;
            --muted: #64748b;
            --accent: #1457c5;
            --border: #dce3ed;
            --danger: #b42318;
            --success: #067647;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.5 system-ui, sans-serif; }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        header { background: #10233f; color: #fff; }
        .nav { max-width: 1160px; margin: auto; padding: 1rem 1.25rem; display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem; }
        .brand { color: #fff; font-weight: 750; margin-right: auto; }
        nav { display: flex; gap: 1rem; }
        nav a { color: #e5edfb; }
        main { width: min(1160px, 100%); margin: 2rem auto; padding: 0 1.25rem; }
        h1 { margin: 0 0 1rem; font-size: clamp(1.6rem, 3vw, 2.2rem); }
        h2 { margin-top: 0; }
        .card { background: var(--panel); border: 1px solid var(--border); border-radius: .8rem; padding: 1.35rem; margin-bottom: 1rem; box-shadow: 0 2px 8px #10233f0a; }
        .toolbar, .actions, .pagination { display: flex; flex-wrap: wrap; align-items: center; gap: .65rem; }
        .toolbar { justify-content: space-between; margin-bottom: 1rem; }
        .actions { margin-top: 1rem; }
        .muted, .meta { color: var(--muted); }
        .meta { font-size: .9rem; }
        .button, button { display: inline-block; border: 0; border-radius: .45rem; padding: .62rem .9rem; background: var(--accent); color: #fff; font: inherit; cursor: pointer; }
        .button:hover, button:hover { color: #fff; background: #0e449e; text-decoration: none; }
        .button.secondary { background: #e8eef7; color: var(--text); }
        .button.danger, button.danger { background: var(--danger); }
        .button.danger:hover, button.danger:hover { background: #8f1c13; }
        form.filters { display: flex; flex-wrap: wrap; gap: .6rem; align-items: end; }
        label { display: block; font-weight: 600; margin-bottom: .25rem; }
        input, select, textarea { width: 100%; max-width: 100%; border: 1px solid #b9c5d5; border-radius: .4rem; padding: .62rem .7rem; font: inherit; color: var(--text); background: #fff; }
        input[type="checkbox"] { width: auto; }
        textarea { min-height: 6rem; resize: vertical; }
        .field { margin-bottom: 1rem; }
        .field small, .error { display: block; color: var(--danger); margin-top: .2rem; }
        .filter-field { min-width: 10rem; }
        .filter-field.search { flex: 1 1 16rem; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: .75rem; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
        th { white-space: nowrap; color: var(--muted); font-size: .9rem; }
        .badge { display: inline-block; border-radius: 999px; padding: .15rem .55rem; background: #e8eef7; font-size: .85rem; }
        .badge.success { background: #dcfae6; color: var(--success); }
        .badge.danger { background: #fee4e2; color: var(--danger); }
        .notice { border-radius: .5rem; padding: .8rem 1rem; margin-bottom: 1rem; background: #eff6ff; }
        .notice.success { background: #dcfae6; color: #05603a; }
        .notice.error { background: #fee4e2; color: #912018; }
        .pagination { justify-content: center; margin-top: 1rem; }
        .pagination .current { font-weight: 700; }
        .empty { color: var(--muted); padding: 1rem 0; }
        footer { max-width: 1160px; margin: 2rem auto; padding: 0 1.25rem; color: var(--muted); font-size: .9rem; }
        @media (max-width: 640px) {
            .nav { gap: .75rem; }
            nav { width: 100%; }
            main { margin-top: 1rem; }
            .card { padding: 1rem; }
        }
    </style>
</head>
<body>
<header>
    <div class="nav">
        <a class="brand" href="<?= $e($baseUrl) ?>">Taxi-Brousse</a>
        <nav aria-label="Navigation principale">
            <a href="<?= $e($baseUrl) ?>">Accueil</a>
            <?php if (isset($authUser) && is_array($authUser) && isset($authUser['role']) && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
                <a href="<?= $e($baseUrl) ?>clients">Clients</a>
            <?php endif; ?>
            <a href="<?= $e($baseUrl) ?>trajets">Trajets</a>
            <?php if (isset($authUser) && is_array($authUser)): ?>
                <a href="<?= $e($baseUrl) ?>reservations">Réservations</a>
                <span class="muted"><?= $e($authUser['full_name']) ?> (<?= $e($authUser['role']) ?>)</span>
                <a href="<?= $e($baseUrl) ?>logout">Se déconnecter</a>
            <?php else: ?>
                <a href="<?= $e($baseUrl) ?>login">Se connecter</a>
                <a href="<?= $e($baseUrl) ?>register">Inscription</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
