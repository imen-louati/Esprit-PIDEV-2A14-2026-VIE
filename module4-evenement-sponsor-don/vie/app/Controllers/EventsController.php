<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\FundingValidator;
use App\Core\Security;
use App\Models\FundingModel;

class EventsController extends Controller
{
    protected string $page = 'events';
    protected string $title = 'Événements | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private const PER_PAGE = 10;

    public function index(): void
    {
        $q = $this->get('q');
        $status = $this->get('status');
        $type = $this->get('type');
        $pageNumber = max(1, (int) $this->get('p'));

        if (!in_array($status, FundingValidator::EVENT_STATUSES, true)) {
            $status = '';
        }
        if (!array_key_exists($type, FundingValidator::EVENT_TYPES)) {
            $type = '';
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(e.titre LIKE :q_titre OR e.lieu LIKE :q_lieu)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params['q_titre'] = $like;
            $params['q_lieu'] = $like;
        }
        if ($status !== '') {
            $where[] = 'e.status = :status';
            $params['status'] = $status;
        }
        if ($type !== '') {
            $where[] = 'e.type = :type';
            $params['type'] = $type;
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM evenements e' . $whereSql);
        $stmt->execute($params);
        $totalRows = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $pageNumber = min($pageNumber, $pages);
        $offset = ($pageNumber - 1) * self::PER_PAGE;

        $stmt = $this->db->prepare(
            'SELECT e.id, e.titre, e.type, e.event_date, e.lieu, e.status, e.goal_amount, e.created_by,
                u.first_name AS creator_first, u.last_name AS creator_last, u.role AS creator_role,
                COALESCE((SELECT SUM(d.montant) FROM dons d WHERE d.evenement_id = e.id AND d.status = \'confirmed\'), 0) AS collected
             FROM evenements e LEFT JOIN users u ON u.id = e.created_by' . $whereSql . '
             ORDER BY (e.status = \'pending\') DESC, e.event_date DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $counts = ['total' => 0, 'published' => 0, 'pending' => 0, 'upcoming' => 0];
        foreach ($this->db->query('SELECT status, COUNT(*) AS c FROM evenements GROUP BY status')->fetchAll() as $row) {
            $counts['total'] += (int) $row['c'];
            if ($row['status'] === 'published') {
                $counts['published'] = (int) $row['c'];
            }
            if ($row['status'] === 'pending') {
                $counts['pending'] = (int) $row['c'];
            }
        }
        $counts['upcoming'] = (int) $this->db->query('SELECT COUNT(*) FROM evenements WHERE status = \'published\' AND event_date >= NOW()')->fetchColumn();

        $this->render('events', [
            'rows' => $rows,
            'filters' => ['q' => $q, 'status' => $status, 'type' => $type],
            'totalRows' => $totalRows,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'counts' => $counts,
        ]);
    }

    public function show(): void
    {
        $event = FundingModel::findEvent($this->db, (int) $this->get('id'));
        if ($event === null) {
            Flash::set('error', 'Événement introuvable.');
            $this->redirect('events');
        }

        $stmt = $this->db->prepare(
            'SELECT d.id, d.montant, d.status, d.message, d.created_at, s.nom AS sponsor_nom, u.first_name, u.last_name
             FROM dons d LEFT JOIN sponsors s ON s.id = d.sponsor_id LEFT JOIN users u ON u.id = d.donateur_id
             WHERE d.evenement_id = :id ORDER BY d.id DESC LIMIT 50'
        );
        $stmt->execute(['id' => $event['id']]);
        $donations = $stmt->fetchAll();

        $creator = null;
        if ($event['created_by'] !== null) {
            $creator = $this->findUserById((int) $event['created_by']);
        }

        $this->title = $event['titre'] . ' | VIE Admin';
        $this->render('event-show', [
            'event' => $event,
            'donations' => $donations,
            'sponsors' => FundingModel::eventSponsors($this->db, (int) $event['id']),
            'participants' => FundingModel::participants($this->db, (int) $event['id']),
            'creator' => $creator,
        ]);
    }

    public function participantsExport(): void
    {
        $event = FundingModel::findEvent($this->db, (int) $this->get('id'));
        if ($event === null) {
            Flash::set('error', 'Événement introuvable.');
            $this->redirect('events');
        }

        $rows = FundingModel::participants($this->db, (int) $event['id']);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $event['titre']) ?: 'evenement')), '-');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inscrits-' . ($slug !== '' ? substr($slug, 0, 40) : 'evenement') . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Nom', 'Prénom', 'E-mail', 'Téléphone', 'Rôle', 'Inscrit le'], ';');
        $clean = static fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;
        foreach ($rows as $row) {
            fputcsv($out, [
                $clean($row['last_name']), $clean($row['first_name']), $clean($row['email']),
                $clean((string) $row['phone']), roleLabel($row['role']), $row['created_at'],
            ], ';');
        }
        fclose($out);
        exit;
    }

    public function removeParticipant(): void
    {
        $this->requirePost();
        $eventId = (int) $this->post('event_id');
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('events');
        }
        $stmt = $this->db->prepare('DELETE FROM inscriptions WHERE evenement_id = :e AND user_id = :u');
        $stmt->execute(['e' => $eventId, 'u' => (int) $this->post('user_id')]);
        Flash::set($stmt->rowCount() > 0 ? 'success' : 'error', $stmt->rowCount() > 0 ? 'Inscription retirée.' : 'Inscription introuvable.');
        $this->redirect('events-show', ['id' => $eventId]);
    }

    public function create(): void
    {
        $form = $this->blankForm();
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = $this->validateForm($form, true);
                if ($errors === []) {
                    $newId = $this->insertEvent($form, $errors);
                    if ($errors === [] && $newId > 0) {
                        Flash::set('success', 'Événement « ' . $form['titre'] . ' » créé.');
                        $this->redirect('events-show', ['id' => $newId]);
                    }
                }
            }
        }

        $this->title = 'Nouvel événement | VIE Admin';
        $this->render('event-form', $this->formData('create', $form, $errors, null));
    }

    public function edit(): void
    {
        $event = FundingModel::findEvent($this->db, (int) $this->get('id'));
        if ($event === null) {
            Flash::set('error', 'Événement introuvable.');
            $this->redirect('events');
        }

        $form = $this->formFromEvent($event);
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = $this->validateForm($form, false);
                if ($errors === []) {
                    $this->updateEvent((int) $event['id'], $form, $errors);
                    if ($errors === []) {
                        Flash::set('success', 'Événement « ' . $form['titre'] . ' » modifié.');
                        $this->redirect('events-show', ['id' => $event['id']]);
                    }
                }
            }
        }

        $this->title = 'Modifier ' . $event['titre'] . ' | VIE Admin';
        $this->render('event-form', $this->formData('edit', $form, $errors, $event));
    }

    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('events');
        }

        $event = FundingModel::findEvent($this->db, (int) $this->post('id'));
        if ($event === null) {
            Flash::set('error', 'Événement introuvable.');
            $this->redirect('events');
        }

        $stmt = $this->db->prepare('DELETE FROM evenements WHERE id = :id');
        $stmt->execute(['id' => $event['id']]);
        Flash::set('success', 'Événement « ' . $event['titre'] . ' » supprimé. Les dons liés sont conservés sans événement.');
        $this->redirect('events');
    }

    public function setStatus(): void
    {
        $this->requirePost();
        $return = $this->post('return') === 'show' ? 'show' : 'list';
        $event = FundingModel::findEvent($this->db, (int) $this->post('id'));

        $back = function () use ($return, $event): void {
            if ($return === 'show' && $event !== null) {
                $this->redirect('events-show', ['id' => $event['id']]);
            }
            $this->redirect('events');
        };

        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $back();
        }

        $action = $this->post('do');
        $transitions = [
            'publish' => ['to' => 'published', 'from' => ['pending', 'rejected', 'cancelled'], 'message' => 'publié'],
            'reject' => ['to' => 'rejected', 'from' => ['pending'], 'message' => 'refusé'],
            'cancel' => ['to' => 'cancelled', 'from' => ['published'], 'message' => 'annulé'],
        ];

        if ($event === null || !isset($transitions[$action])) {
            Flash::set('error', 'Action impossible.');
            $back();
        }
        $rule = $transitions[$action];
        if (!in_array($event['status'], $rule['from'], true)) {
            Flash::set('warning', 'Cet événement ne peut pas passer à ce statut depuis son état actuel.');
            $back();
        }

        $stmt = $this->db->prepare('UPDATE evenements SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $rule['to'], 'id' => $event['id']]);
        Flash::set('success', 'Événement « ' . $event['titre'] . ' » ' . $rule['message'] . '.');
        $back();
    }

    private function blankForm(): array
    {
        return [
            'titre' => '',
            'type' => 'sensibilisation',
            'description' => '',
            'event_date' => '',
            'lieu' => '',
            'centre_id' => '',
            'goal_amount' => '',
            'capacite' => '',
            'status' => 'published',
        ];
    }

    private function readForm(): array
    {
        $form = $this->blankForm();
        foreach (array_keys($form) as $key) {
            $form[$key] = $this->post($key);
        }
        return $form;
    }

    private function formFromEvent(array $event): array
    {
        return [
            'titre' => $event['titre'],
            'type' => $event['type'],
            'description' => $event['description'],
            'event_date' => FundingValidator::toInputDateTime($event['event_date']),
            'lieu' => $event['lieu'],
            'centre_id' => $event['centre_id'] !== null ? (string) $event['centre_id'] : '',
            'goal_amount' => $event['goal_amount'] !== null ? number_format((float) $event['goal_amount'], 2, '.', '') : '',
            'capacite' => $event['capacite'] !== null ? (string) $event['capacite'] : '',
            'status' => $event['status'],
        ];
    }

    private function formData(string $mode, array $form, array $errors, ?array $event): array
    {
        return [
            'mode' => $mode,
            'form' => $form,
            'errors' => $errors,
            'event' => $event,
            'types' => FundingValidator::EVENT_TYPES,
            'centres' => FundingModel::centres($this->db),
        ];
    }

    private function centreExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM centres WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetch();
    }

    private function validateForm(array $form, bool $requireFuture): array
    {
        $errors = [];

        if (($m = FundingValidator::title($form['titre'])) !== null) {
            $errors['titre'] = $m;
        }
        if (($m = FundingValidator::eventType($form['type'])) !== null) {
            $errors['type'] = $m;
        }
        if (($m = FundingValidator::description($form['description'])) !== null) {
            $errors['description'] = $m;
        }
        if (($m = FundingValidator::dateTime($form['event_date'], $requireFuture)) !== null) {
            $errors['event_date'] = $m;
        }
        if (($m = FundingValidator::place($form['lieu'])) !== null) {
            $errors['lieu'] = $m;
        }
        if ($form['centre_id'] !== '' && (!ctype_digit($form['centre_id']) || !$this->centreExists((int) $form['centre_id']))) {
            $errors['centre_id'] = 'Centre introuvable.';
        }
        if (($m = FundingValidator::amount($form['goal_amount'], false)) !== null) {
            $errors['goal_amount'] = $m;
        }
        if (($m = FundingValidator::capacity($form['capacite'])) !== null) {
            $errors['capacite'] = $m;
        }
        if (!in_array($form['status'], FundingValidator::EVENT_STATUSES, true)) {
            $errors['status'] = 'Statut invalide.';
        }

        return $errors;
    }

    private function columns(array $form): array
    {
        return [
            'titre' => $form['titre'],
            'type' => $form['type'],
            'description' => $form['description'],
            'event_date' => FundingValidator::toSqlDateTime($form['event_date']),
            'lieu' => $form['lieu'],
            'centre_id' => $form['centre_id'] === '' ? null : (int) $form['centre_id'],
            'goal_amount' => $form['goal_amount'] === '' ? null : FundingValidator::normalizeAmount($form['goal_amount']),
            'capacite' => $form['capacite'] === '' ? null : (int) $form['capacite'],
            'status' => $form['status'],
        ];
    }

    private function insertEvent(array $form, array &$errors): int
    {
        try {
            $columns = $this->columns($form) + ['created_by' => $this->user->getId()];
            $names = array_keys($columns);
            $stmt = $this->db->prepare('INSERT INTO evenements (' . implode(', ', $names) . ') VALUES (:' . implode(', :', $names) . ')');
            $stmt->execute($columns);
            return (int) $this->db->lastInsertId();
        } catch (\Throwable $e) {
            error_log('Create event failed: ' . $e->getMessage());
            $errors['_form'] = 'Erreur lors de la création de l\'événement.';
            return 0;
        }
    }

    private function updateEvent(int $id, array $form, array &$errors): void
    {
        try {
            $columns = $this->columns($form);
            $assignments = [];
            foreach (array_keys($columns) as $name) {
                $assignments[] = $name . ' = :' . $name;
            }
            $columns['id'] = $id;
            $stmt = $this->db->prepare('UPDATE evenements SET ' . implode(', ', $assignments) . ' WHERE id = :id');
            $stmt->execute($columns);
        } catch (\Throwable $e) {
            error_log('Update event failed: ' . $e->getMessage());
            $errors['_form'] = 'Erreur lors de la modification de l\'événement.';
        }
    }
}
