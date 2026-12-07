<?php
$errors = $errors ?? [];
$old = $old ?? [];

require_once __DIR__ . '/../../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 fw-bold mb-1">Modifier un appartement</h1>
                        <p class="text-muted mb-0">
                            Les informations de publication sont gérées séparément par l’administration.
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
                      action="<?= BASE_URL ?>/index.php?page=owner-apartment-edit&amp;id=<?= (int) $apartment['id'] ?>"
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
                        <i class="bi bi-check-circle me-1"></i>
                        Enregistrer les modifications
                    </button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1">Photos de l’appartement</h2>
                <p class="text-muted">
                    <?= count($photos) ?> / <?= (int) $maxPhotos ?> photos.
                    Formats JPG, PNG ou WebP, 5 Mo maximum par photo.
                    Si un envoi dépasse la limite du serveur, envoyez les photos en plusieurs fois.
                </p>

                <?php if (!empty($photos)): ?>
                    <div class="row g-3 mb-4">
                        <?php foreach ($photos as $photo): ?>
                            <div class="col-sm-6 col-md-4">
                                <div class="border rounded p-2 h-100">
                                    <img src="<?= BASE_URL ?>/<?= e($photo['file_path']) ?>"
                                         alt="Photo de <?= e($apartment['title']) ?>"
                                         class="img-fluid rounded w-100"
                                         style="height: 160px; object-fit: cover;">
                                    <?php if ((int) $photo['is_cover'] === 1): ?>
                                        <span class="badge bg-primary mt-2">Photo principale</span>
                                    <?php endif; ?>
                                    <form method="POST"
                                          action="<?= BASE_URL ?>/index.php?page=owner-apartment-photo-delete"
                                          class="mt-2">
                                        <?= csrfField() ?>
                                        <input type="hidden"
                                               name="apartment_id"
                                               value="<?= (int) $apartment['id'] ?>">
                                        <input type="hidden"
                                               name="photo_id"
                                               value="<?= (int) $photo['id'] ?>">
                                        <button type="submit"
                                                class="btn btn-outline-danger btn-sm"
                                                onclick="return confirm('Supprimer cette photo ?')">
                                            <i class="bi bi-trash"></i>
                                            Supprimer
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">Aucune photo n’a encore été ajoutée.</p>
                <?php endif; ?>

                <?php if (count($photos) < $maxPhotos): ?>
                    <form method="POST"
                          action="<?= BASE_URL ?>/index.php?page=owner-apartment-photo-upload&amp;id=<?= (int) $apartment['id'] ?>"
                          enctype="multipart/form-data">
                        <?= csrfField() ?>
                        <input type="hidden"
                               name="apartment_id"
                               value="<?= (int) $apartment['id'] ?>">
                        <div class="mb-3">
                            <label for="photos" class="form-label">Ajouter des photos</label>
                            <input type="file"
                                   class="form-control"
                                   id="photos"
                                   name="photos[]"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   multiple
                                   required>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload me-1"></i>
                            Téléverser
                        </button>
                    </form>
                <?php else: ?>
                    <p class="mb-0 text-muted">
                        La limite de <?= (int) $maxPhotos ?> photos est atteinte.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
