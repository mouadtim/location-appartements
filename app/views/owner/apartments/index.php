
<?php
$paginationUrl = static function (int $targetPage) use (
    $search,
    $statusFilter,
    $activationFilter
): string {
    $query = [
        'page' => 'owner-apartments',
        'p' => $targetPage
    ];

    if ($search !== '') {
        $query['search'] = $search;
    }
    if ($statusFilter !== 'all') {
        $query['status'] = $statusFilter;
    }
    if ($activationFilter !== 'all') {
        $query['activation'] = $activationFilter;
    }

    return BASE_URL . '/index.php?' . http_build_query($query);
};

require_once __DIR__ . '/../../layouts/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Mes appartements</h1>
        <p class="text-muted mb-0">
            Gérez vos annonces et suivez leur publication.
        </p>
    </div>

    <a href="<?= BASE_URL ?>/index.php?page=owner-apartment-create" class="btn btn-primary mt-3 mt-md-0">
        <i class="bi bi-plus-circle me-1"></i>
        Ajouter un appartement
    </a>
</div>

<div class="alert alert-info" role="status">
    Le statut indique la décision de l’administration. Une annonce n’est visible publiquement
    que si elle est approuvée et activée.
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/index.php"
              class="row g-3 align-items-end">
            <input type="hidden" name="page" value="owner-apartments">
            <div class="col-md-4">
                <label for="search" class="form-label">Titre ou ville</label>
                <input type="search"
                       class="form-control"
                       id="search"
                       name="search"
                       maxlength="100"
                       value="<?= e($search) ?>"
                       placeholder="Ex. Casablanca">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Statut administratif</label>
                <select class="form-select" id="status" name="status">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>
                        Tous les statuts
                    </option>
                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>
                        En attente
                    </option>
                    <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>
                        Approuvées
                    </option>
                    <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>
                        Refusées
                    </option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="activation" class="form-label">Activation</label>
                <select class="form-select" id="activation" name="activation">
                    <option value="all" <?= $activationFilter === 'all' ? 'selected' : '' ?>>
                        Tous les états
                    </option>
                    <option value="active" <?= $activationFilter === 'active' ? 'selected' : '' ?>>
                        Activées
                    </option>
                    <option value="inactive" <?= $activationFilter === 'inactive' ? 'selected' : '' ?>>
                        Désactivées
                    </option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="<?= BASE_URL ?>/index.php?page=owner-apartments"
                   class="btn btn-outline-secondary">Effacer</a>
            </div>
        </form>
        <p class="small text-muted mb-0 mt-3">
            <?= (int) $totalApartments ?>
            <?= $totalApartments === 1 ? 'résultat' : 'résultats' ?>
        </p>
    </div>
</div>

<?php if (empty($apartments)): ?>

    <div class="card border-0 shadow-sm text-center py-5">
        <div class="card-body">
            <i class="bi bi-building display-4 text-secondary"></i>

            <h2 class="h5 mt-3">
                <?= $hasFilters
                    ? 'Aucun appartement ne correspond à ces filtres'
                    : 'Aucun appartement pour le moment' ?>
            </h2>

            <p class="text-muted">
                <?= $hasFilters
                    ? 'Modifiez vos critères ou effacez les filtres.'
                    : 'Commencez par ajouter votre premier appartement.' ?>
            </p>

            <?php if ($hasFilters): ?>
                <a href="<?= BASE_URL ?>/index.php?page=owner-apartments"
                   class="btn btn-outline-secondary">
                    Effacer les filtres
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/index.php?page=owner-apartment-create"
                   class="btn btn-primary">
                    Ajouter mon premier appartement
                </a>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>

    <div class="row g-4">

        <?php foreach ($apartments as $apartment): ?>
            <?php
                $statusLabels = [
                    'pending' => ['En attente', 'warning'],
                    'approved' => ['Approuvé', 'success'],
                    'rejected' => ['Refusé', 'danger']
                ];

                $status = $statusLabels[$apartment['status']]
                    ?? ['Inconnu', 'secondary'];

                $isActive = (int) $apartment['is_active'] === 1;
                $rooms = (int) $apartment['rooms'];
                $capacity = (int) $apartment['max_capacity'];
            ?>

            <div class="col-md-6 col-xl-4">
                <div class="card h-100 border-0 shadow-sm">
                    <?php if (!empty($apartment['cover_photo'])): ?>
                        <img
                            src="<?= BASE_URL ?>/<?= e($apartment['cover_photo']) ?>"
                            class="card-img-top"
                            alt="Photo de <?= e($apartment['title']) ?>"
                            style="height: 210px; object-fit: cover;"
                        >
                    <?php else: ?>
                        <div class="bg-body-secondary d-flex align-items-center justify-content-center" style="height: 210px;">
                            <i class="bi bi-image display-4 text-secondary"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h2 class="h5 fw-bold">
                                <?= e($apartment['title']) ?>
                            </h2>
                            <span class="badge bg-<?= e($status[1]) ?>">
                                <?= e($status[0]) ?>
                            </span>
                        </div>
                        <p class="text-muted mb-2">
                            <i class="bi bi-geo-alt"></i>
                            <?= e($apartment['city']) ?>
                        </p>
                        <p class="fw-bold text-primary fs-5 mb-3">
                            <?= e((string) $apartment['price_per_night']) ?>
                            / nuit
                        </p>
                        <div class="d-flex flex-wrap gap-3 text-muted small mb-3">
                            <span>
                                <i class="bi bi-door-open"></i>
                                <?= $rooms ?>
                                <?= $rooms === 1 ? 'chambre' : 'chambres' ?>
                            </span>
                            <span>
                                <i class="bi bi-people"></i>
                                <?= $capacity ?>
                                <?= $capacity === 1 ? 'personne' : 'personnes' ?>
                            </span>
                        </div>
                        <div>
                            <?php if ($isActive): ?>
                                <span class="badge bg-success-subtle text-success">
                                    Activée — visible si approuvée
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary">
                                    Désactivée — masquée
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-0 pt-0 pb-3">
                        <a href="<?= BASE_URL ?>/index.php?page=owner-apartment-edit&id=<?= (int) $apartment['id'] ?>"
                        class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-pencil"></i>
                            Modifier
                        </a>
                        <?php if ($isActive): ?>
                            <form method="POST"
                                action="<?= BASE_URL ?>/index.php?page=owner-apartment-deactivate"
                                class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden"
                                    name="id"
                                    value="<?= (int) $apartment['id'] ?>">
                                <button type="submit"
                                        class="btn btn-outline-danger btn-sm"
                                        onclick="return confirm('Désactiver cet appartement ?')">
                                    <i class="bi bi-pause-circle"></i>
                                    Désactiver
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="POST"
                                action="<?= BASE_URL ?>/index.php?page=owner-apartment-reactivate"
                                class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden"
                                    name="id"
                                    value="<?= (int) $apartment['id'] ?>">
                                <button type="submit"
                                        class="btn btn-outline-success btn-sm">
                                    <i class="bi bi-play-circle"></i>
                                    Réactiver
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <?php
            $firstPage = max(1, $pageNumber - 2);
            $lastPage = min($totalPages, $pageNumber + 2);
        ?>
        <nav class="mt-4" aria-label="Pagination des appartements">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $pageNumber <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link"
                       href="<?= e($paginationUrl(max(1, $pageNumber - 1))) ?>"
                       aria-label="Page précédente">
                        Précédent
                    </a>
                </li>
                <?php for ($page = $firstPage; $page <= $lastPage; $page++): ?>
                    <li class="page-item <?= $page === $pageNumber ? 'active' : '' ?>">
                        <a class="page-link"
                           href="<?= e($paginationUrl($page)) ?>"
                           <?= $page === $pageNumber ? 'aria-current="page"' : '' ?>>
                            <?= $page ?>
                        </a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $pageNumber >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link"
                       href="<?= e($paginationUrl(min($totalPages, $pageNumber + 1))) ?>"
                       aria-label="Page suivante">
                        Suivant
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
