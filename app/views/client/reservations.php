<?php

require_once __DIR__ . '/../layouts/header.php';

$statusLabels = [
    'pending' => ['En attente', 'warning'],
    'confirmed' => ['Confirmée', 'success'],
    'rejected' => ['Refusée', 'danger'],
    'cancelled' => ['Annulée', 'secondary']
];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Mes réservations</h1>
        <p class="text-muted mb-0">Suivez vos demandes et leurs confirmations.</p>
    </div>
</div>

<?php if (empty($reservations)): ?>
    <div class="alert alert-info">
        Vous n’avez pas encore de réservation.
        <a href="<?= BASE_URL ?>/index.php?page=search" class="alert-link">
            Rechercher un appartement
        </a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($reservations as $reservation): ?>
            <?php
            $status = $statusLabels[$reservation['status']] ?? ['Inconnu', 'dark'];
            $canCancel = $reservation['status'] === 'pending'
                || ($reservation['status'] === 'confirmed'
                    && $reservation['start_date'] > date('Y-m-d')
                    && ($reservation['payment_status'] ?? null) !== 'succeeded');
            ?>
            <div class="col-12">
                <article class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-3">
                            <div>
                                <h2 class="h5 fw-bold mb-1">
                                    <?= e($reservation['apartment_title']) ?>
                                </h2>
                                <p class="text-muted mb-2">
                                    <?= e($reservation['city']) ?> ·
                                    Propriétaire : <?= e($reservation['owner_name']) ?>
                                </p>
                                <p class="mb-1">
                                    <?= e(date('d/m/Y', strtotime($reservation['start_date']))) ?>
                                    au
                                    <?= e(date('d/m/Y', strtotime($reservation['end_date']))) ?>
                                    · <?= (int) $reservation['guests_count'] ?>
                                    voyageur(s)
                                </p>
                                <p class="fw-semibold mb-0">
                                    <?= number_format((float) $reservation['total_price'], 2, ',', ' ') ?> DH
                                </p>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-<?= e($status[1]) ?>">
                                    <?= e($status[0]) ?>
                                </span>
                                <?php if ($reservation['status'] === 'confirmed'
                                    && ($reservation['payment_status'] ?? null) === 'succeeded'): ?>
                                    <span class="badge bg-primary">Payée</span>
                                <?php endif; ?>
                                <p class="small text-muted mt-2 mb-0">
                                    Demande du <?= e(date('d/m/Y', strtotime($reservation['created_at']))) ?>
                                </p>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <?php if ($reservation['status'] === 'confirmed'
                                && ($reservation['payment_status'] ?? null) !== 'succeeded'
                                && ($reservation['payment_status'] ?? null) !== 'refunded'): ?>
                                <a class="btn btn-sm btn-success"
                                   href="<?= BASE_URL ?>/index.php?page=payment&amp;id=<?= (int) $reservation['id'] ?>">
                                    Payer maintenant
                                </a>
                            <?php endif; ?>

                            <?php if ($reservation['status'] === 'pending'): ?>
                                <a class="btn btn-sm btn-outline-primary"
                                   href="<?= BASE_URL ?>/index.php?page=reservation-edit&amp;id=<?= (int) $reservation['id'] ?>">
                                    Modifier la demande
                                </a>
                            <?php endif; ?>

                            <?php if ($canCancel): ?>
                                <form method="post" action="<?= BASE_URL ?>/index.php?page=reservation-cancel">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="reservation_id"
                                           value="<?= (int) $reservation['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        Annuler
                                    </button>
                                </form>
                            <?php endif; ?>

                            <a class="btn btn-sm btn-outline-secondary"
                               href="<?= BASE_URL ?>/index.php?page=messages&amp;apartment_id=<?= (int) $reservation['apartment_id'] ?>">
                                Contacter le propriétaire
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
