<?php

namespace App\Controllers;

use App\Core\DistressAlertService;
use App\Core\Flash;
use App\Models\AlertModel;
use PDOException;

/**
 * Back-Office : signalements des commentaires et des blogs nécessitant un soutien.
 * Accès : administrateur (modérateur) et médecins habilités par lui. Un médecin non habilité reçoit un 403.
 */
class AlertController extends Controller
{
    protected string $page = 'alerts';
    protected string $title = 'Signalements | VIE';
    protected array $allowedRoles = ['admin', 'medecin'];

    private const PER_PAGE = 15;
    private const SCAN_LIMIT = 20;   // textes analysés par clic (l'API peut prendre quelques secondes)
    private const NOTE_MAX = 2000;

    private AlertModel $alerts;

    public function __construct()
    {
        parent::__construct();
        $this->alerts = new AlertModel();
        try {
            $allowed = $this->alerts->canAccess($this->user->getId(), $this->user->getRole());
            if ($allowed) {
                $this->alerts->countPending(); // vérifie que les tables existent
            }
        } catch (PDOException $e) {
            error_log('[VIE] Signalements : ' . $e->getMessage());
            Flash::set('error', 'Base à mettre à jour : importez database/module6_detection_soutien_blogs.sql (métier déjà installé) ou module6_detection_soutien.sql (première installation).');
            $this->redirectHome();
        }
        if (!$allowed) {
            $this->forbidden();
        }
    }

    // READ : file de priorité
    public function index(): void
    {
        $this->alerts->purgeOrphans();
        $niveau = $this->get('niveau');
        $statut = isset($_GET['statut']) ? $this->get('statut') : 'ouverts';
        $filters = [
            'q' => $this->get('q'),
            'niveau' => in_array($niveau, ['urgent', 'eleve', 'moyen'], true) ? $niveau : '',
            'statut' => $statut === 'ouverts' || isset(AlertModel::STATUTS[$statut]) ? $statut : '',
        ];

        $totalRows = $this->alerts->count($filters);
        $pages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $pageNumber = min(max(1, (int) $this->get('p')), $pages);

        $isAdmin = $this->user->getRole() === 'admin';
        $this->render('alerts', [
            'rows' => $this->alerts->search($filters, self::PER_PAGE, ($pageNumber - 1) * self::PER_PAGE),
            'filters' => $filters,
            'totalRows' => $totalRows,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'stats' => $this->alerts->stats(),
            'pendingCount' => $this->alerts->countPending(),
            'usesApi' => (new DistressAlertService())->usesApi(),
            'doctors' => $isAdmin ? $this->alerts->doctors() : [],
        ]);
    }

    // READ : fiche d'un signalement, avec l'explication du score
    public function show(): void
    {
        $alert = $this->findOrRedirect((int) $this->get('id'));
        $decode = static fn (?string $json): array => is_array($v = json_decode((string) $json, true)) ? $v : [];
        $sameText = $alert['contenu'] !== null && hash('sha256', $alert['contenu']) === $alert['hash_contenu'];

        $this->title = 'Signalement | VIE';
        $this->render('alert-show', [
            'alert' => $alert,
            'emotions' => $decode($alert['emotions']),
            'expressions' => $decode($alert['expressions']),
            'detail' => $decode($alert['detail']),
            'segments' => self::segments((string) $alert['contenu'], $sameText ? $decode($alert['expressions']) : []),
        ]);
    }

    // UPDATE : suivi humain (statut + note interne)
    public function update(): void
    {
        $this->requirePost();
        $id = (int) $this->post('id');
        $this->checkCsrf(['id' => $id], 'alert-show');
        $alert = $this->findOrRedirect($id);

        $statut = $this->post('statut');
        if (!isset(AlertModel::STATUTS[$statut])) {
            Flash::set('error', 'Statut inconnu.');
            $this->redirect('alert-show', ['id' => $id]);
        }
        $note = mb_substr($this->post('note'), 0, self::NOTE_MAX);
        $this->alerts->updateFollowUp((int) $alert['id_signalement'], $statut, $this->nullIfEmpty($note), $this->user->getId());
        Flash::set('success', 'Suivi enregistré.');
        $this->redirect('alert-show', ['id' => $id]);
    }

    // Analyse des textes existants, ou relance après une panne
    public function scan(): void
    {
        $this->requirePost();
        $this->checkCsrf();
        @set_time_limit(300);

        $service = new DistressAlertService();
        $done = 0;
        $failed = 0;
        foreach ($this->alerts->findPending(self::SCAN_LIMIT) as $t) {
            if ($service->process($t['type'], $t['id'], $t['id_auteur'], $t['texte']) !== null) {
                $done++;
            } elseif (++$failed >= 2) {
                break; // panne générale : inutile d'insister
            }
        }

        if ($failed > 0) {
            Flash::set('error', 'L\'analyse a échoué. Vérifiez que Python 3.8 ou plus est installé et que « python_bin » est correct dans config.local.php.');
        } else {
            Flash::set('success', $done . ($done > 1 ? ' textes analysés.' : ' texte analysé.'));
        }
        $this->redirect('alerts');
    }

    // Habilitation d'un médecin (administrateur seulement)
    public function access(): void
    {
        if ($this->user->getRole() !== 'admin') {
            $this->forbidden();
        }
        $this->requirePost();
        $this->checkCsrf();
        $allow = $this->post('do') === 'allow';
        if ($this->alerts->setAccess((int) $this->post('id'), $allow)) {
            Flash::set('success', $allow ? 'Ce médecin peut maintenant lire les signalements.' : 'L\'accès aux signalements a été retiré.');
        } else {
            Flash::set('error', 'Seul un médecin actif peut être habilité.');
        }
        $this->redirect('alerts');
    }

    // ---------- Aides ----------

    private function checkCsrf(array $params = [], string $back = 'alerts'): void
    {
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect($back, $params);
        }
    }

    private function findOrRedirect(int $id): array
    {
        $alert = $this->alerts->find($id);
        if ($alert === null) {
            Flash::set('error', 'Signalement introuvable.');
            $this->redirect('alerts');
        }
        return $alert;
    }

    /** Découpe le texte en morceaux surlignés ou non ; la vue échappe chaque morceau. */
    private static function segments(string $texte, array $expressions): array
    {
        $out = [];
        $pos = 0;
        usort($expressions, static fn (array $a, array $b): int => $a['debut'] <=> $b['debut']);
        foreach ($expressions as $e) {
            if ($e['debut'] < $pos || $e['fin'] <= $e['debut']) {
                continue;
            }
            $out[] = ['texte' => mb_substr($texte, $pos, $e['debut'] - $pos), 'categorie' => null];
            $out[] = ['texte' => mb_substr($texte, $e['debut'], $e['fin'] - $e['debut']), 'categorie' => $e['categorie']];
            $pos = $e['fin'];
        }
        $out[] = ['texte' => mb_substr($texte, $pos), 'categorie' => null];
        return array_values(array_filter($out, static fn (array $s): bool => $s['texte'] !== ''));
    }
}
