<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/security.php';

$page = $_GET['page'] ?? 'home';

// Central router — each member plugs their routes here
switch ($page) {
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
        <?php
        require_once __DIR__ . '/../app/views/layouts/footer.php';
        break;
}