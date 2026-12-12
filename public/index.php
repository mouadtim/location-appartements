<?php
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (is_file($autoloadPath)) {
    require_once $autoloadPath;
}

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/UserController.php';
require_once __DIR__ . '/../app/controllers/AdminController.php';
require_once __DIR__ . '/../app/controllers/SearchController.php';
require_once __DIR__ . '/../app/controllers/ApartmentController.php';
require_once __DIR__ . '/../app/controllers/ReservationController.php';
require_once __DIR__ . '/../app/controllers/PaymentController.php';
require_once __DIR__ . '/../app/controllers/StripeWebhookController.php';
require_once __DIR__ . '/../app/controllers/MessageController.php';
require_once __DIR__ . '/../app/controllers/NotificationController.php';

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

    case 'home':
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

    // --- Membre 4 : Réservations ---
    case 'my-reservations':
        (new ReservationController($db))->myReservations();
        break;

    case 'owner-reservations':
        (new ReservationController($db))->ownerReservations();
        break;

    case 'reservation-create':
        (new ReservationController($db))->create();
        break;

    case 'reservation-edit':
        (new ReservationController($db))->edit();
        break;

    case 'reservation-cancel':
        (new ReservationController($db))->cancel();
        break;

    case 'reservation-respond':
        (new ReservationController($db))->respond();
        break;

    case 'payment':
        (new PaymentController($db))->checkout();
        break;

    case 'payment-intent':
        (new PaymentController($db))->createIntent();
        break;

    case 'payment-status':
        (new PaymentController($db))->status();
        break;

    case 'payment-result':
        (new PaymentController($db))->result();
        break;

    case 'stripe-webhook':
        (new StripeWebhookController($db))->handle();
        break;

    // --- Membre 4 : Messagerie et notifications ---
    case 'messages':
        (new MessageController($db))->index();
        break;

    case 'message-api':
        (new MessageController($db))->api();
        break;

    case 'notifications':
        (new NotificationController($db))->index();
        break;

    case 'notification-api':
        (new NotificationController($db))->summary();
        break;

    case 'email-track':
        (new NotificationController($db))->trackEmailOpen();
        break;

    // --- Default Home ---
    default:
        (new SearchController($db))->index();
        break;
}