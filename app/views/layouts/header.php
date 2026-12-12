
<?php
require_once __DIR__ . '/../../helpers/security.php';

$flash = getFlash();
$role = currentUserRole();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(generateCsrfToken()) ?>">
    <title><?= e($pageTitle ?? 'Location Appartements') ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body class="d-flex flex-column min-vh-100 bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">

        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.php">
            <i class="bi bi-building"></i> ImmoLoc
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/index.php">
                        Accueil & Recherche
                    </a>
                </li>

                <?php if ($role === 'client'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/index.php?page=my-reservations">
                            Mes Réservations
                        </a>
                    </li>

                <?php elseif ($role === 'owner'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/index.php?page=owner-dashboard">
                            Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/index.php?page=owner-apartments">
                            Mes Appartements
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/index.php?page=owner-reservations">
                            Demandes Reçues
                        </a>
                    </li>

                <?php elseif ($role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link text-warning" href="<?= BASE_URL ?>/index.php?page=admin-dashboard">
                            Administration
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto">
                <?php if (isLoggedIn()): ?>

                    <?php if (in_array($role, ['owner', 'client'], true)): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/index.php?page=messages">
                                <i class="bi bi-chat-dots"></i> Messages
                                <span id="message-unread-badge"
                                      class="badge rounded-pill bg-danger d-none"
                                      data-summary-url="<?= BASE_URL ?>/index.php?page=message-api&amp;action=summary">0</span>
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/index.php?page=notifications">
                            <i class="bi bi-bell"></i> Notifications
                            <span id="notification-unread-badge"
                                  class="badge rounded-pill bg-warning text-dark d-none"
                                  data-summary-url="<?= BASE_URL ?>/index.php?page=notification-api">0</span>
                        </a>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <?= e($_SESSION['user_name'] ?? 'Compte') ?>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="<?= BASE_URL ?>/index.php?page=profile">
                                    Mon Profil
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/index.php?page=logout">
                                    Déconnexion
                                </a>
                            </li>
                        </ul>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/index.php?page=login">
                            Connexion
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm ms-lg-2 mt-1 mt-lg-0" href="<?= BASE_URL ?>/index.php?page=register">
                            Inscription
                        </a>
                    </li>

                <?php endif; ?>
            </ul>

        </div>
    </div>
</nav>

<main class="container my-4 flex-grow-1">

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"
            role="alert">

            <?= e($flash['message']) ?>

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
