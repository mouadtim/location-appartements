<?php
$stats = $stats ?? [];

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Tableau de bord</h1>
        <p class="text-muted mb-0">
            Bienvenue, <?= e($_SESSION['user_name'] ?? 'propriétaire') ?>.
            Suivez vos annonces et leur statut.
        </p>
    </div>
    <div class="d-flex gap-2 mt-3 mt-md-0">
        <a href="<?= BASE_URL ?>/index.php?page=owner-apartments"
           class="btn btn-outline-primary">
            Mes appartements
        </a>
        <a href="<?= BASE_URL ?>/index.php?page=owner-apartment-create"
           class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>
            Ajouter
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <p class="text-muted mb-1">Total des annonces</p>
                <p class="display-6 fw-bold mb-0"><?= (int) $stats['total'] ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm border-start border-warning border-4">
            <div class="card-body">
                <p class="text-muted mb-1">En attente</p>
                <p class="display-6 fw-bold text-warning mb-0"><?= (int) $stats['pending'] ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm border-start border-success border-4">
            <div class="card-body">
                <p class="text-muted mb-1">Publiées</p>
                <p class="display-6 fw-bold text-success mb-0"><?= (int) $stats['published'] ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm border-start border-danger border-4">
            <div class="card-body">
                <p class="text-muted mb-1">Refusées</p>
                <p class="display-6 fw-bold text-danger mb-0"><?= (int) $stats['rejected'] ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm border-start border-secondary border-4">
            <div class="card-body">
                <p class="text-muted mb-1">Désactivées</p>
                <p class="display-6 fw-bold text-secondary mb-0"><?= (int) $stats['inactive'] ?></p>
            </div>
        </div>
    </div>
</div>

<section id="owner-balance" class="card border-0 shadow-sm mt-4" aria-labelledby="owner-balance-title">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 id="owner-balance-title" class="h5 fw-bold mb-1">Solde des réservations payées</h2>
            <p class="text-muted mb-0">
                <?= (int) $paidRevenue['paid_reservations'] ?>
                réservation<?= (int) $paidRevenue['paid_reservations'] === 1 ? '' : 's' ?> payée<?= (int) $paidRevenue['paid_reservations'] === 1 ? '' : 's' ?>
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <p class="h2 fw-bold text-success mb-0">
                <?= number_format((float) $paidRevenue['amount_mad'], 2, ',', ' ') ?> DH
            </p>
            <button type="button" class="btn btn-primary"
                    data-bs-toggle="modal" data-bs-target="#withdrawal-placeholder-modal">
                <i class="bi bi-wallet2 me-1"></i>
                Effectuer un retrait
            </button>
        </div>
    </div>
</section>

<div class="modal fade" id="withdrawal-placeholder-modal" tabindex="-1"
     aria-labelledby="withdrawal-placeholder-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="withdrawal-placeholder-title">Demande de retrait</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                La demande a été envoyée. Vous recevrez l’argent dans 3 jours ouvrables.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-info mt-4 mb-0" role="status">
    Une annonce n’est visible publiquement que si elle est approuvée par l’administration
    et activée par son propriétaire.
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
