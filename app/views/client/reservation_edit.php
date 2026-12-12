<?php

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 fw-bold">Modifier la demande</h1>
                <p class="text-muted"><?= e($reservation['apartment_title']) ?></p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post"
                      action="<?= BASE_URL ?>/index.php?page=reservation-edit&amp;id=<?= (int) $reservation['id'] ?>">
                    <?= csrfField() ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Arrivée</label>
                            <input type="date" class="form-control" id="start_date"
                                   name="start_date" min="<?= e(date('Y-m-d')) ?>"
                                   value="<?= e($reservation['start_date']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">Départ</label>
                            <input type="date" class="form-control" id="end_date"
                                   name="end_date" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>"
                                   value="<?= e($reservation['end_date']) ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="guests_count" class="form-label">Voyageurs</label>
                        <input type="number" class="form-control" id="guests_count"
                               name="guests_count" min="1"
                               max="<?= (int) $reservation['max_capacity'] ?>"
                               value="<?= e((string) $reservation['guests_count']) ?>" required>
                        <div class="form-text">
                            Capacité maximale : <?= (int) $reservation['max_capacity'] ?> personne(s).
                            Le montant sera recalculé par le serveur.
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit">Enregistrer</button>
                    <a class="btn btn-outline-secondary"
                       href="<?= BASE_URL ?>/index.php?page=my-reservations">Retour</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
