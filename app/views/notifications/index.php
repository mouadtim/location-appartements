<?php

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Notifications</h1>
        <p class="text-muted mb-0">Les alertes de votre compte et de vos échanges.</p>
    </div>
    <?php if (!empty($notifications)): ?>
        <form method="post" action="<?= BASE_URL ?>/index.php?page=notifications">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="mark_all">
            <button type="submit" class="btn btn-outline-primary btn-sm">
                Tout marquer comme lu
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if ($notificationLoadError !== null): ?>
    <div class="alert alert-danger" role="alert">
        <?= e($notificationLoadError) ?>
    </div>
<?php elseif (empty($notifications)): ?>
    <div class="alert alert-info">Vous n’avez aucune notification.</div>
<?php else: ?>
    <div class="list-group shadow-sm">
        <?php foreach ($notifications as $notification): ?>
            <div class="list-group-item <?= (int) $notification['is_read'] === 0 ? 'list-group-item-primary' : '' ?>">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div class="flex-grow-1">
                        <p class="mb-1"><?= e($notification['content']) ?></p>
                        <small class="text-muted">
                            <?= e(date('d/m/Y à H:i', strtotime($notification['created_at']))) ?>
                            ·
                            <?= $notification['email_sent_at']
                                ? 'Email envoyé'
                                : 'Notification dans l’application' ?>
                            ·
                            <?= (int) $notification['is_read'] === 1 ? 'Lue' : 'Non lue' ?>
                        </small>
                    </div>
                    <?php if ((int) $notification['is_read'] === 0): ?>
                        <form method="post" action="<?= BASE_URL ?>/index.php?page=notifications">
                            <?= csrfField() ?>
                            <input type="hidden" name="notification_id"
                                   value="<?= (int) $notification['id'] ?>">
                            <input type="hidden" name="action"
                                   value="<?= $notification['link'] ? 'open' : 'mark_one' ?>">
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <?= $notification['link'] ? 'Ouvrir et marquer comme lue' : 'Marquer comme lue' ?>
                            </button>
                        </form>
                    <?php elseif (!empty($notification['link'])): ?>
                        <?php $link = ltrim((string) $notification['link'], '/'); ?>
                        <?php if (str_starts_with($link, 'index.php?page=')): ?>
                            <a class="btn btn-sm btn-outline-secondary"
                               href="<?= BASE_URL ?>/<?= e($link) ?>">Ouvrir</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
