<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Services\GoogleCalendarService;

class GoogleController extends Controller
{
    protected string $page = 'appointments';
    protected string $title = 'Google Agenda | VIE';
    protected array $allowedRoles = ['patient', 'medecin'];

    private function service(): GoogleCalendarService
    {
        return new GoogleCalendarService($this->db);
    }

    /** Étape 1 : redirige vers l'écran de consentement Google. */
    public function connect(): void
    {
        $svc = $this->service();
        if (!$svc->enabled()) {
            Flash::set('error', 'La synchronisation Google Agenda n\'est pas configurée sur ce serveur.');
            $this->redirect('appointments');
        }
        $state = bin2hex(random_bytes(16));
        $_SESSION['google_state'] = $state;
        header('Location: ' . $svc->authUrl($state));
        exit;
    }

    /** Étape 2 : retour de Google avec le code d'autorisation. */
    public function callback(): void
    {
        $expected = (string) ($_SESSION['google_state'] ?? '');
        unset($_SESSION['google_state']);

        if ($this->get('error') !== '') {
            Flash::set('warning', 'Connexion à Google Agenda annulée.');
            $this->redirect('appointments');
        }
        if ($expected === '' || !hash_equals($expected, $this->get('state'))) {
            Flash::set('error', 'Vérification de sécurité échouée. Relancez la connexion.');
            $this->redirect('appointments');
        }
        $code = $this->get('code');
        if ($code === '') {
            Flash::set('error', 'Réponse de Google incomplète.');
            $this->redirect('appointments');
        }

        try {
            $svc = $this->service();
            $svc->saveTokens($this->user->getId(), $svc->exchangeCode($code));
            $r = $svc->syncAllForUser($this->user->getId());
            $msg = 'Google Agenda connecté.';
            if ($r['synced'] > 0) {
                $msg .= ' ' . $r['synced'] . ' rendez-vous ajouté(s) à votre agenda.';
            }
            Flash::set('success', $msg);
            if ($r['errors'] > 0) {
                Flash::set('warning', $r['errors'] . ' rendez-vous n\'ont pas pu être synchronisés. Utilisez « Resynchroniser ».');
            }
        } catch (\Throwable $e) {
            error_log('Google connect failed: ' . $e->getMessage());
            Flash::set('error', 'Connexion à Google impossible : ' . $e->getMessage());
        }
        $this->redirect('appointments');
    }

    public function disconnect(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('appointments');
        }
        $this->service()->disconnect($this->user->getId());
        Flash::set('success', 'Google Agenda déconnecté. Les événements déjà créés restent dans votre agenda Google.');
        $this->redirect('appointments');
    }

    public function resync(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('appointments');
        }
        $svc = $this->service();
        if (!$svc->isConnected($this->user->getId())) {
            Flash::set('warning', 'Google Agenda n\'est pas connecté (la connexion a peut-être expiré). Reconnectez-le.');
            $this->redirect('appointments');
        }
        $r = $svc->syncAllForUser($this->user->getId());
        if ($r['errors'] > 0) {
            Flash::set('warning', 'Synchronisation partielle : ' . $r['synced'] . ' réussi(s), ' . $r['errors'] . ' en erreur.');
        } else {
            Flash::set('success', 'Synchronisation terminée : ' . $r['synced'] . ' rendez-vous à jour, ' . $r['removed'] . ' supprimé(s).');
        }
        $this->redirect('appointments');
    }
}
