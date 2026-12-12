<?php

require_once __DIR__ . '/../models/ApartmentSearchModel.php';

class SearchController
{
    private ApartmentSearchModel $searchModel;

    public function __construct(PDO $db)
    {
        $this->searchModel = new ApartmentSearchModel($db);
    }

    /**
     * Page de recherche : lit les filtres dans l'adresse (GET),
     * les valide, puis demande les résultats au model.
     */
    public function index(): void
    {
        $errors = [];

        // 1. Lecture des filtres (texte brut, nettoyé des espaces)
        $city      = trim((string) ($_GET['city'] ?? ''));
        $priceRaw  = trim((string) ($_GET['price_max'] ?? ''));
        $arrival   = trim((string) ($_GET['arrival'] ?? ''));
        $departure = trim((string) ($_GET['departure'] ?? ''));
        $sort      = trim((string) ($_GET['sort'] ?? 'price_asc'));
        $sortOptions = ['price_asc', 'price_desc', 'newest'];
        if (!in_array($sort, $sortOptions, true)) {
            $sort = 'price_asc';
        }

        // 2. Validation du prix
        $priceMax = null;
        if ($priceRaw !== '') {
            if (!is_numeric($priceRaw) || (float) $priceRaw <= 0) {
                $errors[] = 'Le prix maximum doit être un nombre strictement positif.';
            } else {
                $priceMax = (float) $priceRaw;
            }
        }

        // 3. Validation des dates
        $arrivalDt   = null;
        $departureDt = null;

        if ($arrival !== '') {
            $arrivalDt = DateTime::createFromFormat('!Y-m-d', $arrival);
            if (!$arrivalDt || $arrivalDt->format('Y-m-d') !== $arrival) {
                $errors[]  = "La date d'arrivée n'est pas valide.";
                $arrivalDt = null;
            }
        }

        if ($departure !== '') {
            $departureDt = DateTime::createFromFormat('!Y-m-d', $departure);
            if (!$departureDt || $departureDt->format('Y-m-d') !== $departure) {
                $errors[]    = "La date de départ n'est pas valide.";
                $departureDt = null;
            }
        }

        if (($arrival !== '') xor ($departure !== '')) {
            $errors[] = 'Renseignez la date d\'arrivée ET la date de départ.';
        }

        if ($arrivalDt && $departureDt && $arrivalDt >= $departureDt) {
            $errors[] = "La date de départ doit être après la date d'arrivée.";
        }

        if ($arrivalDt && $arrivalDt < new DateTime('today')) {
            $errors[] = "La date d'arrivée ne peut pas être dans le passé.";
        }

        // 4. Résumé des filtres pour l'affichage
        $filtersApplied = [];
        if ($city !== '') {
            $filtersApplied[] = 'Ville : ' . $city;
        }
        if ($priceMax !== null) {
            $filtersApplied[] = 'Prix max : ' . $priceMax . ' DH';
        }
        if ($arrivalDt && $departureDt) {
            $filtersApplied[] = 'Du ' . $arrival . ' au ' . $departure;
        }

        // 5. Recherche : en cas d'erreur, on affiche tout, sans filtre
        if (!empty($errors)) {
            setFlash('danger', implode(' ', $errors));
            $filtersApplied = [];
            $results = $this->searchModel->search(null, null, null, null, $sort);
        } else {
            $results = $this->searchModel->search(
                $city !== '' ? $city : null,
                $priceMax,
                $arrival !== '' ? $arrival : null,
                $departure !== '' ? $departure : null,
                $sort
            );
        }

        // 6. Données pour la vue (valeurs du formulaire + liste des villes)
        $formValues = [
            'city'      => $city,
            'price_max' => $priceRaw,
            'arrival'   => $arrival,
            'departure' => $departure,
            'sort'      => $sort,
        ];
        $cities = $this->searchModel->getCities();

        $isHomePage = ($_GET['page'] ?? 'home') === 'home';
        $pageTitle = $isHomePage
            ? 'Accueil - Location d\'appartements'
            : 'Recherche d\'appartements - ImmoLoc';

        require_once __DIR__ . '/../views/client/search_results.php';
    }
        /**
     * Afficher la fiche d'un appartement (annonces 'approved' seulement).
     * L'identifiant est lu dans l'adresse : ?page=apartment-detail&id=...
     */
    public function show(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0) {
            setFlash('danger', 'Annonce introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=search');
            exit;
        }

        $apartment = $this->searchModel->findApprovedById($id);

        if ($apartment === null) {
            setFlash('danger', 'Annonce introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=search');
            exit;
        }

        $photos       = $this->searchModel->getPhotos($id);
        $reservations = $this->searchModel->getBookedPeriods($id);

        $pageTitle = $apartment['title'] . ' - Détails | ImmoLoc';

        require_once __DIR__ . '/../views/client/apartment_detail.php';
    }
}