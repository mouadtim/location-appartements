<?php
/**
 * Carte d'un appartement (partial).
 * Variables : $apartment (tableau), $coverPhoto (URL ou null)
 */
$coverPhoto = ($coverPhoto ?? null) ?: 'data:image/svg+xml;utf8,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="560" height="350">'
    . '<rect width="100%" height="100%" fill="#e9ecef"/>'
    . '<text x="50%" y="50%" fill="#6c757d" font-size="24" font-family="Arial, sans-serif" '
    . 'text-anchor="middle" dominant-baseline="middle">Pas de photo</text></svg>'
);
$rooms       = (int) $apartment['rooms'];
$capacity    = (int) $apartment['max_capacity'];
$description = (string) ($apartment['description'] ?? '');
$excerpt     = mb_strlen($description) > 120 ? mb_substr($description, 0, 120) . '…' : $description;
?>

<div class="col-md-6 col-lg-4">
    <div class="card h-100 shadow-sm border-0 property-card">
        <img src="<?= e($coverPhoto) ?>"
             alt="<?= e($apartment['title']) ?>"
             class="property-img card-img-top object-fit-cover"
             style="height: 180px;">

        <div class="card-body d-flex flex-column">
            <h6 class="card-title fw-bold text-dark"><?= e($apartment['title']) ?></h6>
            <p class="card-text text-muted small mb-2"><?= e($apartment['city']) ?></p>

            <?php if ($excerpt !== ''): ?>
                <p class="card-text text-muted small"><?= e($excerpt) ?></p>
            <?php endif; ?>

            <div class="mb-3">
                <span class="badge bg-primary"><?= $rooms ?> chambre<?= $rooms !== 1 ? 's' : '' ?></span>
                <span class="badge bg-secondary"><?= $capacity ?> pers. max</span>
                <span class="fw-bold text-dark ms-1">
                    <?= number_format((float) $apartment['price_per_night'], 2, ',', ' ') ?> DH<span class="text-muted small">/nuit</span>
                </span>
            </div>

            <span class="badge bg-success align-self-start">Disponible</span>

            <a href="<?= e(BASE_URL) ?>/index.php?page=apartment-detail&amp;id=<?= (int) $apartment['id'] ?>"
               class="btn btn-outline-primary w-100 stretched-link mt-auto">
                Voir les détails
            </a>
        </div>
    </div>
</div>