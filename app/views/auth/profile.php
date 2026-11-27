
<?php
$errors = $errors ?? [];
$user = $user ?? [];

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <h2 class="fw-bold mb-4">Mon Profil</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Informations personnelles -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold">
                Informations personnelles
                <span class="badge bg-secondary float-end text-uppercase">
                    <?= e($user['role'] ?? '') ?>
                </span>
            </div>

            <div class="card-body p-4">
                <form method="POST" action="<?= BASE_URL ?>/index.php?page=profile">
                    <?= csrfField() ?>

                    <input type="hidden" name="action" value="update_info">

                    <div class="mb-3">
                        <label for="full_name" class="form-label">Nom complet</label>
                        <input
                            type="text"
                            class="form-control"
                            id="full_name"
                            name="full_name"
                            value="<?= e($user['full_name'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse email</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="<?= e($user['email'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Téléphone</label>
                        <input
                            type="text"
                            class="form-control"
                            id="phone"
                            name="phone"
                            value="<?= e($user['phone'] ?? '') ?>"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Enregistrer les modifications
                    </button>
                </form>
            </div>
        </div>

        <!-- Changement de mot de passe -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">
                Changer le mot de passe
            </div>

            <div class="card-body p-4">
                <form method="POST" action="<?= BASE_URL ?>/index.php?page=profile">
                    <?= csrfField() ?>

                    <input type="hidden" name="action" value="update_password">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">
                            Mot de passe actuel
                        </label>
                        <input
                            type="password"
                            class="form-control"
                            id="current_password"
                            name="current_password"
                            required
                        >
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="new_password" class="form-label">
                                Nouveau mot de passe (min. 6 car.)
                            </label>
                            <input
                                type="password"
                                class="form-control"
                                id="new_password"
                                name="new_password"
                                required
                            >
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">
                                Confirmer le nouveau mot de passe
                            </label>
                            <input
                                type="password"
                                class="form-control"
                                id="confirm_password"
                                name="confirm_password"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-outline-dark">
                        Mettre à jour le mot de passe
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
