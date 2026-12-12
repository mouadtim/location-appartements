<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/security.php';

class AuthController
{
    private User $userModel;

    public function __construct(PDO $db)
    {
        $this->userModel = new User($db);
    }

    /**
     * Display & process Registration form
     */
    public function register(): void
    {
        if (isLoggedIn()) {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        $errors = [];
        $old = ['full_name' => '', 'email' => '', 'phone' => '', 'role' => 'client'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            }

            $fullName = trim($_POST['full_name'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $phone    = trim($_POST['phone'] ?? '');
            $role     = $_POST['role'] ?? 'client';
            $password = $_POST['password'] ?? '';
            $confirm  = $_POST['password_confirm'] ?? '';

            $old = ['full_name' => $fullName, 'email' => $email, 'phone' => $phone, 'role' => $role];

            if ($fullName === '' || mb_strlen($fullName) < 3) {
                $errors[] = "Le nom complet doit contenir au moins 3 caractères.";
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Adresse email invalide.";
            } elseif ($this->userModel->findByEmail($email)) {
                $errors[] = "Cette adresse email est déjà utilisée.";
            }
            if (!in_array($role, ['client', 'owner'], true)) {
                $errors[] = "Rôle sélectionné invalide.";
            }
            if (strlen($password) < 6) {
                $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
            } elseif ($password !== $confirm) {
                $errors[] = "Les mots de passe ne correspondent pas.";
            }

            if (empty($errors)) {
                if ($this->userModel->create($fullName, $email, $password, $phone, $role)) {
                    setFlash('success', 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.');
                    header('Location: ' . BASE_URL . '/index.php?page=login');
                    exit;
                } else {
                    $errors[] = "Une erreur est survenue lors de la création du compte.";
                }
            }
        }

        $pageTitle = 'Inscription - ImmoLoc';
        require_once __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Display & process Login form
     */
        public function login(): void
        {
            if (isLoggedIn()) {
                header('Location: ' . BASE_URL . '/index.php');
                exit;
            }

            $error = null;
            $email = '';

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                    $error = "Jeton de sécurité invalide. Veuillez réessayer.";
                } else {
                    $email    = trim($_POST['email'] ?? '');
                    $password = $_POST['password'] ?? '';

                    $user = $this->userModel->findByEmail($email);

                    if (!$user || !password_verify($password, $user['password'])) {
                        $error = "Email ou mot de passe incorrect.";
                    } elseif ((int)$user['is_active'] !== 1) {
                        $error = "Votre compte a été désactivé par l'administrateur.";
                    } else {
                        // Prevent session fixation attacks
                        session_regenerate_id(true);

                        $_SESSION['user_id']   = (int)$user['id'];
                        $_SESSION['user_name'] = $user['full_name'];
                        $_SESSION['user_role'] = $user['role'];

                        setFlash('success', 'Bienvenue, ' . $user['full_name'] . ' !');

                        // Role-based redirect
                        if ($user['role'] === 'admin') {
                            header('Location: ' . BASE_URL . '/index.php?page=admin-apartments');
                        } elseif ($user['role'] === 'owner') {
                            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
                        } else {
                            header('Location: ' . BASE_URL . '/index.php');
                        }
                        exit;
                    }
                }
            }

            $pageTitle = 'Connexion - ImmoLoc';
            require_once __DIR__ . '/../views/auth/login.php';
        }

    /**
     * Logout & destroy session
     */
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        session_start();
        setFlash('info', 'Vous avez été déconnecté.');
        header('Location: ' . BASE_URL . '/index.php?page=login');
        exit;
    }
}