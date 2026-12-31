<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Models\ShopModel;

class PointVenteController extends Controller
{
    protected string $page = 'points-vente';
    protected string $title = 'Points de vente | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private ShopModel $shop;

    public function __construct()
    {
        parent::__construct();
        $this->shop = new ShopModel($this->db);
    }

    public function index(): void
    {
        $form = ['id_pv' => 0, 'nom' => '', 'ville' => '', 'adresse' => '', 'latitude' => '', 'longitude' => ''];
        $id = (int) $this->get('id');
        if ($id > 0) {
            $existing = $this->shop->pointVente($id);
            if ($existing === null) {
                Flash::set('error', 'Ce point de vente n\'existe pas.');
                $this->redirect('points-vente');
            }
            $form = array_map(static fn($v) => (string) ($v ?? ''), $existing);
            $form['id_pv'] = (int) $existing['id_pv'];
        }
        $this->show($form, []);
    }

    public function save(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('points-vente');
        }

        $form = [
            'id_pv' => (int) $this->post('id_pv'),
            'nom' => $this->post('nom'),
            'ville' => $this->post('ville'),
            'adresse' => $this->post('adresse'),
            'latitude' => str_replace(',', '.', $this->post('latitude')),
            'longitude' => str_replace(',', '.', $this->post('longitude')),
        ];

        $errors = [];
        if (mb_strlen($form['nom']) < 2 || mb_strlen($form['nom']) > 150) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 150 caractères.';
        }
        if (mb_strlen($form['ville']) < 2 || mb_strlen($form['ville']) > 100) {
            $errors['ville'] = 'La ville doit contenir entre 2 et 100 caractères.';
        }
        if (mb_strlen($form['adresse']) > 255) {
            $errors['adresse'] = '255 caractères maximum.';
        }

        $hasLat = $form['latitude'] !== '';
        $hasLng = $form['longitude'] !== '';
        if ($hasLat && (!is_numeric($form['latitude']) || (float) $form['latitude'] < -90 || (float) $form['latitude'] > 90)) {
            $errors['latitude'] = 'Latitude invalide (entre -90 et 90).';
        }
        if ($hasLng && (!is_numeric($form['longitude']) || (float) $form['longitude'] < -180 || (float) $form['longitude'] > 180)) {
            $errors['longitude'] = 'Longitude invalide (entre -180 et 180).';
        }
        if ($hasLat !== $hasLng) {
            $errors[$hasLat ? 'longitude' : 'latitude'] = 'Renseignez la latitude et la longitude, ou aucune des deux.';
        }

        if ($form['id_pv'] > 0 && $this->shop->pointVente($form['id_pv']) === null) {
            Flash::set('error', 'Ce point de vente n\'existe plus.');
            $this->redirect('points-vente');
        }
        if ($errors !== []) {
            $this->show($form, $errors);
            return;
        }

        $data = [
            'nom' => $form['nom'],
            'ville' => $form['ville'],
            'adresse' => $form['adresse'] === '' ? null : $form['adresse'],
            'latitude' => $hasLat ? (float) $form['latitude'] : null,
            'longitude' => $hasLng ? (float) $form['longitude'] : null,
        ];

        if ($form['id_pv'] > 0) {
            $this->shop->updatePointVente($form['id_pv'], $data);
            Flash::set('success', 'Point de vente modifié.');
        } else {
            $this->shop->createPointVente($data);
            Flash::set('success', 'Point de vente ajouté.');
        }
        $this->redirect('points-vente');
    }

    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('points-vente');
        }
        $ok = $this->shop->deletePointVente((int) $this->post('id_pv'));
        Flash::set($ok ? 'success' : 'error', $ok ? 'Point de vente supprimé (ses prix et stocks aussi).' : 'Point de vente introuvable.');
        $this->redirect('points-vente');
    }

    private function show(array $form, array $errors): void
    {
        $this->render('points-vente', [
            'rows' => $this->shop->pointsVente(),
            'form' => $form,
            'errors' => $errors,
        ]);
    }
}
