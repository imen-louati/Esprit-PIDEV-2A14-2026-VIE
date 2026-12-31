<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Models\ReactionModel;

/**
 * Back-Office : modération des réactions (réservé à l'administrateur).
 */
class AdminReactionController extends Controller
{
    protected string $page = 'admin-reactions';
    protected string $title = 'Réactions | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private const PER_PAGE = 15;

    private ReactionModel $reactions;

    public function __construct()
    {
        parent::__construct();
        $this->reactions = new ReactionModel();
    }

    // READ : toutes les réactions du site (jointure reaction + blog + users)
    public function index(): void
    {
        $q = $this->get('q');
        $type = $this->get('type');
        $pageNumber = max(1, (int) $this->get('p'));

        if (!array_key_exists($type, ReactionModel::TYPES)) {
            $type = '';
        }
        $filters = ['q' => $q, 'type' => $type];

        $totalRows = $this->reactions->count($filters);
        $pages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $pageNumber = min($pageNumber, $pages);
        $rows = $this->reactions->search($filters, self::PER_PAGE, ($pageNumber - 1) * self::PER_PAGE);

        $this->render('admin-reactions', [
            'rows' => $rows,
            'filters' => $filters,
            'totalRows' => $totalRows,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'totals' => $this->reactions->totalsByType(),
        ]);
    }

    // DELETE
    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('admin-reactions');
        }

        $this->reactions->delete((int) $this->post('id'));
        Flash::set('success', 'Réaction supprimée.');
        $this->redirect('admin-reactions');
    }
}
