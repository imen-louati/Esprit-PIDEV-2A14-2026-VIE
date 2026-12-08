<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\FundingValidator;
use App\Core\Security;

class SponsorsController extends Controller
{
    protected string $page = 'sponsors';
    protected string $title = 'Sponsors | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private const PER_PAGE = 10;

    public function index(): void
    {
        $q = $this->get('q');
        $status = $this->get('status');
        $pageNumber = max(1, (int) $this->get('p'));

        if (!in_array($status, FundingValidator::SPONSOR_STATUSES, true)) {
            $status = '';
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(s.nom LIKE :q_nom OR s.email LIKE :q_email)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params['q_nom'] = $like;
            $params['q_email'] = $like;
        }
        if ($status !== '') {
            $where[] = 's.status = :status';
            $params['status'] = $status;
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM sponsors s' . $whereSql);
        $stmt->execute($params);
        $totalRows = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $pageNumber = min($pageNumber, $pages);
        $offset = ($pageNumber - 1) * self::PER_PAGE;

        $stmt = $this->db->prepare(
            'SELECT s.id, s.nom, s.description, s.website, s.email, s.status, s.created_at,
                COALESCE((SELECT SUM(d.montant) FROM dons d WHERE d.sponsor_id = s.id AND d.status = \'confirmed\'), 0) AS total,
                (SELECT COUNT(*) FROM dons d WHERE d.sponsor_id = s.id) AS donations_count
             FROM sponsors s' . $whereSql . ' ORDER BY s.nom ASC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $counts = ['total' => 0, 'active' => 0, 'inactive' => 0];
        foreach ($this->db->query('SELECT status, COUNT(*) AS c FROM sponsors GROUP BY status')->fetchAll() as $row) {
            $counts['total'] += (int) $row['c'];
            $counts[$row['status']] = (int) $row['c'];
        }
        $totalSponsored = (float) $this->db->query('SELECT COALESCE(SUM(montant), 0) FROM dons WHERE sponsor_id IS NOT NULL AND status = \'confirmed\'')->fetchColumn();

        $this->render('sponsors', [
            'rows' => $rows,
            'filters' => ['q' => $q, 'status' => $status],
            'totalRows' => $totalRows,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'counts' => $counts,
            'totalSponsored' => $totalSponsored,
        ]);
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
                $errors = $this->validateForm($form, 0);
                if ($errors === []) {
                    try {
                        $stmt = $this->db->prepare('INSERT INTO sponsors (nom, description, website, email, status) VALUES (:nom, :description, :website, :email, :status)');
                        $stmt->execute($this->columns($form));
                        Flash::set('success', 'Sponsor « ' . $form['nom'] . ' » créé.');
                        $this->redirect('sponsors');
                    } catch (\PDOException $e) {
                        error_log('Create sponsor failed: ' . $e->getMessage());
                        $errors['_form'] = 'Erreur lors de la création du sponsor.';
                    }
                }
            }
        }

        $this->title = 'Nouveau sponsor | VIE Admin';
        $this->render('sponsor-form', ['mode' => 'create', 'form' => $form, 'errors' => $errors, 'sponsor' => null]);
    }

    public function edit(): void
    {
        $sponsor = $this->findSponsor((int) $this->get('id'));
        if ($sponsor === null) {
            Flash::set('error', 'Sponsor introuvable.');
            $this->redirect('sponsors');
        }

        $form = [
            'nom' => $sponsor['nom'],
            'description' => (string) $sponsor['description'],
            'website' => (string) $sponsor['website'],
            'email' => (string) $sponsor['email'],
            'status' => $sponsor['status'],
        ];
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = $this->validateForm($form, (int) $sponsor['id']);
                if ($errors === []) {
                    try {
                        $stmt = $this->db->prepare('UPDATE sponsors SET nom = :nom, description = :description, website = :website, email = :email, status = :status WHERE id = :id');
                        $stmt->execute($this->columns($form) + ['id' => $sponsor['id']]);
                        Flash::set('success', 'Sponsor « ' . $form['nom'] . ' » modifié.');
                        $this->redirect('sponsors');
                    } catch (\PDOException $e) {
                        error_log('Update sponsor failed: ' . $e->getMessage());
                        $errors['_form'] = 'Erreur lors de la modification du sponsor.';
                    }
                }
            }
        }

        $this->title = 'Modifier ' . $sponsor['nom'] . ' | VIE Admin';
        $this->render('sponsor-form', ['mode' => 'edit', 'form' => $form, 'errors' => $errors, 'sponsor' => $sponsor]);
    }

    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('sponsors');
        }

        $sponsor = $this->findSponsor((int) $this->post('id'));
        if ($sponsor === null) {
            Flash::set('error', 'Sponsor introuvable.');
            $this->redirect('sponsors');
        }

        $stmt = $this->db->prepare('DELETE FROM sponsors WHERE id = :id');
        $stmt->execute(['id' => $sponsor['id']]);
        Flash::set('success', 'Sponsor « ' . $sponsor['nom'] . ' » supprimé. Ses dons sont conservés.');
        $this->redirect('sponsors');
    }

    public function setStatus(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('sponsors');
        }

        $sponsor = $this->findSponsor((int) $this->post('id'));
        $action = $this->post('do');
        if ($sponsor === null || !in_array($action, ['activate', 'deactivate'], true)) {
            Flash::set('error', 'Action impossible.');
            $this->redirect('sponsors');
        }

        $newStatus = $action === 'activate' ? 'active' : 'inactive';
        $stmt = $this->db->prepare('UPDATE sponsors SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $newStatus, 'id' => $sponsor['id']]);
        Flash::set('success', 'Sponsor « ' . $sponsor['nom'] . ' » ' . ($newStatus === 'active' ? 'activé' : 'désactivé') . '.');
        $this->redirect('sponsors');
    }

    private function findSponsor(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, nom, description, website, email, status FROM sponsors WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function blankForm(): array
    {
        return ['nom' => '', 'description' => '', 'website' => '', 'email' => '', 'status' => 'active'];
    }

    private function readForm(): array
    {
        $form = $this->blankForm();
        foreach (array_keys($form) as $key) {
            $form[$key] = $this->post($key);
        }
        $form['email'] = strtolower($form['email']);
        return $form;
    }

    private function validateForm(array $form, int $ignoreId): array
    {
        $errors = [];

        if (($m = FundingValidator::sponsorName($form['nom'])) !== null) {
            $errors['nom'] = $m;
        } else {
            $stmt = $this->db->prepare('SELECT id FROM sponsors WHERE nom = :nom AND id <> :id LIMIT 1');
            $stmt->execute(['nom' => $form['nom'], 'id' => $ignoreId]);
            if ($stmt->fetch()) {
                $errors['nom'] = 'Un sponsor porte déjà ce nom.';
            }
        }
        if (($m = FundingValidator::sponsorDescription($form['description'])) !== null) {
            $errors['description'] = $m;
        }
        if (($m = FundingValidator::website($form['website'])) !== null) {
            $errors['website'] = $m;
        }
        if (($m = FundingValidator::optionalEmail($form['email'])) !== null) {
            $errors['email'] = $m;
        }
        if (!in_array($form['status'], FundingValidator::SPONSOR_STATUSES, true)) {
            $errors['status'] = 'Statut invalide.';
        }

        return $errors;
    }

    private function columns(array $form): array
    {
        return [
            'nom' => $form['nom'],
            'description' => $this->nullIfEmpty($form['description']),
            'website' => $this->nullIfEmpty($form['website']),
            'email' => $this->nullIfEmpty($form['email']),
            'status' => $form['status'],
        ];
    }
}
