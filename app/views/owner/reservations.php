<?php

require_once __DIR__ . '/../layouts/header.php';

$statusLabels = [
    'pending' => ['En attente', 'warning'],
    'confirmed' => ['Confirmée', 'success'],
    'rejected' => ['Refusée', 'danger'],
    'cancelled' => ['Annulée', 'secondary']
];
?>

<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Demandes de réservation</h1>
    <p class="text-muted mb-0">Confirmez ou refusez les demandes en attente.</p>
</div>

<?php if (empty($reservations)): ?>
    <div class="alert alert-info">Vous n’avez reçu aucune demande de réservation.</div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Appartement</th>
                        <th>Client</th>
                        <th>Dates / voyageurs</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $reservation): ?>
                        <?php $status = $statusLabels[$reservation['status']] ?? ['Inconnu', 'dark']; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($reservation['apartment_title']) ?></div>
                                <small class="text-muted"><?= e($reservation['city']) ?></small>
                            </td>
                            <td>
                                <?= e($reservation['client_name']) ?><br>
                                <small class="text-muted"><?= e($reservation['client_email']) ?></small>
                            </td>
                            <td>
                                <?= e(date('d/m/Y', strtotime($reservation['start_date']))) ?>
                                → <?= e(date('d/m/Y', strtotime($reservation['end_date']))) ?><br>
                                <small class="text-muted"><?= (int) $reservation['guests_count'] ?> voyageur(s)</small>
                            </td>
                            <td><?= number_format((float) $reservation['total_price'], 2, ',', ' ') ?> DH</td>
                            <td><span class="badge bg-<?= e($status[1]) ?>"><?= e($status[0]) ?></span></td>
                            <td class="text-end">
                                <?php if ($reservation['status'] === 'pending'): ?>
                                    <form method="post" action="<?= BASE_URL ?>/index.php?page=reservation-respond"
                                          class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="reservation_id"
                                               value="<?= (int) $reservation['id'] ?>">
                                        <button class="btn btn-sm btn-success" name="decision"
                                                value="confirm" type="submit">Confirmer</button>
                                        <button class="btn btn-sm btn-outline-danger" name="decision"
                                                value="reject" type="submit">Refuser</button>
                                    </form>
                                <?php elseif (!empty($reservation['conversation_id'])): ?>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="<?= BASE_URL ?>/index.php?page=messages&amp;conversation_id=<?= (int) $reservation['conversation_id'] ?>">
                                        Message
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
