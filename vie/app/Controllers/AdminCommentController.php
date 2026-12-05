<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Models\CommentModel;

/**
 * Back-Office : modération des commentaires (réservé à l'administrateur).
 */
class AdminCommentController extends Controller
{
    protected string $page = 'admin-comments';
    protected string $title = 'Commentaires | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private const PER_PAGE = 15;

    private CommentModel $comments;

    public function __construct()
    {
        parent::__construct();
        $this->comments = new CommentModel();
    }

    // READ : tous les commentaires du site (jointure commentaire + blog + users)
    public function index(): void
    {
        $q = $this->get('q');
        $pageNumber = max(1, (int) $this->get('p'));
        $filters = ['q' => $q];

        $totalRows = $this->comments->count($filters);
        $pages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $pageNumber = min($pageNumber, $pages);
        $rows = $this->comments->search($filters, self::PER_PAGE, ($pageNumber - 1) * self::PER_PAGE);

        $this->render('admin-comments', [
            'rows' => $rows,
            'filters' => $filters,
            'totalRows' => $totalRows,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
        ]);
    }

    // DELETE
    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('admin-comments');
        }

        $this->comments->delete((int) $this->post('id'));
        Flash::set('success', 'Commentaire supprimé.');

        // Retour vers la fiche du blog si la suppression vient de là
        $blogId = (int) $this->post('blog');
        if ($this->post('return') === 'show' && $blogId > 0) {
            $this->redirect('admin-blog-show', ['id' => $blogId]);
        }
        $this->redirect('admin-comments');
    }
}
