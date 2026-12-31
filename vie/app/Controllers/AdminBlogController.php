<?php

namespace App\Controllers;

use App\Core\BlogValidator;
use App\Core\DiscussionSummaryService;
use App\Core\DistressAlertService;
use App\Core\Flash;
use App\Core\Security;
use App\Core\SimilarityService;
use App\Models\AlertModel;
use App\Models\BlogModel;
use App\Models\CommentModel;
use App\Models\ReactionModel;

/**
 * Back-Office : validation et gestion des blogs (réservé à l'administrateur).
 * L'administrateur accepte (publie) ou décline un blog envoyé par un utilisateur.
 */
class AdminBlogController extends Controller
{
    protected string $page = 'admin-blogs';
    protected string $title = 'Blogs | VIE Admin';
    protected array $allowedRoles = ['admin'];

    private const PER_PAGE = 10;
    private const MOTIF_MAX = 255;

    private BlogModel $blogs;
    private ReactionModel $reactions;
    private CommentModel $comments;
    private SimilarityService $similarity;
    private DiscussionSummaryService $summaries;
    private array $ia;

    public function __construct()
    {
        parent::__construct();
        $this->blogs = new BlogModel();
        $this->reactions = new ReactionModel();
        $this->comments = new CommentModel();
        $this->similarity = new SimilarityService();
        $this->summaries = new DiscussionSummaryService();
        $this->ia = (require __DIR__ . '/../../config.php')['ia'];
    }

    // READ : liste filtrable + pagination, les blogs « en attente » d'abord
    public function index(): void
    {
        $q = $this->get('q');
        $statut = $this->get('statut');
        $pageNumber = max(1, (int) $this->get('p'));

        if (!in_array($statut, BlogModel::STATUTS, true)) {
            $statut = '';
        }
        $filters = ['q' => $q, 'statut' => $statut];

        $totalRows = $this->blogs->count($filters);
        $pages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $pageNumber = min($pageNumber, $pages);
        $rows = $this->blogs->search($filters + ['pendingFirst' => true], self::PER_PAGE, ($pageNumber - 1) * self::PER_PAGE);

        $this->render('admin-blogs', [
            'rows' => $rows,
            'filters' => $filters,
            'totalRows' => $totalRows,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'stats' => $this->blogs->stats(),
            'reactionTotal' => array_sum($this->reactions->totalsByType()),
        ]);
    }

    // READ : fiche d'un blog + panneau de validation + réactions et commentaires (jointures)
    public function show(): void
    {
        $blog = $this->findOrRedirect((int) $this->get('id'));
        $id = (int) $blog['id_blog'];

        $counts = $this->reactions->countsByType($id);
        $comments = $this->comments->findByBlog($id);

        $this->title = $blog['titre'] . ' | VIE Admin';
        $this->render('admin-blog-show', [
            'blog' => $blog,
            'counts' => $counts,
            'reactors' => $this->reactions->findByBlog($id, 100),
            'comments' => $comments,
            // Métier IA : résumé intelligent de la discussion (calcul local)
            'summary' => $this->summaries->summarize($comments, $counts, ReactionModel::TYPES, (int) $this->ia['summary_min_comments'], (int) $this->ia['summary_points']),
            // Métier IA : publications similaires (calcul local), utile avant d'accepter un blog
            'similar' => $this->similarity->findSimilar(
                ['titre' => $blog['titre'], 'contenu' => $blog['contenu']],
                $this->blogs->findCandidates($id, (int) $this->ia['similarity_candidates']),
                (int) $this->ia['similarity_min'],
                5
            ),
            'ia' => $this->ia,
        ]);
    }

    // MÉTIER IA : comparaison détaillée de deux blogs (contenu, titre, mots-clés + phrases communes surlignées)
    public function compare(): void
    {
        $a = $this->findOrRedirect((int) $this->get('id'));
        $b = $this->blogs->find((int) $this->get('with'));
        if ($b === null || (int) $b['id_blog'] === (int) $a['id_blog']) {
            Flash::set('error', 'Choisissez un autre blog à comparer.');
            $this->redirect('admin-blog-show', ['id' => (int) $a['id_blog']]);
        }

        $score = $this->similarity->compare($a['titre'], $a['contenu'], $b['titre'], $b['contenu']);

        $this->title = 'Comparaison de blogs | VIE Admin';
        $this->render('admin-blog-compare', [
            'a' => $a,
            'b' => $b,
            'score' => $score,
            'ia' => $this->ia,
            'htmlA' => $this->similarity->highlight($a['contenu'], $b['contenu']),
            'htmlB' => $this->similarity->highlight($b['contenu'], $a['contenu']),
        ]);
    }

    // CREATE : l'administrateur choisit le statut (publié par défaut)
    public function create(): void
    {
        $form = ['titre' => '', 'contenu' => '', 'statut' => 'publie'];
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = BlogValidator::validate($form);
                if ($errors === []) {
                    $id = $this->blogs->create($form['titre'], $form['contenu'], $this->user->getId(), $form['statut']);
                    (new DistressAlertService())->process('blog', $id, $this->user->getId(), AlertModel::blogText($form['titre'], $form['contenu']));
                    Flash::set('success', 'Blog créé avec succès.');
                    $this->redirect('admin-blog-show', ['id' => $id]);
                }
            }
        }

        $this->title = 'Nouveau blog | VIE Admin';
        $this->render('admin-blog-form', ['mode' => 'create', 'form' => $form, 'errors' => $errors, 'blog' => null]);
    }

    // UPDATE
    public function edit(): void
    {
        $blog = $this->findOrRedirect((int) $this->get('id'));

        $form = ['titre' => $blog['titre'], 'contenu' => $blog['contenu'], 'statut' => $blog['statut']];
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = BlogValidator::validate($form);
                if ($errors === []) {
                    $this->blogs->updateByAdmin((int) $blog['id_blog'], $form['titre'], $form['contenu'], $form['statut']);
                    if ($form['titre'] !== $blog['titre'] || $form['contenu'] !== $blog['contenu']) {
                        (new DistressAlertService())->process('blog', (int) $blog['id_blog'], (int) $blog['id_auteur'], AlertModel::blogText($form['titre'], $form['contenu']));
                    }
                    Flash::set('success', 'Blog modifié avec succès.');
                    $this->redirect('admin-blog-show', ['id' => (int) $blog['id_blog']]);
                }
            }
        }

        $this->title = 'Modifier le blog | VIE Admin';
        $this->render('admin-blog-form', ['mode' => 'edit', 'form' => $form, 'errors' => $errors, 'blog' => $blog]);
    }

    // DELETE
    public function delete(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('admin-blogs');
        }

        $blog = $this->findOrRedirect((int) $this->post('id'));
        $this->blogs->delete((int) $blog['id_blog']);
        Flash::set('success', 'Blog « ' . $blog['titre'] . ' » supprimé avec ses réactions et ses commentaires.');
        $this->redirect('admin-blogs');
    }

    // VALIDATION : accepter (publier) ou décliner (refuser, motif facultatif) un blog
    public function moderate(): void
    {
        $this->requirePost();

        // Retour vers la fiche du blog ou vers la liste, selon d'où vient le clic
        $id = (int) $this->post('id');
        $backPage = $this->post('return') === 'show' ? 'admin-blog-show' : 'admin-blogs';
        $backParams = $backPage === 'admin-blog-show' ? ['id' => $id] : [];

        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect($backPage, $backParams);
        }

        $blog = $this->findOrRedirect($id);
        $decision = $this->post('do');

        if ($decision === 'accept') {
            $this->blogs->moderate((int) $blog['id_blog'], 'publie');
            Flash::set('success', 'Blog accepté : il est maintenant visible par la communauté.');
        } elseif ($decision === 'decline') {
            $motif = mb_substr($this->post('motif'), 0, self::MOTIF_MAX);
            $this->blogs->moderate((int) $blog['id_blog'], 'refuse', $motif !== '' ? $motif : null);
            Flash::set('success', 'Blog décliné : il n\'est pas visible par la communauté.');
        } else {
            Flash::set('error', 'Décision inconnue.');
        }

        $this->redirect($backPage, $backParams);
    }

    // ---------- Aides ----------

    private function findOrRedirect(int $id): array
    {
        $blog = $this->blogs->find($id);
        if ($blog === null) {
            Flash::set('error', 'Blog introuvable.');
            $this->redirect('admin-blogs');
        }
        return $blog;
    }

    private function readForm(): array
    {
        $statut = $this->post('statut');
        return [
            'titre' => $this->post('titre'),
            'contenu' => $this->post('contenu'),
            'statut' => in_array($statut, BlogModel::STATUTS, true) ? $statut : 'publie',
        ];
    }
}
