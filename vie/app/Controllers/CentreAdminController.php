<?php
namespace App\Controllers;

use App\Core\Flash;
use App\Models\CentreModel;

class CentreAdminController extends Controller
{
    protected string $page = 'centres-admin';
    protected string $title = 'Gestion des centres | VIE';
    protected array $allowedRoles = ['admin'];

    public function index(): void
    {
        $m = new CentreModel($this->db);
        $centres = $m->search();
        $equipements = $m->equipements();
        $this->render('centres-admin', [
            'centres' => $centres,
            'equipements' => $equipements,
            'etats' => CentreModel::ETATS,
            'editC' => array_column($centres, null, 'id_centre')[(int) $this->get('centre')] ?? null,
            'editE' => array_column($equipements, null, 'id_equip')[(int) $this->get('equip')] ?? null,
        ]);
    }

    public function save(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('centres-admin');
        }
        $m = new CentreModel($this->db);
        $type = $this->post('type');
        $id = (int) $this->post('id');
        $nom = $this->post('nom');
        try {
            if ($this->post('do') === 'delete') {
                $m->delete($type, $id);
            } elseif (mb_strlen($nom) < 3 || mb_strlen($nom) > 100) {
                throw new \InvalidArgumentException('Le nom doit contenir 3 à 100 caractères.');
            } elseif ($type === 'centre') {
                $ville = $this->post('ville');
                if (!preg_match('/^[\p{L}\s\'-]{2,100}$/u', $ville)) {
                    throw new \InvalidArgumentException('La ville doit contenir au moins 2 lettres, sans chiffres.');
                }
                $m->saveCentre($id, ['nom' => $nom, 'ville' => $ville]);
            } else {
                $d = ['id_centre' => (int) $this->post('id_centre'), 'nom' => $nom, 'etat' => $this->post('etat')];
                if ($d['id_centre'] < 1 || !in_array($d['etat'], CentreModel::ETATS, true)) {
                    throw new \InvalidArgumentException('Choisissez un centre et un état.');
                }
                $m->saveEquipement($id, $d);
            }
            Flash::set('success', 'Modification enregistrée.');
        } catch (\InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        } catch (\PDOException $e) {
            Flash::set('error', 'Opération impossible : nom déjà utilisé ou centre contenant des équipements.');
        }
        $this->redirect('centres-admin');
    }
}
