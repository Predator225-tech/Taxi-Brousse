<?php
$pageTitle = ($post->title ?? 'Post') . ' — FlightPHP Skeleton';
include __DIR__ . '/../header.php';
?>

<div class="card">
    <p class="muted"><a href="<?= $e($base_url ?? '/') ?>posts">← All posts</a></p>
    <h1><?= $e($post->title) ?></h1>
    <p><?= $e($post->content) ?></p>
    <?php if (!empty($post->created_at)): ?>
        <p class="muted">Created <?= $e($post->created_at) ?></p>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../footer.php'; ?>