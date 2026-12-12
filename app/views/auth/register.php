
<?php
$errors = $errors ?? [];
$old = $old ?? [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'role' => 'client'
];

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h3 class="card-title text-center fw-bold mb-4">Créer un compte</h3>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= BASE_URL ?>/index.php?page=register">
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="full_name" class="form-label">Nom complet</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Téléphone (optionnel)</label>
                        <input type="text" class="form-control" id="phone" name="phone" value="<?= e($old['phone']) ?>">
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Je m'inscris en tant que</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="client" <?= $old['role'] === 'client' ? 'selected' : '' ?>>Client (Je cherche un appartement)</option>
                            <option value="owner" <?= $old['role'] === 'owner' ? 'selected' : '' ?>>Propriétaire (Je loue mes appartements)</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Mot de passe (min. 6 car.)</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="password_confirm" class="form-label">Confirmer le mot de passe</label>
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">S'inscrire</button>
                </form>

                <hr class="my-4">

                <p class="text-center mb-0">
                    Déjà inscrit ?
                    <a href="<?= BASE_URL ?>/index.php?page=login">Se connecter</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
