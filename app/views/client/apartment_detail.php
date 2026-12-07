<?php
/**
 * Fiche d'un appartement (page publique).
 * Variables recues du contrôleur SearchController::show() :
 *   $apartment    : tableau de l'appartement (approved)
 *   $photos       : liste de photos (file_path, is_cover)
 *   $reservations : periodes deja reservees (start_date, end_date)
 *   $pageTitle    : titre de la page
 */

require_once __DIR__ . '/../layouts/header.php';

// Image de remplacement (si la photo n'existe pas sur le disque)
$placeholder = 'data:image/svg+xml;utf8,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450">'
    . '<rect width="100%" height="100%" fill="#e9ecef"/>'
    . '<text x="50%" y="50%" fill="#6c757d" font-size="28" text-anchor="middle" '
    . 'dominant-baseline="middle" font-family="Arial">Photo non disponible</text></svg>'
);

// On ne garde que les photos dont le fichier existe vraiment
$images = [];
foreach ($photos as $photo) {
    $fileName = basename((string) $photo['file_path']);
    $fullPath = __DIR__ . '/../../../public/uploads/apartments/' . $fileName;
    if ($fileName !== '' && is_file($fullPath)) {
        $images[] = BASE_URL . '/uploads/apartments/' . rawurlencode($fileName);
    }
}
if (empty($images)) {
    $images[] = $placeholder;
}

$apartmentId = (int) $apartment['id'];
$rooms       = (int) $apartment['rooms'];
?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/frontend.css">

<main class="py-5">
    <div class="container">

        <a href="<?= BASE_URL ?>/index.php?page=search" class="btn btn-link ps-0 mb-3">
            &larr; Retour à la recherche
        </a>

        <h1 class="fw-bold"><?= e($apartment['title']) ?></h1>
        <p class="text-muted mb-2"><?= e($apartment['city']) ?></p>
        <span class="badge bg-success mb-3">Disponible à la réservation</span>

        <!-- Galerie photos (carrousel Bootstrap) -->
        <div id="photoCarousel" class="carousel slide mb-4 rounded-4 overflow-hidden shadow-sm">
            <div class="carousel-inner">
                <?php foreach ($images as $index => $src): ?>
                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                        <img src="<?= e($src) ?>"
                             class="d-block w-100"
                             style="height: 380px; object-fit: cover;"
                             alt="<?= e($apartment['title']) ?> - photo <?= $index + 1 ?>">
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($images) > 1): ?>
                <button class="carousel-control-prev" type="button"
                        data-bs-target="#photoCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Précédent</span>
                </button>
                <button class="carousel-control-next" type="button"
                        data-bs-target="#photoCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Suivant</span>
                </button>
            <?php endif; ?>
        </div>

        <div class="row g-4 mb-5">

            <!-- Colonne gauche : informations -->
            <div class="col-lg-7">
                <h5 class="fw-bold">À propos</h5>
                <p class="text-muted"><?= nl2br(e($apartment['description'])) ?></p>

                <hr>

                <h5 class="fw-bold mb-3">Informations</h5>
                <div class="mb-3">
                    <span class="badge bg-primary">
                        <?= $rooms ?> chambre<?= $rooms > 1 ? 's' : '' ?>
                    </span>
                    <span class="badge bg-secondary">
                        <?= (int) $apartment['max_capacity'] ?> personne(s) max
                    </span>
                </div>
                <p>
                    <strong>Ville :</strong> <?= e($apartment['city']) ?><br>
                    <strong>Adresse :</strong> <?= e($apartment['address']) ?>
                </p>

                <!-- Periodes deja occupees : dates seulement -->
                <h5 class="fw-bold mt-4 mb-3">Périodes déjà réservées</h5>
                <?php if (!empty($reservations)): ?>
                    <?php foreach ($reservations as $period): ?>
                        <div class="alert alert-secondary py-2 small mb-2">
                            Du <strong><?= e(date('d/m/Y', strtotime($period['start_date']))) ?></strong>
                            au <strong><?= e(date('d/m/Y', strtotime($period['end_date']))) ?></strong>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">Aucune période réservée pour le moment.</p>
                <?php endif; ?>
            </div>

            <!-- Colonne droite : prix + action -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm p-4">
                    <h6 class="fw-bold">Prix</h6>
                    <p class="display-6 fw-bold text-primary mb-0">
                        <?= number_format((float) $apartment['price_per_night'], 2, ',', ' ') ?> €
                    </p>
                    <small class="text-muted">par nuit</small>

                    <!-- Lien provisoire : a confirmer avec le Membre 4 (reservations) -->
                    <a href="<?= BASE_URL ?>/index.php?page=login"
                       class="btn btn-primary w-100 mt-3 fw-bold">
                        Réserver ce logement
                    </a>
                </div>
            </div>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>