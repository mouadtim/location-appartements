<?php
$errors = $errors ?? [];
$old = $old ?? [
    'title' => '',
    'description' => '',
    'address' => '',
    'city' => '',
    'price_per_night' => '',
    'rooms' => '1',
    'max_capacity' => '1'
];

require_once __DIR__ . '/../../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 fw-bold mb-1">Ajouter un appartement</h1>
                        <p class="text-muted mb-0">
                            Votre annonce sera soumise à la validation d’un administrateur.
                        </p>
                    </div>
                    <a href="<?= BASE_URL ?>/index.php?page=owner-apartments"
                       class="btn btn-outline-secondary">
                        Retour
                    </a>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST"
                      action="<?= BASE_URL ?>/index.php?page=owner-apartment-create"
                      novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="title" class="form-label">Titre</label>
                        <input type="text"
                               class="form-control"
                               id="title"
                               name="title"
                               maxlength="150"
                               value="<?= e($old['title']) ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control"
                                  id="description"
                                  name="description"
                                  rows="5"
                                  required><?= e($old['description']) ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="address" class="form-label">Adresse</label>
                            <input type="text"
                                   class="form-control"
                                   id="address"
                                   name="address"
                                   maxlength="255"
                                   value="<?= e($old['address']) ?>"
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="city" class="form-label">Ville</label>
                            <input type="text"
                                   class="form-control"
                                   id="city"
                                   name="city"
                                   maxlength="100"
                                   value="<?= e($old['city']) ?>"
                                   required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="price_per_night" class="form-label">
                                Prix par nuit
                            </label>
                            <input type="number"
                                   class="form-control"
                                   id="price_per_night"
                                   name="price_per_night"
                                   min="0.01"
                                   step="0.01"
                                   value="<?= e($old['price_per_night']) ?>"
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="rooms" class="form-label">Nombre de chambres</label>
                            <input type="number"
                                   class="form-control"
                                   id="rooms"
                                   name="rooms"
                                   min="1"
                                   step="1"
                                   value="<?= e($old['rooms']) ?>"
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="max_capacity" class="form-label">
                                Capacité maximale
                            </label>
                            <input type="number"
                                   class="form-control"
                                   id="max_capacity"
                                   name="max_capacity"
                                   min="1"
                                   step="1"
                                   value="<?= e($old['max_capacity']) ?>"
                                   required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>
                        Ajouter l’appartement
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
