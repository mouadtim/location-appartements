<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/security.php';

class UserController
{
    private User $userModel;

    public function __construct(PDO $db)
    {
        $this->userModel = new User($db);
    }

    /**
     * Display & process Profile update (info + password)
     */
    public function profile(): void
    {
        requireLogin();

        $userId = (int)$_SESSION['user_id'];
        $user = $this->userModel->findById($userId);

        if (!$user) {
            setFlash('danger', 'Utilisateur introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=logout');
            exit;
        }

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            } else {
                $action = $_POST['action'] ?? '';

                // 1. Update personal info
                if ($action === 'update_info') {
                    $fullName = trim($_POST['full_name'] ?? '');
                    $email    = trim($_POST['email'] ?? '');
                    $phone    = trim($_POST['phone'] ?? '');

                    if ($fullName === '' || mb_strlen($fullName) < 3) {
                        $errors[] = "Le nom complet doit contenir au moins 3 caractères.";
                    }
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Adresse email invalide.";
                    } else {
                        $existing = $this->userModel->findByEmail($email);
                        if ($existing && (int)$existing['id'] !== $userId) {
                            $errors[] = "Cette adresse email est déjà utilisée par un autre compte.";
                        }
                    }

                    if (empty($errors)) {
                        if ($this->userModel->updateProfile($userId, $fullName, $email, $phone)) {
                            $_SESSION['user_name'] = $fullName;
                            setFlash('success', 'Profil mis à jour avec succès.');
                            header('Location: ' . BASE_URL . '/index.php?page=profile');
                            exit;
                        } else {
                            $errors[] = "Erreur lors de la mise à jour du profil.";
                        }
                    }
                }

                // 2. Update password
                if ($action === 'update_password') {
                    $currentPassword = $_POST['current_password'] ?? '';
                    $newPassword     = $_POST['new_password'] ?? '';
                    $confirmPassword = $_POST['confirm_password'] ?? '';

                    if (!$this->userModel->verifyCurrentPassword($userId, $currentPassword)) {
                        $errors[] = "Le mot de passe actuel est incorrect.";
                    }
                    if (strlen($newPassword) < 6) {
                        $errors[] = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
                    } elseif ($newPassword !== $confirmPassword) {
                        $errors[] = "La confirmation du nouveau mot de passe ne correspond pas.";
                    }

                    if (empty($errors)) {
                        if ($this->userModel->updatePassword($userId, $newPassword)) {
                            setFlash('success', 'Mot de passe modifié avec succès.');
                            header('Location: ' . BASE_URL . '/index.php?page=profile');
                            exit;
                        } else {
                            $errors[] = "Erreur lors du changement de mot de passe.";
                        }
                    }
                }
            }
        }

        $pageTitle = 'Mon Profil - ImmoLoc';
        require_once __DIR__ . '/../views/auth/profile.php';
    }
}