
<?php
$stats = $stats ?? [];
$apartments = $apartments ?? [];
$users = $users ?? [];
$reservations = $reservations ?? [];

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">
        <i class="bi bi-shield-lock"></i> Espace Administration
    </h2>
    <span class="badge bg-dark">Supervision Plateforme</span>
</div>

<!-- Statistiques globales -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Utilisateurs inscrits</div>
            <div class="fs-3 fw-bold"><?= (int)$stats['total_users'] ?></div>
            <div class="small text-secondary">
                <?= (int)$stats['total_owners'] ?> propriétaires ·
                <?= (int)$stats['total_clients'] ?> clients
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-center p-3 border-start border-warning border-4">
            <div class="text-muted small">Annonces en attente</div>
            <div class="fs-3 fw-bold text-warning">
                <?= (int)$stats['pending_apartments'] ?>
            </div>
            <div class="small text-secondary">À valider</div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-center p-3 border-start border-success border-4">
            <div class="text-muted small">Annonces publiées</div>
            <div class="fs-3 fw-bold text-success">
                <?= (int)$stats['approved_apartments'] ?>
            </div>
            <div class="small text-secondary">Visibles par les clients</div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-center p-3 border-start border-primary border-4">
            <div class="text-muted small">Total Réservations</div>
            <div class="fs-3 fw-bold text-primary">
                <?= (int)$stats['total_reservations'] ?>
            </div>
            <div class="small text-secondary">Toutes périodes confondues</div>
        </div>
    </div>
</div>

<!-- Onglets de gestion -->
<ul class="nav nav-tabs mb-3" id="adminTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active fw-semibold"
                data-bs-toggle="tab"
                data-bs-target="#apartments-pane"
                type="button">
            Annonces (<?= count($apartments) ?>)

            <?php if ($stats['pending_apartments'] > 0): ?>
                <span class="badge bg-warning text-dark ms-1">
                    <?= (int)$stats['pending_apartments'] ?>
                </span>
            <?php endif; ?>
        </button>
    </li>

    <li class="nav-item">
        <button class="nav-link fw-semibold"
                data-bs-toggle="tab"
                data-bs-target="#users-pane"
                type="button">
            Utilisateurs (<?= count($users) ?>)
        </button>
    </li>

    <li class="nav-item">
        <button class="nav-link fw-semibold"
                data-bs-toggle="tab"
                data-bs-target="#reservations-pane"
                type="button">
            Réservations (<?= count($reservations) ?>)
        </button>
    </li>
</ul>

<div class="tab-content">

    <!-- TAB 1 : MODÉRATION DES ANNONCES -->
    <div class="tab-pane fade show active" id="apartments-pane">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Appartement</th>
                            <th>Propriétaire</th>
                            <th>Ville / Prix</th>
                            <th>Statut</th>
                            <th class="text-end">Validation</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($apartments)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Aucune annonce enregistrée pour le moment.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($apartments as $apt): ?>
                                <tr>
                                    <td><?= (int)$apt['id'] ?></td>

                                    <td>
                                        <div class="fw-bold"><?= e($apt['title']) ?></div>
                                        <small class="text-muted">
                                            <?= (int)$apt['rooms'] ?> ch. ·
                                            Max <?= (int)$apt['max_capacity'] ?> pers.
                                        </small>
                                    </td>

                                    <td>
                                        <div><?= e($apt['owner_name']) ?></div>
                                        <small class="text-muted">
                                            <?= e($apt['owner_email']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <div><?= e($apt['city']) ?></div>
                                        <small class="fw-semibold">
                                            <?= number_format((float)$apt['price_per_night'], 2) ?>
                                            DH / nuit
                                        </small>
                                    </td>

                                    <td>
                                        <?php if ($apt['status'] === 'pending'): ?>
                                            <span class="badge bg-warning text-dark">
                                                En attente
                                            </span>
                                        <?php elseif ($apt['status'] === 'approved'): ?>
                                            <span class="badge bg-success">
                                                Approuvée
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">
                                                Refusée
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-end">
                                        <form method="POST"
                                              action="<?= BASE_URL ?>/index.php?page=admin-moderate-apartment"
                                              class="d-inline">

                                            <?= csrfField() ?>

                                            <input type="hidden"
                                                   name="apartment_id"
                                                   value="<?= (int)$apt['id'] ?>">

                                            <?php if ($apt['status'] !== 'approved'): ?>
                                                <button type="submit"
                                                        name="status"
                                                        value="approved"
                                                        class="btn btn-sm btn-success">
                                                    <i class="bi bi-check-lg"></i>
                                                    Approuver
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($apt['status'] !== 'rejected'): ?>
                                                <button type="submit"
                                                        name="status"
                                                        value="rejected"
                                                        class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-x-lg"></i>
                                                    Refuser
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2 : GESTION DES UTILISATEURS -->
    <div class="tab-pane fade" id="users-pane">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Nom complet</th>
                            <th>Email / Téléphone</th>
                            <th>Rôle</th>
                            <th>État</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= (int)$u['id'] ?></td>

                                <td class="fw-semibold">
                                    <?= e($u['full_name']) ?>
                                </td>

                                <td>
                                    <div><?= e($u['email']) ?></div>
                                    <small class="text-muted">
                                        <?= e($u['phone'] ?? '—') ?>
                                    </small>
                                </td>

                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-dark">Admin</span>
                                    <?php elseif ($u['role'] === 'owner'): ?>
                                        <span class="badge bg-info text-dark">
                                            Propriétaire
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Client</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= (int)$u['is_active'] === 1
                                        ? '<span class="badge bg-success">Actif</span>'
                                        : '<span class="badge bg-danger">Désactivé</span>' ?>
                                </td>

                                <td class="text-end">
                                    <?php if ($u['role'] !== 'admin'): ?>
                                        <form method="POST"
                                              action="<?= BASE_URL ?>/index.php?page=admin-manage-user"
                                              class="d-inline">

                                            <?= csrfField() ?>

                                            <input type="hidden"
                                                   name="user_id"
                                                   value="<?= (int)$u['id'] ?>">

                                            <button type="submit"
                                                    name="action"
                                                    value="toggle_active"
                                                    class="btn btn-sm btn-outline-warning">
                                                <?= (int)$u['is_active'] === 1
                                                    ? 'Désactiver'
                                                    : 'Activer' ?>
                                            </button>

                                            <button type="submit"
                                                    name="action"
                                                    value="delete"
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Supprimer définitivement cet utilisateur et ses données ?');">
                                                Supprimer
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Protégé</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3 : SUPERVISION DES RÉSERVATIONS -->
    <div class="tab-pane fade" id="reservations-pane">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Appartement</th>
                            <th>Client</th>
                            <th>Propriétaire</th>
                            <th>Dates</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($reservations)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Aucune réservation enregistrée pour le moment.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reservations as $res): ?>
                                <tr>
                                    <td><?= (int)$res['id'] ?></td>

                                    <td>
                                        <?= e($res['apartment_title']) ?>
                                        (<?= e($res['city']) ?>)
                                    </td>

                                    <td><?= e($res['client_name']) ?></td>
                                    <td><?= e($res['owner_name']) ?></td>

                                    <td>
                                        <?= e($res['start_date']) ?>
                                        &rarr;
                                        <?= e($res['end_date']) ?>
                                    </td>

                                    <td class="fw-semibold">
                                        <?= number_format((float)$res['total_price'], 2) ?>
                                        DH
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= e($res['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
