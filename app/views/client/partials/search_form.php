<?php
/**
 * Formulaire de recherche (ville, prix max, dates).
 * Methode GET : les filtres apparaissent dans l'adresse.
 * Variables facultatives : $formValues, $cities
 */
$formValues = $formValues ?? ['city' => '', 'price_max' => '', 'arrival' => '', 'departure' => ''];
$cities     = $cities ?? [];
$today      = date('Y-m-d');
?>
<form method="get" action="<?= e(BASE_URL) ?>/index.php" class="card shadow-sm border-0 p-3 mb-4">
    <input type="hidden" name="page" value="search">

    <div class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="city" class="form-label fw-semibold">Ville</label>
            <input type="text" id="city" name="city" class="form-control"
                   list="cities-list" placeholder="Ex : Fès"
                   value="<?= e($formValues['city']) ?>">
            <datalist id="cities-list">
                <?php foreach ($cities as $c): ?>
                    <?php $cityName = is_array($c) ? ($c['city'] ?? '') : $c; ?>
                    <option value="<?= e($cityName) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        </div>

        <div class="col-md-2">
            <label for="price_max" class="form-label fw-semibold">Prix max / nuit (€)</label>
            <input type="number" id="price_max" name="price_max" class="form-control"
                   min="1" step="1" placeholder="Ex : 80"
                   value="<?= e($formValues['price_max']) ?>">
        </div>

        <div class="col-md-2">
            <label for="arrival" class="form-label fw-semibold">Arrivée</label>
            <input type="date" id="arrival" name="arrival" class="form-control"
                   min="<?= e($today) ?>"
                   value="<?= e($formValues['arrival']) ?>">
        </div>

        <div class="col-md-2">
            <label for="departure" class="form-label fw-semibold">Départ</label>
            <input type="date" id="departure" name="departure" class="form-control"
                   min="<?= e($today) ?>"
                   value="<?= e($formValues['departure']) ?>">
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Rechercher</button>
            <a href="<?= e(BASE_URL) ?>/index.php?page=search" class="btn btn-outline-secondary">Réinitialiser</a>
        </div>
    </div>
</form>

<script>
// Confort : la date de départ ne peut pas précéder la date d'arrivée.
// La vraie validation reste faite côté serveur (SearchController).
(function () {
    var arrival = document.getElementById('arrival');
    var departure = document.getElementById('departure');
    if (!arrival || !departure) { return; }
    arrival.addEventListener('change', function () {
        if (arrival.value) { departure.min = arrival.value; }
    });
})();
</script>