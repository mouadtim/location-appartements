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

<div class="py-2">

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

                <section class="availability-card mt-4" aria-labelledby="availability-title">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <span class="availability-eyebrow">Disponibilités</span>
                            <h2 class="h5 fw-bold mb-0" id="availability-title">
                                Choisissez vos dates
                            </h2>
                        </div>
                        <span class="availability-calendar-icon" aria-hidden="true">
                            <i class="bi bi-calendar2-week"></i>
                        </span>
                    </div>
                    <div id="availability-calendar"
                         class="availability-calendar"
                         data-booked-periods="<?= e(json_encode(
                             $reservations,
                             JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                         )) ?>"
                         data-start-input="booking-start"
                         data-end-input="booking-end">
                        <div class="availability-calendar__header">
                            <button type="button" class="availability-calendar__nav"
                                    data-calendar-previous aria-label="Mois précédent">
                                <i class="bi bi-chevron-left" aria-hidden="true"></i>
                            </button>
                            <h3 class="availability-calendar__month"
                                data-calendar-month aria-live="polite"></h3>
                            <button type="button" class="availability-calendar__nav"
                                    data-calendar-next aria-label="Mois suivant">
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="availability-calendar__grid"
                             data-calendar-grid role="grid" aria-label="Calendrier des disponibilités"></div>
                        <div class="availability-calendar__legend" aria-label="Légende">
                            <span><i class="availability-legend-dot is-available"></i>Disponible</span>
                            <span><i class="availability-legend-dot is-unavailable"></i>Indisponible</span>
                        </div>
                        <p class="availability-calendar__hint mb-0" data-calendar-hint aria-live="polite">
                            Sélectionnez votre date d’arrivée.
                        </p>
                    </div>
                </section>
            </div>

            <!-- Colonne droite : prix + action -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm p-4 sticky-top" style="top: 1rem;">
                    <h6 class="fw-bold">Prix</h6>
                    <p class="display-6 fw-bold text-primary mb-0">
                        <?= number_format((float) $apartment['price_per_night'], 2, ',', ' ') ?> DH
                    </p>
                    <small class="text-muted">par nuit</small>

                    <?php if (isLoggedIn() && currentUserRole() === 'client'): ?>
                        <?php if ((int) $_SESSION['user_id'] !== (int) $apartment['owner_id']): ?>
                            <hr>
                            <h2 class="h6 fw-bold">Demander une réservation</h2>
                            <form method="post" action="<?= BASE_URL ?>/index.php?page=reservation-create">
                                <?= csrfField() ?>
                                <input type="hidden" name="apartment_id" value="<?= $apartmentId ?>">
                                <div class="mb-2">
                                    <label for="booking-start" class="form-label">Arrivée</label>
                                    <input type="date" class="form-control" id="booking-start"
                                           name="start_date" min="<?= e(date('Y-m-d')) ?>"
                                           aria-describedby="booking-date-help" required>
                                </div>
                                <div class="mb-2">
                                    <label for="booking-end" class="form-label">Départ</label>
                                    <input type="date" class="form-control" id="booking-end"
                                           name="end_date" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>"
                                           aria-describedby="booking-date-help" required>
                                </div>
                                <p id="booking-date-help" class="small text-muted mb-2">
                                    
                                </p>
                                <div class="mb-2">
                                    <label for="booking-guests" class="form-label">Voyageurs</label>
                                    <input type="number" class="form-control" id="booking-guests"
                                           name="guests_count" min="1"
                                           max="<?= (int) $apartment['max_capacity'] ?>" value="1" required>
                                </div>
                                <p class="small text-muted mb-2">
                                    <?= (int) $apartment['max_capacity'] ?> personne(s) maximum
                                </p>
                                <button type="submit" class="btn btn-primary w-100 fw-bold">
                                    Envoyer la demande
                                </button>
                            </form>
                            <a href="<?= BASE_URL ?>/index.php?page=messages&amp;apartment_id=<?= $apartmentId ?>"
                               class="btn btn-outline-primary w-100 mt-2">
                                <i class="bi bi-chat-dots"></i> Poser une question
                            </a>
                        <?php endif; ?>
                    <?php elseif (!isLoggedIn()): ?>
                        <a href="<?= BASE_URL ?>/index.php?page=login"
                           class="btn btn-primary w-100 mt-3 fw-bold">
                            Connectez-vous pour réserver
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

<script src="<?= BASE_URL ?>/assets/js/availability-calendar.js"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>