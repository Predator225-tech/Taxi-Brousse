<?php
$pageTitle = 'Welcome — FlightPHP Skeleton';
include __DIR__ . '/header.php';
?>

<div class="card">
    <h1>Welcome to FlightPHP</h1>
    <?php if (!empty($message)): ?>
        <p><?= $e($message) ?></p>
    <?php endif; ?>
    <p class="muted">
        Environment: <code><?= $e($app_env) ?></code>
        · Debug: <code><?= $debug ? 'on' : 'off' ?></code>
    </p>
</div>

<?php include __DIR__ . '/footer.php'; ?>