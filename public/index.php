<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/UserController.php';
require_once __DIR__ . '/../app/controllers/AdminController.php';
require_once __DIR__ . '/../app/controllers/SearchController.php';
require_once __DIR__ . '/../app/controllers/ApartmentController.php';

$db = getDBConnection();
$page = $_GET['page'] ?? 'home';

// Central router - each member plugs their routes here
switch ($page) {
    // --- Membre 1 : Auth & Profile ---
    case 'register':
        (new AuthController($db))->register();
        break;

    case 'login':
        (new AuthController($db))->login();
        break;

    case 'logout':
        (new AuthController($db))->logout();
        break;

    case 'profile':
        (new UserController($db))->profile();
        break;

    // --- Membre 1 : Administration ---
    case 'admin-dashboard':
        (new AdminController($db))->dashboard();
        break;

    case 'admin-moderate-apartment':
        (new AdminController($db))->moderateApartment();
        break;

    case 'admin-manage-user':
        (new AdminController($db))->manageUser();
        break;

    // --- Membre 2 : Interface publique + recherche ---
    case 'search':
        (new SearchController($db))->index();
        break;

    case 'apartment-detail':
        (new SearchController($db))->show();
        break;

    // --- Membre 3 : Gestion des appartements ---
    case 'owner-dashboard':
        (new ApartmentController($db))->dashboard();
        break;

    case 'owner-apartments':
        (new ApartmentController($db))->index();
        break;

    case 'owner-apartment-create':
        (new ApartmentController($db))->create();
        break;

    case 'owner-apartment-edit':
        (new ApartmentController($db))->edit();
        break;

    case 'owner-apartment-deactivate':
        (new ApartmentController($db))->deactivate();
        break;

    case 'owner-apartment-reactivate':
        (new ApartmentController($db))->reactivate();
        break;

    case 'owner-apartment-photo-upload':
        (new ApartmentController($db))->uploadPhotos();
        break;

    case 'owner-apartment-photo-delete':
        (new ApartmentController($db))->deletePhoto();
        break;

    // --- Default Home ---
    case 'home':
    default:
        $pageTitle = 'Accueil - Location d\'appartements';
        require_once __DIR__ . '/../app/views/layouts/header.php';
        ?>
        <div class="p-5 mb-4 bg-white rounded-3 shadow-sm">
            <h1 class="display-6 fw-bold">Trouvez votre prochain appartement</h1>
            <p class="lead text-muted">Socle technique PHP / MySQL / Bootstrap 5 opérationnel.</p>
            <span class="badge bg-success">Connexion Base de Données OK</span>
        </div>
        <?php include __DIR__ . '/../app/views/client/partials/search_form.php'; ?>
        <?php
        require_once __DIR__ . '/../app/views/layouts/footer.php';
        break;
}