<?php

namespace App\Controllers;

use App\Core\CommentValidator;
use App\Core\Flash;
use App\Core\Security;
use App\Models\BlogModel;
use App\Models\CommentModel;

/**
 * Front-Office : commentaires sous un blog publié.
 * Tout utilisateur connecté (patient, proche, médecin) peut commenter.
 * Modifier : l'auteur du commentaire. Supprimer : l'auteur du commentaire, l'auteur du blog ou l'administrateur.
 */
class CommentController extends FrontController
{
    protected string $page = 'blog';
    protected string $title = 'Commentaire | VIE';

    private BlogModel $blogs;
    private CommentModel $comments;

    public function __construct()
    {
        parent::__construct();
        $this->blogs = new BlogModel();
        $this->comments = new CommentModel();
    }

    // CREATE
    public function create(): void
    {
        $this->requirePost();
        $this->requireLogin();

        $idBlog = (int) $this->post('id_blog');
        $this->checkCsrfOrBack($idBlog);

        $blog = $this->blogs->find($idBlog);
        if ($blog === null || $blog['statut'] !== 'publie') {
            Flash::set('error', 'Ce blog n\'accepte pas de commentaires.');
            $this->redirect('blog');
        }

        $contenu = $this->post('contenu');
        $error = CommentValidator::contenu($contenu);

        // Règle métier : limite de commentaires par jour (anti-spam)
        if ($error === null && $this->comments->countTodayByAuthor($this->user->getId()) >= CommentModel::MAX_PAR_JOUR) {
            $error = 'Limite atteinte : ' . CommentModel::MAX_PAR_JOUR . ' commentaires maximum par jour.';
        }

        if ($error !== null) {
            Flash::set('error', $error);
            $this->redirectToAnchor('blog-show', ['id' => $idBlog], 'commentaires');
        }

        $idComment = $this->comments->create($idBlog, $this->user->getId(), $contenu);
        Flash::set('success', 'Votre commentaire a été publié.');
        $this->checkSupport('commentaire', $idComment, $contenu);
        $this->redirectToAnchor('blog-show', ['id' => $idBlog], 'commentaires');
    }

    // UPDATE : seul l'auteur du commentaire peut le modifier
    public function edit(): void
    {
        $this->requireLogin();
        $comment = $this->findOrRedirect((int) $this->get('id'));

        if ((int) $comment['id_auteur'] !== $this->user->getId()) {
            Flash::set('error', 'Vous ne pouvez modifier que vos propres commentaires.');
            $this->redirectToAnchor('blog-show', ['id' => (int) $comment['id_blog']], 'commentaires');
        }

        $blog = $this->blogs->find((int) $comment['id_blog']);
        if ($blog === null || $blog['statut'] !== 'publie') {
            Flash::set('error', 'Ce blog n\'est plus publié.');
            $this->redirect('blog');
        }

        $contenu = $comment['contenu'];
        $errors = [];

        if (Security::isPost()) {
            $contenu = $this->post('contenu');
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $error = CommentValidator::contenu($contenu);
                if ($error !== null) {
                    $errors['contenu'] = $error;
                } else {
                    $this->comments->update((int) $comment['id_commentaire'], $contenu);
                    Flash::set('success', 'Votre commentaire a été modifié.');
                    if ($contenu !== $comment['contenu']) {
                        $this->checkSupport('commentaire', (int) $comment['id_commentaire'], $contenu);
                    }
                    $this->redirectToAnchor('blog-show', ['id' => (int) $comment['id_blog']], 'comment-' . (int) $comment['id_commentaire']);
                }
            }
        }

        $this->renderPublic('comment-form', [
            'comment' => $comment,
            'blog' => $blog,
            'contenu' => $contenu,
            'errors' => $errors,
        ]);
    }

    // DELETE
    public function delete(): void
    {
        $this->requirePost();
        $this->requireLogin();

        $comment = $this->findOrRedirect((int) $this->post('id'));
        $this->checkCsrfOrBack((int) $comment['id_blog']);

        $blog = $this->blogs->find((int) $comment['id_blog']);
        $userId = $this->user->getId();
        $allowed = $userId === (int) $comment['id_auteur']
            || ($blog !== null && $userId === (int) $blog['id_auteur'])
            || $this->user->getRole() === 'admin';

        if (!$allowed) {
            Flash::set('error', 'Vous ne pouvez pas supprimer ce commentaire.');
            $this->redirectToAnchor('blog-show', ['id' => (int) $comment['id_blog']], 'commentaires');
        }

        $this->comments->delete((int) $comment['id_commentaire']);
        Flash::set('success', 'Commentaire supprimé.');
        $this->redirectToAnchor('blog-show', ['id' => (int) $comment['id_blog']], 'commentaires');
    }

    // ---------- Aides ----------

    private function findOrRedirect(int $id): array
    {
        $comment = $this->comments->find($id);
        if ($comment === null) {
            Flash::set('error', 'Commentaire introuvable.');
            $this->redirect('blog');
        }
        return $comment;
    }

    private function checkCsrfOrBack(int $idBlog): void
    {
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirectToAnchor('blog-show', ['id' => $idBlog], 'commentaires');
        }
    }
}
