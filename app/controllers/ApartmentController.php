<?php
require_once __DIR__ . '/../models/Apartment.php';
require_once __DIR__ . '/../models/ReservationPayment.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/security.php';
class ApartmentController
{
    private const MAX_PHOTOS = 15;
    private const MAX_PHOTO_BYTES = 5242880;

    private PDO $db;
    private Apartment $apartmentModel;
    private ReservationPayment $reservationPaymentModel;
    private User $userModel;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->apartmentModel = new Apartment($db);
        $this->reservationPaymentModel = new ReservationPayment($db);
        $this->userModel = new User($db);
    }
    /**
     * Vérifier que le propriétaire connecté possède
     * un compte existant et actif.
     */
    private function checkOwner(): int
    {
        requireRole('owner');

        $ownerId = (int) $_SESSION['user_id'];
        $owner = $this->userModel->findById($ownerId);

        if (!$owner || (int) $owner['is_active'] !== 1) {
            setFlash('danger', 'Votre compte est introuvable ou désactivé.');
            header('Location: ' . BASE_URL . '/index.php?page=logout');
            exit;
        }

        return $ownerId;
    }

    /**
     * Valider et normaliser les champs d'un appartement.
     */
    private function validateApartmentInput(array $input): array
    {
        $fields = [
            'title',
            'description',
            'address',
            'city',
            'price_per_night',
            'rooms',
            'max_capacity'
        ];
        $old = [];

        foreach ($fields as $field) {
            $value = $input[$field] ?? '';
            $old[$field] = is_string($value) ? trim($value) : '';
        }

        $errors = [];

        if (mb_strlen($old['title']) < 3 || mb_strlen($old['title']) > 150) {
            $errors[] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (mb_strlen($old['description']) < 20) {
            $errors[] = 'La description doit contenir au moins 20 caractères.';
        }
        if (mb_strlen($old['address']) < 5 || mb_strlen($old['address']) > 255) {
            $errors[] = 'L’adresse doit contenir entre 5 et 255 caractères.';
        }
        if (mb_strlen($old['city']) < 2 || mb_strlen($old['city']) > 100) {
            $errors[] = 'La ville doit contenir entre 2 et 100 caractères.';
        }

        $price = filter_var(
            $old['price_per_night'],
            FILTER_VALIDATE_FLOAT
        );
        $rooms = filter_var($old['rooms'], FILTER_VALIDATE_INT);
        $capacity = filter_var($old['max_capacity'], FILTER_VALIDATE_INT);

        if (
            $price === false ||
            !is_finite((float) $price) ||
            $price <= 0 ||
            $price > 99999999.99
        ) {
            $errors[] = 'Le prix par nuit doit être compris entre 0 et 99 999 999,99.';
        }
        if ($rooms === false || $rooms < 1) {
            $errors[] = 'Le nombre de chambres doit être supérieur ou égal à 1.';
        }
        if ($capacity === false || $capacity < 1) {
            $errors[] = 'La capacité doit être supérieure ou égale à 1 personne.';
        }

        $data = [];
        if (empty($errors)) {
            $data = [
                'title' => $old['title'],
                'description' => $old['description'],
                'address' => $old['address'],
                'city' => $old['city'],
                'price_per_night' => number_format(
                    (float) $price,
                    2,
                    '.',
                    ''
                ),
                'rooms' => (int) $rooms,
                'max_capacity' => (int) $capacity
            ];
        }

        return [
            'old' => $old,
            'errors' => $errors,
            'data' => $data
        ];
    }

    /**
     * Afficher les appartements du propriétaire.
     */
    public function index(): void
    {
        $ownerId = $this->checkOwner();

        $search = $_GET['search'] ?? '';
        if (!is_string($search)) {
            setFlash('warning', 'Le terme de recherche est invalide.');
            $search = '';
        }
        $search = trim($search);
        if (mb_strlen($search) > 100) {
            setFlash('warning', 'La recherche est limitée à 100 caractères.');
            $search = mb_substr($search, 0, 100);
        }

        $statusFilter = $_GET['status'] ?? 'all';
        if (
            !is_string($statusFilter) ||
            !in_array($statusFilter, ['all', 'pending', 'approved', 'rejected'], true)
        ) {
            setFlash('warning', 'Le filtre de statut est invalide.');
            $statusFilter = 'all';
        }

        $activationFilter = $_GET['activation'] ?? 'all';
        if (
            !is_string($activationFilter) ||
            !in_array($activationFilter, ['all', 'active', 'inactive'], true)
        ) {
            setFlash('warning', 'Le filtre d’activation est invalide.');
            $activationFilter = 'all';
        }

        $pageInput = $_GET['p'] ?? '1';
        $pageNumber = is_string($pageInput)
            ? filter_var($pageInput, FILTER_VALIDATE_INT)
            : false;
        if ($pageNumber === false || $pageNumber < 1) {
            setFlash('warning', 'Le numéro de page est invalide.');
            $pageNumber = 1;
        }

        $perPage = 9;
        $totalApartments = $this->apartmentModel->countOwnerListings(
            $ownerId,
            $search,
            $statusFilter,
            $activationFilter
        );
        $totalPages = max(1, (int) ceil($totalApartments / $perPage));

        if ($pageNumber > $totalPages) {
            setFlash('info', 'Cette page n’existe plus ; la dernière page est affichée.');
            $pageNumber = $totalPages;
        }

        $apartments = $this->apartmentModel->getOwnerListingsPage(
            $ownerId,
            $search,
            $statusFilter,
            $activationFilter,
            $perPage,
            ($pageNumber - 1) * $perPage
        );
        $hasFilters = $search !== '' ||
            $statusFilter !== 'all' ||
            $activationFilter !== 'all';

        $pageTitle = 'Mes appartements - ImmoLoc';

        require_once __DIR__ . '/../views/owner/apartments/index.php';
    }

    /**
     * Afficher les indicateurs du propriétaire.
     */
    public function dashboard(): void
    {
        $ownerId = $this->checkOwner();
        $stats = $this->apartmentModel->getOwnerStats($ownerId);
        $paidRevenue = $this->reservationPaymentModel->getOwnerPaidRevenue($ownerId);
        $pageTitle = 'Tableau de bord propriétaire - ImmoLoc';

        require_once __DIR__ . '/../views/owner/dashboard.php';
    }

    /**
     * Afficher et traiter le formulaire d'ajout d'un appartement.
     */
    public function create(): void
    {
        $this->checkOwner();

        $errors = [];
        $old = [
            'title' => '',
            'description' => '',
            'address' => '',
            'city' => '',
            'price_per_night' => '',
            'rooms' => '1',
            'max_capacity' => '1'
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            }

            $validation = $this->validateApartmentInput($_POST);
            $old = $validation['old'];
            $errors = array_merge($errors, $validation['errors']);

            if (empty($errors)) {
                try {
                    $this->apartmentModel->create(
                        (int) $_SESSION['user_id'],
                        $validation['data']
                    );

                    setFlash(
                        'success',
                        'Appartement ajouté avec succès. Il est en attente de validation.'
                    );
                    header(
                        'Location: ' .
                        BASE_URL .
                        '/index.php?page=owner-apartments'
                    );
                    exit;
                } catch (PDOException $exception) {
                    error_log(
                        'Erreur lors de l’ajout d’un appartement : ' .
                        $exception->getMessage()
                    );
                    $errors[] = 'Une erreur est survenue lors de l’enregistrement.';
                }
            }
        }

        $pageTitle = 'Ajouter un appartement - ImmoLoc';
        require_once __DIR__ . '/../views/owner/apartments/create.php';
    }

    /**
     * Afficher et traiter la modification d'un appartement du propriétaire.
     */
    public function edit(): void
    {
        $ownerId = $this->checkOwner();
        $apartmentId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($apartmentId === false || $apartmentId < 1) {
            setFlash('warning', 'Appartement introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        $apartment = $this->apartmentModel->getByIdForOwner(
            $apartmentId,
            $ownerId
        );

        if (!$apartment) {
            setFlash('warning', 'Appartement introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        $old = [
            'title' => $apartment['title'],
            'description' => $apartment['description'],
            'address' => $apartment['address'],
            'city' => $apartment['city'],
            'price_per_night' => (string) $apartment['price_per_night'],
            'rooms' => (string) $apartment['rooms'],
            'max_capacity' => (string) $apartment['max_capacity']
        ];
        $photos = $this->apartmentModel->getPhotosForOwner(
            $apartmentId,
            $ownerId
        );
        $maxPhotos = self::MAX_PHOTOS;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            }

            $validation = $this->validateApartmentInput($_POST);
            $old = $validation['old'];
            $errors = array_merge($errors, $validation['errors']);

            if (empty($errors)) {
                try {
                    if ($this->apartmentModel->update(
                        $apartmentId,
                        $ownerId,
                        $validation['data']
                    )) {
                        $message = (string) $apartment['status'] === 'approved'
                            ? 'Appartement modifié. Il doit être validé à nouveau avant publication.'
                            : 'Appartement modifié avec succès.';
                        setFlash('success', $message);
                        header(
                            'Location: ' .
                            BASE_URL .
                            '/index.php?page=owner-apartments'
                        );
                        exit;
                    }

                    $errors[] = 'L’appartement n’a pas pu être modifié.';
                } catch (PDOException $exception) {
                    error_log(
                        'Erreur lors de la modification d’un appartement : ' .
                        $exception->getMessage()
                    );
                    $errors[] = 'Une erreur est survenue lors de l’enregistrement.';
                }
            }
        }

        $pageTitle = 'Modifier un appartement - ImmoLoc';
        require_once __DIR__ . '/../views/owner/apartments/edit.php';
    }

    /**
     * Valider les fichiers envoyés sans faire confiance à leur nom ni extension.
     */
    private function validatePhotoUploads(?array $files): array
    {
        if (
            !$files ||
            !is_array($files['name'] ?? null) ||
            !is_array($files['tmp_name'] ?? null) ||
            !is_array($files['error'] ?? null) ||
            !is_array($files['size'] ?? null)
        ) {
            return [
                'files' => [],
                'errors' => ['Sélectionnez au moins une photo valide.']
            ];
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $uploads = [];
        $errors = [];

        foreach ($files['error'] as $index => $errorCode) {
            if ($errorCode === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($errorCode !== UPLOAD_ERR_OK) {
                $errors[] = $errorCode === UPLOAD_ERR_INI_SIZE
                    || $errorCode === UPLOAD_ERR_FORM_SIZE
                    ? 'Une photo dépasse la limite de téléversement du serveur.'
                    : 'Une photo n’a pas pu être téléversée correctement.';
                continue;
            }

            $temporaryPath = $files['tmp_name'][$index] ?? null;
            $reportedSize = $files['size'][$index] ?? null;

            if (
                !is_string($temporaryPath) ||
                !is_uploaded_file($temporaryPath) ||
                !is_int($reportedSize)
            ) {
                $errors[] = 'Un fichier téléversé est invalide.';
                continue;
            }

            $actualSize = filesize($temporaryPath);
            if (
                $actualSize === false ||
                $actualSize < 1 ||
                $actualSize > self::MAX_PHOTO_BYTES
            ) {
                $errors[] = 'Chaque photo doit peser au maximum 5 Mo.';
                continue;
            }
            if ($reportedSize !== $actualSize) {
                $errors[] = 'La taille d’une photo n’a pas pu être vérifiée.';
                continue;
            }

            $mimeType = $fileInfo->file($temporaryPath);
            if (!is_string($mimeType) || !isset($allowedTypes[$mimeType])) {
                $errors[] = 'Formats acceptés : JPG, PNG et WebP.';
                continue;
            }

            $imageInfo = @getimagesize($temporaryPath);
            if (
                $imageInfo === false ||
                ($imageInfo['mime'] ?? null) !== $mimeType
            ) {
                $errors[] = 'Un fichier ne contient pas une image valide.';
                continue;
            }

            $uploads[] = [
                'temporary_path' => $temporaryPath,
                'extension' => $allowedTypes[$mimeType]
            ];
        }

        if (empty($uploads) && empty($errors)) {
            $errors[] = 'Sélectionnez au moins une photo.';
        }

        if (count($uploads) > self::MAX_PHOTOS) {
            $errors[] = 'Vous pouvez téléverser au maximum ' .
                self::MAX_PHOTOS .
                ' photos à la fois.';
        }

        return [
            'files' => $uploads,
            'errors' => $errors
        ];
    }

    private function redirectToApartmentEdit(int $apartmentId): void
    {
        header(
            'Location: ' .
            BASE_URL .
            '/index.php?page=owner-apartment-edit&id=' .
            $apartmentId
        );
        exit;
    }

    private function getPostMaxSizeBytes(): int
    {
        $setting = trim((string) ini_get('post_max_size'));
        if ($setting === '' || $setting === '0') {
            return PHP_INT_MAX;
        }

        $unit = strtolower(substr($setting, -1));
        $value = (float) $setting;
        if ($value <= 0) {
            return PHP_INT_MAX;
        }

        $multiplier = match ($unit) {
            'g' => 1024 * 1024 * 1024,
            'm' => 1024 * 1024,
            'k' => 1024,
            default => 1
        };

        return (int) ($value * $multiplier);
    }

    private function cleanupStoredPhotos(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_file($path) && !unlink($path)) {
                error_log('Impossible de nettoyer un fichier photo temporaire.');
            }
        }
    }

    /**
     * Ajouter plusieurs photos à un appartement appartenant au propriétaire.
     */
    public function uploadPhotos(): void
    {
        $ownerId = $this->checkOwner();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $contentLength = filter_var(
            $_SERVER['CONTENT_LENGTH'] ?? 0,
            FILTER_VALIDATE_INT
        );
        if (
            empty($_POST) &&
            empty($_FILES) &&
            $contentLength !== false &&
            $contentLength > $this->getPostMaxSizeBytes()
        ) {
            setFlash(
                'warning',
                'Cet envoi dépasse la limite du serveur. Envoyez les photos en plusieurs fois.'
            );
            $requestedApartmentId = filter_var(
                $_GET['id'] ?? null,
                FILTER_VALIDATE_INT
            );
            if ($requestedApartmentId !== false && $requestedApartmentId > 0) {
                $this->redirectToApartmentEdit($requestedApartmentId);
            }
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        $apartmentId = filter_var(
            $_POST['apartment_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $csrfToken = $_POST['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !verifyCsrfToken($csrfToken)) {
            setFlash('danger', 'Jeton de sécurité invalide. Veuillez réessayer.');
            if ($apartmentId !== false && $apartmentId > 0) {
                $this->redirectToApartmentEdit($apartmentId);
            }
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        if ($apartmentId === false || $apartmentId < 1) {
            setFlash('warning', 'Appartement introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        if (!$this->apartmentModel->getByIdForOwner($apartmentId, $ownerId)) {
            setFlash('warning', 'Appartement introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        $validation = $this->validatePhotoUploads($_FILES['photos'] ?? null);
        if (!empty($validation['errors'])) {
            setFlash('danger', implode(' ', $validation['errors']));
            $this->redirectToApartmentEdit($apartmentId);
        }

        $uploadDirectory = dirname(__DIR__, 2) .
            DIRECTORY_SEPARATOR . 'public' .
            DIRECTORY_SEPARATOR . 'uploads' .
            DIRECTORY_SEPARATOR . 'apartments';

        if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
            error_log('Le dossier de téléversement des appartements est indisponible.');
            setFlash('danger', 'Le stockage des photos est indisponible.');
            $this->redirectToApartmentEdit($apartmentId);
        }

        $preparedUploads = [];
        foreach ($validation['files'] as $upload) {
            do {
                $filename = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
                $targetPath = $uploadDirectory .
                    DIRECTORY_SEPARATOR . $filename;
            } while (file_exists($targetPath));

            $preparedUploads[] = [
                'temporary_path' => $upload['temporary_path'],
                'file_path' => 'uploads/apartments/' . $filename,
                'target_path' => $targetPath
            ];
        }

        $storedPaths = [];

        try {
            $this->db->beginTransaction();

            if (!$this->apartmentModel->lockForOwner($apartmentId, $ownerId)) {
                $this->db->rollBack();
                setFlash('warning', 'Appartement introuvable.');
                $this->redirectToApartmentEdit($apartmentId);
            }

            $existingCount = $this->apartmentModel->countPhotosForOwner(
                $apartmentId,
                $ownerId
            );
            if ($existingCount + count($preparedUploads) > self::MAX_PHOTOS) {
                $this->db->rollBack();
                setFlash(
                    'warning',
                    'Un appartement peut contenir au maximum ' .
                    self::MAX_PHOTOS .
                    ' photos.'
                );
                $this->redirectToApartmentEdit($apartmentId);
            }

            $failure = null;
            foreach ($preparedUploads as $index => $upload) {
                if (!move_uploaded_file(
                    $upload['temporary_path'],
                    $upload['target_path']
                )) {
                    $failure = 'Une photo n’a pas pu être enregistrée.';
                    break;
                }

                $storedPaths[] = $upload['target_path'];
                $isCover = $existingCount === 0 && $index === 0;

                if (!$this->apartmentModel->addPhotoForOwner(
                    $apartmentId,
                    $ownerId,
                    $upload['file_path'],
                    $isCover
                )) {
                    $failure = 'Une photo n’a pas pu être associée à l’appartement.';
                    break;
                }
            }

            if ($failure !== null) {
                $this->db->rollBack();
                $this->cleanupStoredPhotos($storedPaths);
                setFlash('danger', $failure);
                $this->redirectToApartmentEdit($apartmentId);
            }

            $this->db->commit();
            setFlash('success', 'Les photos ont été ajoutées avec succès.');
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->cleanupStoredPhotos($storedPaths);
            error_log(
                'Erreur lors de l’ajout de photos : ' .
                $exception->getMessage()
            );
            setFlash('danger', 'Une erreur est survenue pendant l’enregistrement des photos.');
        }

        $this->redirectToApartmentEdit($apartmentId);
    }

    /**
     * Supprimer une photo de l'appartement du propriétaire.
     */
    public function deletePhoto(): void
    {
        $ownerId = $this->checkOwner();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $csrfToken = $_POST['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !verifyCsrfToken($csrfToken)) {
            setFlash('danger', 'Jeton de sécurité invalide. Veuillez réessayer.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        $apartmentId = filter_var(
            $_POST['apartment_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $photoId = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);

        if (
            $apartmentId === false ||
            $apartmentId < 1 ||
            $photoId === false ||
            $photoId < 1
        ) {
            setFlash('warning', 'Photo introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        $apartment = $this->apartmentModel->getByIdForOwner(
            $apartmentId,
            $ownerId
        );
        if (!$apartment) {
            setFlash('warning', 'Appartement introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        try {
            $this->db->beginTransaction();
            if (!$this->apartmentModel->lockForOwner($apartmentId, $ownerId)) {
                $this->db->rollBack();
                setFlash('warning', 'Appartement introuvable.');
                $this->redirectToApartmentEdit($apartmentId);
            }

            $filePath = $this->apartmentModel->deletePhotoForOwner(
                $photoId,
                $apartmentId,
                $ownerId
            );

            if ($filePath === false) {
                $this->db->rollBack();
                setFlash('warning', 'Photo introuvable.');
                $this->redirectToApartmentEdit($apartmentId);
            }

            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log(
                'Erreur lors de la suppression d’une photo : ' .
                $exception->getMessage()
            );
            setFlash('danger', 'Une erreur est survenue pendant la suppression.');
            $this->redirectToApartmentEdit($apartmentId);
        }

        if (!preg_match(
            '~\Auploads/apartments/([a-f0-9]{32}\.(?:jpg|png|webp))\z~D',
            $filePath,
            $matches
        )) {
            error_log('Chemin de photo refusé pendant la suppression.');
            setFlash('danger', 'La photo est retirée de l’annonce, mais son fichier n’a pas pu être nettoyé.');
            $this->redirectToApartmentEdit($apartmentId);
        }

        $absolutePath = dirname(__DIR__, 2) .
            DIRECTORY_SEPARATOR . 'public' .
            DIRECTORY_SEPARATOR . 'uploads' .
            DIRECTORY_SEPARATOR . 'apartments' .
            DIRECTORY_SEPARATOR . $matches[1];

        if (is_file($absolutePath) && !unlink($absolutePath)) {
            error_log('Impossible de supprimer le fichier photo de l’appartement.');
            setFlash(
                'warning',
                'La photo a été retirée de l’annonce, mais le fichier n’a pas pu être supprimé.'
            );
        } else {
            setFlash('success', 'La photo a été supprimée.');
        }

        $this->redirectToApartmentEdit($apartmentId);
    }

    /**
     * Désactiver l'annonce sans supprimer l'appartement ni son historique.
     */
    public function deactivate(): void
    {
        $this->changeActiveStatus(false);
    }

    /**
     * Réactiver l'annonce sans modifier son statut administratif.
     */
    public function reactivate(): void
    {
        $this->changeActiveStatus(true);
    }

    private function changeActiveStatus(bool $active): void
    {
        $ownerId = $this->checkOwner();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $csrfToken = $_POST['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !verifyCsrfToken($csrfToken)) {
            setFlash('danger', 'Jeton de sécurité invalide. Veuillez réessayer.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        $apartmentId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if ($apartmentId === false || $apartmentId < 1) {
            setFlash('warning', 'Appartement introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        $apartment = $this->apartmentModel->getByIdForOwner(
            $apartmentId,
            $ownerId
        );
        if (!$apartment) {
            setFlash('warning', 'Appartement introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        if ((int) $apartment['is_active'] === (int) $active) {
            setFlash(
                'info',
                $active
                    ? 'Cette annonce est déjà activée.'
                    : 'Cette annonce est déjà désactivée.'
            );
            header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
            exit;
        }

        try {
            $updated = $active
                ? $this->apartmentModel->reactivate($apartmentId, $ownerId)
                : $this->apartmentModel->deactivate($apartmentId, $ownerId);

            if ($updated) {
                setFlash(
                    'success',
                    $active
                        ? 'Appartement réactivé. Son statut de validation reste inchangé.'
                        : 'Appartement désactivé. Son historique est conservé.'
                );
            } else {
                setFlash(
                    'warning',
                    'L’état de l’appartement a changé. Actualisez la liste et réessayez.'
                );
            }
        } catch (PDOException $exception) {
            error_log(
                'Erreur lors du changement d’état d’un appartement : ' .
                $exception->getMessage()
            );
            setFlash('danger', 'Une erreur est survenue. Veuillez réessayer.');
        }

        header('Location: ' . BASE_URL . '/index.php?page=owner-apartments');
        exit;
    }
}
