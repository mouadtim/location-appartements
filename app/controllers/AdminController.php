
<?php

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AdminModel.php';
require_once __DIR__ . '/../helpers/security.php';

class AdminController
{
    private User $userModel;
    private AdminModel $adminModel;

    public function __construct(PDO $db)
    {
        $this->userModel = new User($db);
        $this->adminModel = new AdminModel($db);
    }

    /**
     * Main Admin Dashboard
     */
    public function dashboard(): void
    {
        requireRole('admin');

        $stats = $this->adminModel->getStats();
        $apartments = $this->adminModel->getAllApartments();
        $users = $this->userModel->getAll();
        $reservations = $this->adminModel->getAllReservations();

        $pageTitle = 'Administration - ImmoLoc';

        require_once __DIR__ . '/../views/admin/dashboard.php';
    }

    /**
     * Approve or reject an apartment listing
     */
    public function moderateApartment(): void
    {
        requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Jeton de sécurité invalide.');
            } else {
                $apartmentId = (int) ($_POST['apartment_id'] ?? 0);
                $status = $_POST['status'] ?? '';

                if ($this->adminModel->updateApartmentStatus($apartmentId, $status)) {
                    $msg = $status === 'approved'
                        ? 'Annonce approuvée et publiée.'
                        : 'Annonce refusée.';

                    setFlash('success', $msg);
                } else {
                    setFlash('danger', 'Impossible de mettre à jour le statut de cette annonce.');
                }
            }
        }

        header('Location: ' . BASE_URL . '/index.php?page=admin-dashboard#apartments-tab');
        exit;
    }

    /**
     * Activate/deactivate or delete a user
     */
    public function manageUser(): void
    {
        requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Jeton de sécurité invalide.');
            } else {
                $userId = (int) ($_POST['user_id'] ?? 0);
                $action = $_POST['action'] ?? '';

                if ($userId === (int) $_SESSION['user_id']) {
                    setFlash('warning', 'Vous ne pouvez pas modifier votre propre compte administrateur.');
                } elseif ($action === 'toggle_active') {
                    if ($this->userModel->toggleActive($userId)) {
                        setFlash('success', 'Statut de l\'utilisateur mis à jour.');
                    } else {
                        setFlash('danger', 'Action impossible sur cet utilisateur.');
                    }
                } elseif ($action === 'delete') {
                    if ($this->userModel->deleteUser($userId)) {
                        setFlash('success', 'Utilisateur supprimé avec succès.');
                    } else {
                        setFlash('danger', 'Impossible de supprimer cet utilisateur.');
                    }
                }
            }
        }

        header('Location: ' . BASE_URL . '/index.php?page=admin-dashboard#users-tab');
        exit;
    }
}
