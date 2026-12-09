<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Models\ShopModel;

class StockController extends Controller
{
    protected string $page = 'stocks';
    protected string $title = 'Prix et stocks | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private ShopModel $shop;

    public function __construct()
    {
        parent::__construct();
        $this->shop = new ShopModel($this->db);
    }

    public function index(): void
    {
        $form = ['id_alim' => 0, 'id_pv' => 0, 'prix' => '', 'stock' => '0'];
        $idAlim = (int) $this->get('id_alim');
        $idPv = (int) $this->get('id_pv');
        if ($idAlim > 0 && $idPv > 0) {
            $existing = $this->shop->liaison($idAlim, $idPv);
            if ($existing === null) {
                Flash::set('error', 'Cette liaison n\'existe pas.');
                $this->redirect('stocks');
            }
            $form = [
                'id_alim' => (int) $existing['id_alim'],
                'id_pv' => (int) $existing['id_pv'],
                'prix' => (string) $existing['prix'],
                'stock' => (string) $existing['stock'],
            ];
        }
        $this->show($form, [], $idAlim > 0 && $idPv > 0);
    }

    public function save(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('stocks');
        }

        $form = [
            'id_alim' => (int) $this->post('id_alim'),
            'id_pv' => (int) $this->post('id_pv'),
            'prix' => str_replace(',', '.', $this->post('prix')),
            'stock' => $this->post('stock'),
        ];

        $errors = [];
        if ($form['id_alim'] <= 0 || $this->shop->alimentation($form['id_alim']) === null) {
            $errors['id_alim'] = 'Choisissez une alimentation.';
        }
        if ($form['id_pv'] <= 0 || $this->shop->pointVente($form['id_pv']) === null) {
            $errors['id_pv'] = 'Choisissez un point de vente.';
        }
        if (!is_numeric($form['prix']) || (float) $form['prix'] < 0 || (float) $form['prix'] > 9999999.999) {
            $errors['prix'] = 'Prix invalide (nombre positif ou nul).';
        }
        if (!ctype_digit($form['stock']) || strlen($form['stock']) > 9) {
            $errors['stock'] = 'Le stock doit être un entier positif ou nul.';
        }
        if ($errors !== []) {
            $this->show($form, $errors);
            return;
        }

        $this->shop->saveLiaison($form['id_alim'], $form['id_pv'], round((float) $form['prix'], 3), (int) $form['stock']);
        Flash::set('success', 'Prix et stock enregistrés.');
        $this->redirect('stocks');
    }

    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('stocks');
        }
        $ok = $this->shop->deleteLiaison((int) $this->post('id_alim'), (int) $this->post('id_pv'));
        Flash::set($ok ? 'success' : 'error', $ok ? 'Liaison supprimée.' : 'Liaison introuvable.');
        $this->redirect('stocks');
    }

    private function show(array $form, array $errors, bool $isEdit = false): void
    {
        $this->render('stocks', [
            'rows' => $this->shop->liaisons(),
            'alimentations' => $this->shop->alimentations(),
            'points' => $this->shop->pointsVente(),
            'form' => $form,
            'errors' => $errors,
            'isEdit' => $isEdit,
        ]);
    }
}
