<?php

namespace App\Controllers;

use App\Core\Chatbot\ChatService;
use App\Core\Security;

/** API JSON de l'assistant IA (patients, proches, médecins). */
class ChatbotController extends Controller
{
    protected string $page = 'chatbot';
    protected array $allowedRoles = ['patient', 'proche', 'medecin'];

    protected function authorize(): void
    {
        // Appels fetch() : réponse JSON plutôt que redirection HTML.
        if (!Security::isAuthenticated()) {
            $this->json(['error' => 'auth', 'message' => 'Votre session a expiré. Reconnectez-vous.'], 401);
        }
        parent::authorize();
    }

    private function config(): array
    {
        $config = require __DIR__ . '/../../config.php';
        return $config['chatbot'] ?? [];
    }

    /** @return array<string,mixed> */
    private function body(): array
    {
        $raw = (string) file_get_contents('php://input', false, null, 0, 20000);
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    private function csrfFromHeader(): bool
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        return Security::verifyCsrf(is_string($token) ? $token : null);
    }

    public function ask(): void
    {
        $cfg = $this->config();
        if (empty($cfg['enabled'])) {
            $this->json(['error' => 'disabled', 'message' => 'L\'assistant est désactivé.'], 503);
        }
        if (!Security::isPost()) {
            $this->json(['error' => 'method'], 405);
        }
        if (!$this->csrfFromHeader()) {
            $this->json(['error' => 'csrf', 'message' => 'Session expirée : rechargez la page.'], 403);
        }

        $data = $this->body();
        $message = is_string($data['message'] ?? null) ? trim($data['message']) : '';
        $message = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $message);
        if ($message === '') {
            $this->json(['error' => 'empty', 'message' => 'Écrivez votre question.'], 422);
        }
        if (mb_strlen($message) > ChatService::MAX_MESSAGE) {
            $this->json(['error' => 'too_long', 'message' => 'Message trop long (' . ChatService::MAX_MESSAGE . ' caractères maximum).'], 422);
        }

        // Limitation de débit par session (protège le quota gratuit de l'API).
        $max = max(1, (int) ($cfg['rate_limit_max'] ?? 20));
        $window = max(60, (int) ($cfg['rate_limit_window'] ?? 600));
        $now = time();
        $hits = array_values(array_filter((array) ($_SESSION['chatbot_hits'] ?? []), static fn($t) => is_int($t) && $t > $now - $window));
        if (count($hits) >= $max) {
            $wait = max(1, ($hits[0] + $window) - $now);
            $this->json(['error' => 'rate', 'message' => 'Vous avez posé beaucoup de questions. Réessayez dans ' . (int) ceil($wait / 60) . ' min.'], 429);
        }
        $hits[] = $now;
        $_SESSION['chatbot_hits'] = $hits;

        $history = is_array($_SESSION['chatbot_history'] ?? null) ? $_SESSION['chatbot_history'] : [];
        $role = $this->user->getRole();

        // Libère le verrou de session pendant l'appel réseau (ne bloque pas les autres pages de l'utilisateur).
        session_write_close();
        try {
            $result = (new ChatService($this->db, $cfg))->reply($message, $role, $history);
        } catch (\Throwable $e) {
            error_log('Chatbot failure: ' . $e->getMessage());
            ini_set('session.use_cookies', '0');
            session_start();
            $this->json(['error' => 'server', 'message' => 'L\'assistant est momentanément indisponible. Réessayez plus tard.'], 500);
        }

        ini_set('session.use_cookies', '0');
        session_start();
        $history[] = ['role' => 'user', 'content' => $message];
        $history[] = ['role' => 'assistant', 'content' => mb_substr($result['reply'], 0, 1500)];
        $_SESSION['chatbot_history'] = array_slice($history, -ChatService::HISTORY_TURNS);

        $this->json([
            'reply' => $result['reply'],
            'mode' => $result['mode'],
            'lang' => $result['lang'],
            'sources' => $result['sources'],
            'emergency' => $result['emergency'],
            'remaining' => max(0, $max - count($hits)),
        ]);
    }

    public function reset(): void
    {
        if (!Security::isPost() || !$this->csrfFromHeader()) {
            $this->json(['error' => 'csrf'], 403);
        }
        unset($_SESSION['chatbot_history']);
        $this->json(['ok' => true]);
    }
}
