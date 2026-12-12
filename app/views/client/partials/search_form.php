<?php
/**
 * Formulaire de tri (ville, prix max, dates et ordre).
 * Methode GET : les filtres apparaissent dans l'adresse.
 * Variables facultatives : $formValues, $cities
 */
$formValues = $formValues ?? [
    'city' => '',
    'price_max' => '',
    'arrival' => '',
    'departure' => '',
    'sort' => 'price_asc'
];
$cities     = $cities ?? [];
$today      = date('Y-m-d');
?>
<form method="get" action="<?= e(BASE_URL) ?>/index.php" id="apartment-filters"
      class="card shadow-sm border-0 p-3 mb-2">
    <input type="hidden" name="page" value="search">

    <div class="mb-3">
        <h2 class="h5 fw-bold mb-1">Trier les appartements</h2>
        <p class="small text-muted mb-0">Les résultats se mettent à jour pendant votre saisie.</p>
    </div>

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
            <label for="price_max" class="form-label fw-semibold">Prix max / nuit (DH)</label>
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

        <div class="col-md-3">
            <label for="sort" class="form-label fw-semibold">Ordre d’affichage</label>
            <select id="sort" name="sort" class="form-select">
                <option value="price_asc" <?= $formValues['sort'] === 'price_asc' ? 'selected' : '' ?>>
                    Prix croissant
                </option>
                <option value="price_desc" <?= $formValues['sort'] === 'price_desc' ? 'selected' : '' ?>>
                    Prix décroissant
                </option>
                <option value="newest" <?= $formValues['sort'] === 'newest' ? 'selected' : '' ?>>
                    Plus récents
                </option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Appliquer</button>
            <a href="<?= e(BASE_URL) ?>/index.php?page=search" id="reset-apartment-filters"
               class="btn btn-outline-secondary">Réinitialiser</a>
        </div>
    </div>
    <p id="filter-status" class="small text-muted mt-2 mb-0" role="status" aria-live="polite"></p>
</form>

<script>
(function () {
    var form = document.getElementById('apartment-filters');
    var arrival = document.getElementById('arrival');
    var departure = document.getElementById('departure');
    var status = document.getElementById('filter-status');
    var timer;
    var activeRequest;

    if (!form || !arrival || !departure || !status) { return; }

    function updateDepartureMinimum() {
        departure.min = arrival.value || departure.getAttribute('min');
    }

    function refreshResults() {
        window.clearTimeout(timer);
        if (!form.reportValidity()) { return; }
        if (Boolean(arrival.value) !== Boolean(departure.value)) {
            status.textContent = 'Renseignez les deux dates pour filtrer les disponibilités.';
            return;
        }
        if (arrival.value && departure.value <= arrival.value) {
            status.textContent = 'La date de départ doit être après la date d’arrivée.';
            return;
        }

        if (activeRequest) { activeRequest.abort(); }
        activeRequest = new AbortController();
        var url = new URL(form.action, window.location.href);
        new FormData(form).forEach(function (value, key) {
            url.searchParams.set(key, value);
        });
        status.textContent = 'Mise à jour des résultats…';

        fetch(url.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeRequest.signal
        })
            .then(function (response) {
                if (!response.ok) { throw new Error('La recherche a échoué. Réessayez.'); }
                return response.text();
            })
            .then(function (html) {
                var documentResult = new DOMParser().parseFromString(html, 'text/html');
                var newResults = documentResult.getElementById('apartment-results');
                var currentResults = document.getElementById('apartment-results');
                var newSummary = documentResult.getElementById('results-summary');
                var currentSummary = document.getElementById('results-summary');
                if (!newResults || !currentResults || !newSummary || !currentSummary) {
                    throw new Error('La réponse de recherche est incomplète.');
                }
                currentResults.replaceWith(newResults);
                currentSummary.replaceWith(newSummary);
                window.history.replaceState(null, '', url.toString());
                status.textContent = newResults.getAttribute('data-count') + ' résultat(s).';
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') {
                    status.textContent = error.message || 'La recherche est momentanément indisponible.';
                }
            });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        refreshResults();
    });
    form.addEventListener('input', function (event) {
        if (event.target.matches('input')) {
            window.clearTimeout(timer);
            timer = window.setTimeout(refreshResults, 350);
        }
    });
    form.addEventListener('change', function (event) {
        if (event.target.matches('select')) {
            refreshResults();
        } else if (event.target === arrival) {
            updateDepartureMinimum();
            window.clearTimeout(timer);
            timer = window.setTimeout(refreshResults, 350);
        } else if (event.target === departure) {
            window.clearTimeout(timer);
            timer = window.setTimeout(refreshResults, 350);
        }
    });
    document.getElementById('reset-apartment-filters').addEventListener('click', function (event) {
        event.preventDefault();
        form.querySelectorAll('input:not([type="hidden"])').forEach(function (input) {
            input.value = '';
        });
        document.getElementById('sort').value = 'price_asc';
        updateDepartureMinimum();
        refreshResults();
    });
    updateDepartureMinimum();
})();
</script>