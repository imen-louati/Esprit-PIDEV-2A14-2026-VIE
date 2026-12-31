<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Models\ShopModel;

class AlimentationController extends Controller
{
    protected string $page = 'alimentation';
    protected string $title = 'Alimentation | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private ShopModel $shop;

    public function __construct()
    {
        parent::__construct();
        $this->shop = new ShopModel($this->db);
    }

    public function index(): void
    {
        $form = ['id_alim' => 0, 'id_patient' => 0, 'regime' => ''];
        $id = (int) $this->get('id');
        if ($id > 0) {
            $existing = $this->shop->alimentation($id);
            if ($existing === null) {
                Flash::set('error', 'Cette alimentation n\'existe pas.');
                $this->redirect('alimentation');
            }
            $form = $existing;
        }
        $this->show($form, []);
    }

    public function save(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('alimentation');
        }

        $form = [
            'id_alim' => (int) $this->post('id_alim'),
            'id_patient' => (int) $this->post('id_patient'),
            'regime' => $this->post('regime'),
        ];

        $errors = [];
        $len = mb_strlen($form['regime']);
        if ($len < 2 || $len > 255) {
            $errors['regime'] = 'Le régime doit contenir entre 2 et 255 caractères.';
        }
        if ($form['id_patient'] <= 0 || !$this->shop->patientExists($form['id_patient'])) {
            $errors['id_patient'] = 'Choisissez un patient.';
        }
        if ($form['id_alim'] > 0 && $this->shop->alimentation($form['id_alim']) === null) {
            Flash::set('error', 'Cette alimentation n\'existe plus.');
            $this->redirect('alimentation');
        }
        if ($errors !== []) {
            $this->show($form, $errors);
            return;
        }

        if ($form['id_alim'] > 0) {
            $this->shop->updateAlimentation($form['id_alim'], $form['id_patient'], $form['regime']);
            Flash::set('success', 'Alimentation modifiée.');
        } else {
            $this->shop->createAlimentation($form['id_patient'], $form['regime']);
            Flash::set('success', 'Alimentation ajoutée.');
        }
        $this->redirect('alimentation');
    }

    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('alimentation');
        }
        $ok = $this->shop->deleteAlimentation((int) $this->post('id_alim'));
        Flash::set($ok ? 'success' : 'error', $ok ? 'Alimentation supprimée (ses prix et stocks aussi).' : 'Alimentation introuvable.');
        $this->redirect('alimentation');
    }

    private function show(array $form, array $errors): void
    {
        $this->render('alimentation', [
            'rows' => $this->shop->alimentations(),
            'patients' => $this->shop->patients(),
            'form' => $form,
            'errors' => $errors,
        ]);
    }
}
