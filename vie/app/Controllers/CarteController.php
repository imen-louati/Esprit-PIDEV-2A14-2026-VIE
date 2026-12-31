<?php

namespace App\Controllers;

use App\Core\PointScore;
use App\Core\Security;
use App\Models\ShopModel;

/**
 * Carte des points de vente (espace patient) : filtre par produit, point de vente le plus
 * proche, commande d'une unité. Les endpoints JSON sont appelés par assets/js/carte.js.
 */
class CarteController extends Controller
{
    protected string $page = 'carte';
    protected string $title = 'Points de vente | VIE';
    protected array $allowedRoles = ['patient'];

    private ShopModel $shop;

    public function __construct()
    {
        parent::__construct();
        $this->shop = new ShopModel($this->db);
    }

    public function index(): void
    {
        $this->render('carte', ['profiles' => PointScore::PROFILES], 'carte-scripts', ['assets/vendor/leaflet/leaflet.css']);
    }

    public function products(): void
    {
        $this->json($this->shop->catalogue());
    }

    public function points(): void
    {
        $lat = $this->coordinate('lat', 90);
        $lng = $this->coordinate('lng', 180);
        if ($lat === null || $lng === null) {
            $lat = $lng = null;
        }
        $this->json($this->shop->chercherPoints((int) $this->get('id_alim'), $lat, $lng, $this->get('en_stock') !== ''));
    }

    public function nearest(): void
    {
        $lat = $this->coordinate('lat', 90);
        $lng = $this->coordinate('lng', 180);
        if ($lat === null || $lng === null) {
            $this->json(['error' => 'lat et lng (numériques) obligatoires.'], 400);
        }
        $liste = $this->shop->chercherPoints((int) $this->get('id_alim'), $lat, $lng, $this->get('en_stock') !== '', 1);
        $this->json($liste[0] ?? null);
    }

    /** Meilleur point de vente (score prix / distance / stock) pour un produit, depuis la position du patient. */
    public function best(): void
    {
        $idAlim = (int) $this->get('id_alim');
        $lat = $this->coordinate('lat', 90);
        $lng = $this->coordinate('lng', 180);
        $profile = $this->get('profil') === '' ? 'equilibre' : $this->get('profil');

        if ($idAlim <= 0) {
            $this->json(['error' => 'Choisissez d\'abord un produit.'], 400);
        }
        if ($lat === null || $lng === null) {
            $this->json(['error' => 'lat et lng (numériques) obligatoires.'], 400);
        }
        if (!isset(PointScore::PROFILES[$profile])) {
            $this->json(['error' => 'Profil inconnu.'], 400);
        }

        $ranking = PointScore::rank($this->shop->chercherPoints($idAlim, $lat, $lng, true), $profile);
        $this->json([
            'profil' => $profile,
            'candidats' => count($ranking),
            'best' => $ranking[0] ?? null,
            'ranking' => array_slice($ranking, 0, 5),
        ]);
    }

    public function order(): void
    {
        if (!Security::isPost()) {
            $this->json(['error' => 'Méthode non autorisée.'], 405);
        }
        if (!$this->csrfValid()) {
            $this->json(['error' => 'Jeton de sécurité invalide. Rechargez la page.'], 403);
        }

        $idAlim = (int) $this->post('id_alim');
        $idPv = (int) $this->post('id_pv');
        if ($idAlim <= 0 || $idPv <= 0) {
            $this->json(['error' => 'id_alim et id_pv obligatoires.'], 400);
        }

        try {
            // le patient est celui de la session : un id_patient envoyé par le navigateur est ignoré
            $result = $this->shop->commander($this->user->getId(), $idAlim, $idPv);
        } catch (\PDOException $e) {
            error_log('Commande impossible : ' . $e->getMessage());
            $this->json(['error' => 'Erreur de base de données, réessayez.'], 500);
        }

        if (!$result['ok']) {
            $this->json(['error' => $result['error']], $result['code']);
        }
        $this->json(['success' => true, 'id_commande' => $result['id_commande'], 'stock_restant' => $result['stock_restant']], 201);
    }

    /** Lit un paramètre GET numérique compris dans [-$max, $max], sinon null. */
    private function coordinate(string $key, int $max): ?float
    {
        $value = $this->get($key);
        if ($value === '' || !is_numeric($value) || abs((float) $value) > $max) {
            return null;
        }
        return (float) $value;
    }
}
