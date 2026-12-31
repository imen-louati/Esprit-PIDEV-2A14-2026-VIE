<?php

namespace App\Controllers;

use App\Core\DistressAlertService;
use App\Core\Flash;
use App\Core\Security;

/**
 * Base des pages du Front-Office qui restent publiques (lecture sans compte)
 * mais s'adaptent à l'utilisateur connecté, s'il y en a un.
 *
 * Le Controller de base exige un rôle dès que $allowedRoles n'est pas vide ; ici on veut
 * l'inverse : visiteur autorisé, utilisateur connecté reconnu (rôle relu en base à chaque requête).
 */
abstract class FrontController extends Controller
{
    protected function authorize(): void
    {
        if (!Security::isAuthenticated()) {
            return;
        }

        $user = $this->findUserById((int) $_SESSION['user_id']);
        if ($user === null || $user->getStatus() !== 'active') {
            // Compte supprimé ou bloqué entre-temps : la session n'est plus valide.
            Security::destroySession();
            Security::restartSession();
            return;
        }

        $_SESSION['role'] = $user->getRole();
        $_SESSION['username'] = $user->getFullName();
        $this->user = $user;
    }

    protected function requireLogin(): void
    {
        if ($this->user === null) {
            Flash::set('warning', 'Connectez-vous pour accéder à cette fonctionnalité.');
            $this->redirect('login');
        }
    }

    /** @param string[] $roles */
    protected function requireRole(array $roles, string $message): void
    {
        $this->requireLogin();
        if (!in_array($this->user->getRole(), $roles, true)) {
            Flash::set('error', $message);
            $this->redirect('blog');
        }
    }

    /** Métier IA : repère un besoin de soutien. Le texte est déjà enregistré, l'analyse ne peut pas le bloquer. */
    protected function checkSupport(string $type, int $id, string $texte): void
    {
        $service = new DistressAlertService();
        $message = $service->supportMessage($service->process($type, $id, $this->user->getId(), $texte));
        if ($message !== null) {
            Flash::set('info', $message);
        }
    }

    /** Comme redirect(), avec une ancre (#commentaires) pour revenir à l'endroit où l'utilisateur se trouvait. */
    protected function redirectToAnchor(string $page, array $params, string $anchor): void
    {
        header('Location: index.php?' . http_build_query(['page' => $page] + $params) . '#' . $anchor);
        exit;
    }

    /** Affiche une vue du dossier app/Views/blog/ avec le gabarit public (includes/head, navbar, footer). */
    protected function renderPublic(string $view, array $data = []): void
    {
        $data += [
            'user' => $this->user,
            'role' => $this->user !== null ? $this->user->getRole() : '',
            'csrfToken' => Security::csrfToken(),
            'flashes' => Flash::pull(),
            'currentPage' => $this->page,
            'pageTitle' => $this->title,
        ];
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/blog/' . $view . '.php';
    }
}
