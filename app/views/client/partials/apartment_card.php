<?php
/** @var array $apartment Appartement à afficher */
/** @var string $coverPhoto Photo de couverture ou URL par défaut */

$apartment = $apartment;
$coverPhoto = $coverPhoto ?: 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="560" height="350"><rect width="100%" height="100%" fill="#e9ecef"/><text x="50%" y="50%" fill="#6c757d" font-size="24" text-anchor="middle" dominant-baseline="middle">Pas de photo</text></svg>');
?>

<div class="col-md-6 col-lg-4">
    <div class="card h-100 shadow-sm border-0 property-card">
        <!-- Photo de couverture -->
        <img src="<?= htmlspecialchars($coverPhoto) ?>"
             alt="<?= htmlspecialchars($apartment['title']) ?>"
             class="property-img card-img-top object-fit-cover"
             style="height: 180px;">

        <div class="card-body d-flex flex-column">
            <!-- Titre et ville -->
            <h6 class="card-title fw-bold text-dark"><?= htmlspecialchars($apartment['title']) ?></h6>
            <p class="card-text text-muted small mb-2"><?= htmlspecialchars($apartment['city']) ?></p>

            <!-- Description courte (si présente) -->
            <?php if (!empty($apartment['description'])): ?>
                <p class="card-text text-muted small" style="font-size: 0.875rem; margin-bottom: 1rem;">
                    <?= htmlspecialchars(mb_substr($apartment['description'], 0, 120)) ?>...
                </p>
            <?php endif; ?>

            <!-- Infos (chambres, capacité, prix) -->
            <div class="property-info mb-3">
                <span class="badge bg-primary text-dark" style="font-size: 0.75rem;">
                    <?= $apartment['rooms'] ?> chambre<?= $apartment['rooms'] != 1 ? 's' : '' ?>
                </span>
                <span class="badge bg-secondary" style="font-size: 0.75rem;">
                    <?= $apartment['max_capacity'] ?> pers. max
                </span>
                <span class="fw-bold text-dark me-3">
                    <span class="visually-hidden">Prix : </span><?= number_format($apartment['price_per_night'], 2) ?>€<span class="text-muted small">/nuit</span>
                </span>
            </div>

            <!-- Statut -->
            <?php if (!empty($apartment['status'])): ?>
                <span class="badge bg-success text-dark" style="font-size: 0.75rem;">
                    Disponible
                </span>
            <?php endif; ?>

            <!-- Bouton Voir détails -->
            <a href="<?= BASE_URL ? BASE_URL : '' ?>/index.php?page=apartment-detail&id=<?= $apartment['id'] ?>"
               class="btn btn-outline-primary w-100 stretched-link mt-2">
                Voir les détails
            </a>
        </div>
    </div>
</div>
