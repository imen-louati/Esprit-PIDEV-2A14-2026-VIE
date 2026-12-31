<?php

namespace App\Controllers;

use App\Core\BlogValidator;
use App\Core\Flash;
use App\Core\Security;
use App\Models\BlogModel;
use App\Models\CommentModel;
use App\Models\ReactionModel;

/**
 * Front-Office : blog communautaire.
 * Lecture des blogs publiés ouverte à tous ; écriture réservée aux patients, proches et médecins.
 * Un blog écrit par un utilisateur est « en attente » jusqu'à la décision de l'administrateur.
 */
class BlogController extends FrontController
{
    protected string $page = 'blog';
    protected string $title = 'Blog communautaire | VIE';

    private const PER_PAGE = 6;
    private const AUTHOR_ROLES = ['patient', 'proche', 'medecin'];

    private BlogModel $blogs;
    private ReactionModel $reactions;
    private CommentModel $comments;

    public function __construct()
    {
        parent::__construct();
        $this->blogs = new BlogModel();
        $this->reactions = new ReactionModel();
        $this->comments = new CommentModel();
    }

    // READ : liste (jointure blog + users + reaction)
    public function index(): void
    {
        $q = $this->get('q');
        $mine = $this->get('mine') === '1' && $this->user !== null;
        $pageNumber = max(1, (int) $this->get('p'));

        $filters = ['q' => $q];
        if ($mine) {
            // « Mes blogs » : tous les blogs de l'utilisateur, quel que soit leur statut (en attente, publié, refusé)
            $filters['auteur'] = $this->user->getId();
        } else {
            $filters['statut'] = 'publie';
        }

        $total = $this->blogs->count($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $pageNumber = min($pageNumber, $pages);
        $rows = $this->blogs->search($filters, self::PER_PAGE, ($pageNumber - 1) * self::PER_PAGE);

        $this->renderPublic('index', [
            'rows' => $rows,
            'q' => $q,
            'mine' => $mine,
            'total' => $total,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'canWrite' => $this->canWrite(),
        ]);
    }

    // READ : détail d'un blog + réactions + commentaires
    public function show(): void
    {
        $blog = $this->blogs->find((int) $this->get('id'));
        if ($blog === null || !$this->canView($blog)) {
            Flash::set('error', 'Blog introuvable.');
            $this->redirect('blog');
        }

        $id = (int) $blog['id_blog'];
        $userId = $this->user !== null ? $this->user->getId() : 0;
        $isOwner = $userId !== 0 && $userId === (int) $blog['id_auteur'];
        $isPublished = $blog['statut'] === 'publie';

        $myReaction = null;
        if ($this->user !== null) {
            $existing = $this->reactions->findByBlogAndAuthor($id, $userId);
            $myReaction = $existing['type'] ?? null;
        }

        $this->title = $blog['titre'] . ' | VIE';
        $this->renderPublic('show', [
            'blog' => $blog,
            'counts' => $this->reactions->countsByType($id),
            'reactors' => $this->reactions->findByBlog($id, 20),
            'comments' => $isPublished ? $this->comments->findByBlog($id) : [],
            'myReaction' => $myReaction,
            'isOwner' => $isOwner,
            'isPublished' => $isPublished,
            'userId' => $userId,
            'isAdmin' => $this->user !== null && $this->user->getRole() === 'admin',
            'canReact' => $this->user !== null && !$isOwner && $isPublished,
            'canComment' => $this->user !== null && $isPublished,
        ]);
    }

    // CREATE : le blog est envoyé « en attente » de la validation de l'administrateur
    public function create(): void
    {
        $this->requireRole(self::AUTHOR_ROLES, 'Seuls les patients, les proches et les médecins peuvent écrire un blog.');

        $form = ['titre' => '', 'contenu' => ''];
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = BlogValidator::validate($form);

                // Règle métier : limite de publications par jour (anti-spam)
                if ($errors === [] && $this->blogs->countTodayByAuthor($this->user->getId()) >= BlogModel::MAX_PAR_JOUR) {
                    $errors['_form'] = 'Limite atteinte : ' . BlogModel::MAX_PAR_JOUR . ' blogs maximum par jour. Revenez demain.';
                }

                if ($errors === []) {
                    $id = $this->blogs->create($form['titre'], $form['contenu'], $this->user->getId());
                    Flash::set('success', 'Votre blog a bien été envoyé. Il sera visible par la communauté après validation par l\'administrateur.');
                    $this->redirect('blog-show', ['id' => $id]);
                }
            }
        }

        $this->title = 'Écrire un blog | VIE';
        $this->renderPublic('form', ['mode' => 'create', 'form' => $form, 'errors' => $errors, 'blog' => null]);
    }

    // UPDATE : seul l'auteur modifie son blog ; il repasse « en attente » pour être revalidé
    public function edit(): void
    {
        $this->requireLogin();
        $blog = $this->ownedBlog((int) $this->get('id'));

        $form = ['titre' => $blog['titre'], 'contenu' => $blog['contenu']];
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = BlogValidator::validate($form);
                if ($errors === []) {
                    $this->blogs->updateByAuthor((int) $blog['id_blog'], $form['titre'], $form['contenu']);
                    Flash::set('success', 'Modifications enregistrées. Votre blog est de nouveau en attente de validation par l\'administrateur.');
                    $this->redirect('blog-show', ['id' => (int) $blog['id_blog']]);
                }
            }
        }

        $this->title = 'Modifier le blog | VIE';
        $this->renderPublic('form', ['mode' => 'edit', 'form' => $form, 'errors' => $errors, 'blog' => $blog]);
    }

    // DELETE : seul l'auteur supprime son blog (ses réactions et commentaires disparaissent avec lui)
    public function delete(): void
    {
        $this->requirePost();
        $this->requireLogin();

        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('blog');
        }

        $blog = $this->ownedBlog((int) $this->post('id'));
        $this->blogs->delete((int) $blog['id_blog']);
        Flash::set('success', 'Votre blog a été supprimé.');
        $this->redirect('blog', ['mine' => 1]);
    }

    // ---------- Aides ----------

    private function canWrite(): bool
    {
        return $this->user !== null && in_array($this->user->getRole(), self::AUTHOR_ROLES, true);
    }

    /** Un blog non publié n'est visible que par son auteur et par l'administrateur. */
    private function canView(array $blog): bool
    {
        if ($blog['statut'] === 'publie') {
            return true;
        }
        if ($this->user === null) {
            return false;
        }
        return $this->user->getRole() === 'admin' || $this->user->getId() === (int) $blog['id_auteur'];
    }

    /** Retourne le blog s'il appartient à l'utilisateur connecté, sinon redirige avec un message. */
    private function ownedBlog(int $id): array
    {
        $blog = $this->blogs->find($id);
        if ($blog === null) {
            Flash::set('error', 'Blog introuvable.');
            $this->redirect('blog');
        }
        if ((int) $blog['id_auteur'] !== $this->user->getId()) {
            Flash::set('error', 'Vous ne pouvez modifier que vos propres blogs.');
            $this->redirect('blog-show', ['id' => $id]);
        }
        return $blog;
    }

    private function readForm(): array
    {
        return [
            'titre' => $this->post('titre'),
            'contenu' => $this->post('contenu'),
        ];
    }
}
