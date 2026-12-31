<?php
namespace App\Controllers;

use App\Core\Flash;
use App\Models\CentreModel;

class CentresController extends Controller
{
    protected string $page = 'centres';
    protected string $title = 'Centres | VIE';
    protected array $allowedRoles = ['patient', 'proche', 'medecin', 'admin'];

    public function index(): void
    {
        $m = new CentreModel($this->db);
        $f = ['q' => mb_substr($this->get('q'), 0, 100), 'ville' => $this->get('ville'), 'tri' => $this->get('tri')];
        $this->render('centres', [
            'f' => $f,
            'villes' => $m->villes(),
            'centres' => $m->search($f['q'], $f['ville'], $f['tri']),
            'reco' => $m->recommend($f['ville']),
            'equipements' => $m->equipements(),
            'avis' => $m->avis(),
            'reservations' => $m->reservations($this->user->getId(), $this->user->getRole() === 'admin'),
        ]);
    }

    public function save(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('centres');
        }
        $m = new CentreModel($this->db);
        $do = $this->post('do');
        $uid = $this->user->getId();
        $role = $this->user->getRole();
        $peutPublier = in_array($role, ['patient', 'proche'], true);
        try {
            if ($do === 'annuler' || $do === 'supprimer-avis') {
                $m->remove($do === 'annuler' ? 'reservation' : 'avis', (int) $this->post('id'), $uid, $role === 'admin');
                Flash::set('success', 'Suppression effectuée.');
            } elseif (!$peutPublier) {
                Flash::set('error', 'Action réservée aux patients et aux proches.');
            } elseif ($do === 'reserver') {
                $date = $this->post('date_res');
                $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+60 days'))) {
                    Flash::set('error', 'Choisissez une date entre aujourd’hui et dans 60 jours.');
                } elseif ($m->reserver((int) $this->post('id_equip'), $uid, $date)) {
                    Flash::set('success', 'Réservation confirmée.');
                } else {
                    Flash::set('error', 'Cet équipement n’est pas disponible.');
                }
            } elseif ($do === 'avis') {
                $note = (int) $this->post('note');
                $texte = $this->post('commentaire');
                if ($note < 1 || $note > 5 || mb_strlen($texte) < 3 || mb_strlen($texte) > 500) {
                    Flash::set('error', 'Note de 1 à 5 et commentaire de 3 à 500 caractères.');
                } else {
                    $m->saveAvis((int) $this->post('id_centre'), $uid, $note, $texte);
                    Flash::set('success', 'Avis enregistré.');
                }
            }
        } catch (\PDOException $e) {
            Flash::set('error', 'Opération impossible : cet équipement est peut-être déjà réservé à cette date.');
        }
        $this->redirect('centres');
    }
}
