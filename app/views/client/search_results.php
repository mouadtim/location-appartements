<?php
/**
 * Page de resultats de recherche (Membre 2).
 * Variables fournies par SearchController::index() :
 *   $results         liste d'appartements (chaque ligne contient cover_photo)
 *   $filtersApplied  (optionnel) criteres actifs a afficher
 */
$pageTitle = 'Recherche d\'appartements - ImmoLoc';
require_once __DIR__ . '/../layouts/header.php';
?>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/frontend.css">

<div class="d-flex justify-content-between align-items-center mb-4 py-2 border-bottom">
    <?php include __DIR__ . '/partials/search_form.php'; ?>
    <h3 class="fw-bold text-dark mb-0">Résultats de recherche</h3>
    <?php if (!empty($filtersApplied)): ?>
        <span class="text-muted small"><?= e(implode(', ', $filtersApplied)) ?></span>
    <?php endif; ?>
</div>

<?php if (empty($results)): ?>
    <div class="alert alert-info py-5 text-center">
        <h4 class="fw-bold mb-3">Aucun résultat trouvé</h4>
        <p class="mb-0">Nous n'avons trouvé aucun appartement correspondant à vos critères.</p>
        <a href="<?= e(BASE_URL) ?>/index.php?page=search" class="btn btn-primary mt-3">Modifier la recherche</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($results as $apartment): ?>
            <?php
            // URL de la photo de couverture, seulement si le fichier existe vraiment
            $coverPhoto = null;
            if (!empty($apartment['cover_photo'])) {
                $file = basename($apartment['cover_photo']);
                $disk = __DIR__ . '/../../../public/uploads/apartments/' . $file;
                if (is_file($disk)) {
                    $coverPhoto = BASE_URL . '/uploads/apartments/' . rawurlencode($file);
                }
            }
            include __DIR__ . '/partials/apartment_card.php';
            ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>