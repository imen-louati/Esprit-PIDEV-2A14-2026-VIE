<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Models\BlogModel;
use App\Models\ReactionModel;

/**
 * Front-Office : réagir à un blog (créer, changer ou retirer sa réaction).
 * Tout utilisateur connecté peut réagir, sauf à son propre blog.
 */
class ReactionController extends FrontController
{
    protected string $page = 'blog';

    public function react(): void
    {
        $this->requirePost();
        $this->requireLogin();

        $idBlog = (int) $this->post('id_blog');
        $back = ['id' => $idBlog];

        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('blog-show', $back);
        }

        $blog = (new BlogModel())->find($idBlog);
        if ($blog === null || $blog['statut'] !== 'publie') {
            Flash::set('error', 'Blog introuvable.');
            $this->redirect('blog');
        }

        // Règle métier : on ne réagit pas à son propre blog
        if ((int) $blog['id_auteur'] === $this->user->getId()) {
            Flash::set('error', 'Vous ne pouvez pas réagir à votre propre blog.');
            $this->redirect('blog-show', $back);
        }

        $type = $this->post('type');
        if (!array_key_exists($type, ReactionModel::TYPES)) {
            Flash::set('error', 'Type de réaction invalide.');
            $this->redirect('blog-show', $back);
        }

        try {
            $result = (new ReactionModel())->toggle($idBlog, $this->user->getId(), $type);
        } catch (\PDOException $e) {
            // Ex. : double clic simultané qui viole la clé unique (id_blog, id_auteur)
            error_log('Reaction failed: ' . $e->getMessage());
            Flash::set('error', 'Votre réaction n\'a pas pu être enregistrée. Réessayez.');
            $this->redirect('blog-show', $back);
        }

        $messages = [
            'added' => 'Votre réaction a été ajoutée.',
            'changed' => 'Votre réaction a été modifiée.',
            'removed' => 'Votre réaction a été retirée.',
        ];
        Flash::set('success', $messages[$result]);
        $this->redirect('blog-show', $back);
    }
}
