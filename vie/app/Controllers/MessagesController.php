<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Mailer;
use App\Core\Pusher;
use App\Core\Security;

class MessagesController extends Controller
{
    protected string $page = 'messages';
    protected string $title = 'Messagerie | VIE';
    protected array $allowedRoles = ['patient', 'medecin', 'proche'];

    private const MAX_LEN = 2000;
    private const PAGE_SIZE = 50;
    private const RATE_PER_MINUTE = 20;

    public function index(): void
    {
        $role = $this->user->getRole();
        $gate = null;
        if ($role === 'proche') {
            [, $state] = $this->procheAccess();
            if ($state === 'none') {
                $gate = 'Votre compte n\'est lié à aucun patient.';
            } elseif ($state === 'revoked') {
                $gate = 'Le patient a révoqué votre accès.';
            } elseif ($state === 'expired') {
                $gate = 'Votre accès a expiré. Demandez au patient de le prolonger.';
            } elseif (!$this->user->isShareMessages()) {
                $gate = 'Le patient n\'a pas activé la messagerie pour vous. Demandez-lui d\'activer l\'option « Messagerie » dans ses autorisations.';
            }
        }

        $conversations = [];
        $targets = [];
        $active = null;
        $messages = [];
        $access = null;

        if ($gate === null) {
            $conversations = $this->listConversations();
            $targets = $this->eligibleTargets();
            $cid = (int) $this->get('c');
            if ($cid > 0) {
                $conv = $this->loadConversation($cid);
                if ($conv !== null && $this->isParticipant($conv)) {
                    $access = $this->access($conv);
                    if ($access['read']) {
                        $this->markRead($cid);
                        $messages = $this->recentMessages($cid);
                        $active = $conv + $this->describe($conv);
                    } else {
                        Flash::set('warning', $access['reason']);
                    }
                } else {
                    Flash::set('error', 'Conversation introuvable.');
                }
            }
        }

        $lastId = $messages === [] ? 0 : (int) end($messages)['id'];

        $this->render('messages', [
            'gate' => $gate,
            'conversations' => $conversations,
            'targets' => $targets,
            'active' => $active,
            'messages' => $messages,
            'access' => $access,
            'lastId' => $lastId,
            'pusherCfg' => Pusher::publicConfig(),
        ], 'messages-scripts');
    }

    public function start(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('messages');
        }

        $targetId = (int) $this->post('target_id');
        $target = null;
        foreach ($this->eligibleTargets() as $t) {
            if ($t['id'] === $targetId) {
                $target = $t;
                break;
            }
        }
        if ($target === null) {
            Flash::set('error', 'Vous ne pouvez pas écrire à cette personne.');
            $this->redirect('messages');
        }

        $uid = $this->user->getId();
        if ($this->user->getRole() === 'medecin') {
            $doctorId = $uid;
            $participantId = $targetId;
        } else {
            $doctorId = $targetId;
            $participantId = $uid;
        }

        $stmt = $this->db->prepare('SELECT id FROM conversations WHERE doctor_id = :d AND participant_id = :p LIMIT 1');
        $stmt->execute(['d' => $doctorId, 'p' => $participantId]);
        $id = $stmt->fetchColumn();

        if ($id === false) {
            $stmt = $this->db->prepare('INSERT INTO conversations (doctor_id, participant_id, patient_id, kind) VALUES (:d, :p, :pa, :k)');
            $stmt->execute(['d' => $doctorId, 'p' => $participantId, 'pa' => $target['patient_id'], 'k' => $target['kind']]);
            $id = (int) $this->db->lastInsertId();
        }

        $this->redirect('messages', ['c' => (int) $id]);
    }

    public function send(): void
    {
        $ajax = $this->isAjax();
        if (!Security::isPost()) {
            $this->fail($ajax, 'Méthode non autorisée.', 405);
        }
        if (!$this->csrfValid()) {
            $this->fail($ajax, 'Jeton de sécurité invalide. Rechargez la page.', 419);
        }

        $cid = (int) $this->post('conversation_id');
        $body = $this->post('body');
        $conv = $this->loadConversation($cid);
        if ($conv === null || !$this->isParticipant($conv)) {
            $this->fail($ajax, 'Conversation introuvable.', 404, $cid);
        }

        $access = $this->access($conv);
        if (!$access['send']) {
            $this->fail($ajax, $access['reason'] !== '' ? $access['reason'] : 'Envoi impossible.', 403, $cid);
        }

        $len = mb_strlen($body);
        if ($len < 1) {
            $this->fail($ajax, 'Écrivez un message.', 422, $cid);
        }
        if ($len > self::MAX_LEN) {
            $this->fail($ajax, 'Message trop long (' . self::MAX_LEN . ' caractères maximum).', 422, $cid);
        }

        $uid = $this->user->getId();
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = :u AND created_at >= (NOW() - INTERVAL 1 MINUTE)');
        $stmt->execute(['u' => $uid]);
        if ((int) $stmt->fetchColumn() >= self::RATE_PER_MINUTE) {
            $this->fail($ajax, 'Trop de messages en peu de temps. Patientez un instant.', 429, $cid);
        }

        $stmt = $this->db->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (:c, :s, :b)');
        $stmt->execute(['c' => $cid, 's' => $uid, 'b' => $body]);
        $id = (int) $this->db->lastInsertId();

        $stmt = $this->db->prepare('UPDATE conversations SET last_message_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $cid]);

        Pusher::trigger('private-conv-' . $cid, 'new-message', ['id' => $id, 'sender_id' => $uid]);
        $this->notifyByEmail($conv, $cid);

        if (!$ajax) {
            $this->redirect('messages', ['c' => $cid]);
        }

        $stmt = $this->db->prepare('SELECT id, sender_id, body, created_at, read_at FROM messages WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $this->json(['ok' => true, 'message' => $this->formatMessage($stmt->fetch())]);
    }

    public function fetch(): void
    {
        $cid = (int) $this->get('conversation_id');
        $conv = $this->loadConversation($cid);
        if ($conv === null || !$this->isParticipant($conv)) {
            $this->json(['ok' => false, 'error' => 'Conversation introuvable.'], 404);
        }
        $access = $this->access($conv);
        if (!$access['read']) {
            $this->json(['ok' => false, 'error' => $access['reason']], 403);
        }

        $after = max(0, (int) $this->get('after'));
        $stmt = $this->db->prepare('SELECT id, sender_id, body, created_at, read_at FROM messages
            WHERE conversation_id = :c AND id > :a ORDER BY id ASC LIMIT 100');
        $stmt->execute(['c' => $cid, 'a' => $after]);
        $messages = array_map(fn($r) => $this->formatMessage($r), $stmt->fetchAll());

        $this->markRead($cid);

        $stmt = $this->db->prepare('SELECT COALESCE(MAX(id), 0) FROM messages WHERE conversation_id = :c AND sender_id = :u AND read_at IS NOT NULL');
        $stmt->execute(['c' => $cid, 'u' => $this->user->getId()]);

        $this->json([
            'ok' => true,
            'messages' => $messages,
            'my_read_id' => (int) $stmt->fetchColumn(),
            'can_send' => $access['send'],
            'reason' => $access['reason'],
        ]);
    }

    /** Autorisation des canaux privés Pusher : seul un participant autorisé obtient une signature. */
    public function auth(): void
    {
        if (!Security::isPost()) {
            $this->json(['ok' => false], 405);
        }
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            $this->json(['ok' => false], 403);
        }
        if (!Pusher::enabled()) {
            $this->json(['ok' => false], 503);
        }

        $socketId = $this->post('socket_id');
        $channel = $this->post('channel_name');
        if (!preg_match('/^\d+\.\d+$/', $socketId) || !preg_match('/^private-conv-(\d+)$/', $channel, $m)) {
            $this->json(['ok' => false], 400);
        }

        $conv = $this->loadConversation((int) $m[1]);
        if ($conv === null || !$this->isParticipant($conv) || !$this->access($conv)['read']) {
            $this->json(['ok' => false], 403);
        }

        $this->json(['auth' => Pusher::authSignature($socketId, $channel)]);
    }

    /* ----------------------------- règles d'accès ----------------------------- */

    private function isParticipant(array $c): bool
    {
        $uid = $this->user->getId();
        return $uid === (int) $c['doctor_id'] || $uid === (int) $c['participant_id'];
    }

    /** @return array{read: bool, send: bool, reason: string} */
    private function access(array $c): array
    {
        if (!$this->isParticipant($c)) {
            return ['read' => false, 'send' => false, 'reason' => 'Conversation indisponible.'];
        }
        $doctor = $this->findUserById((int) $c['doctor_id']);
        $other = $this->findUserById((int) $c['participant_id']);
        if ($doctor === null || $other === null || $doctor->getStatus() !== 'active' || $other->getStatus() !== 'active') {
            return ['read' => false, 'send' => false, 'reason' => 'Un des comptes de cette conversation n\'est plus actif.'];
        }

        $followUp = $this->hasFollowUp((int) $c['doctor_id'], (int) $c['patient_id']);
        $readOnly = 'Aucun rendez-vous confirmé ou terminé : la conversation est en lecture seule.';

        if ($c['kind'] === 'proche') {
            $expires = $other->getAccessExpiresAt();
            $ok = $other->getRole() === 'proche'
                && $other->getPatientId() === (int) $c['patient_id']
                && $other->getAccessRevokedAt() === ''
                && ($expires === '' || $expires >= date('Y-m-d'))
                && $other->isShareMessages();
            if (!$ok) {
                return ['read' => false, 'send' => false, 'reason' => 'Le patient n\'autorise plus cette conversation.'];
            }
            return ['read' => true, 'send' => $followUp, 'reason' => $followUp ? '' : $readOnly];
        }

        return ['read' => true, 'send' => $followUp, 'reason' => $followUp ? '' : $readOnly];
    }

    private function hasFollowUp(int $doctorId, int $patientId): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM appointments WHERE doctor_id = :d AND patient_id = :p AND status IN ('confirmed','done') LIMIT 1");
        $stmt->execute(['d' => $doctorId, 'p' => $patientId]);
        return (bool) $stmt->fetchColumn();
    }

    /** @return list<array{id: int, label: string, sub: string, patient_id: int, kind: string}> */
    private function eligibleTargets(): array
    {
        $role = $this->user->getRole();
        $uid = $this->user->getId();
        $targets = [];

        if ($role === 'medecin') {
            $stmt = $this->db->prepare("SELECT DISTINCT u.id, u.first_name, u.last_name FROM users u
                JOIN appointments a ON a.patient_id = u.id
                WHERE a.doctor_id = :d AND a.status IN ('confirmed','done') AND u.status = 'active' AND u.role = 'patient'
                ORDER BY u.last_name, u.first_name");
            $stmt->execute(['d' => $uid]);
            foreach ($stmt->fetchAll() as $r) {
                $targets[] = ['id' => (int) $r['id'], 'label' => $r['first_name'] . ' ' . $r['last_name'], 'sub' => 'Patient', 'patient_id' => (int) $r['id'], 'kind' => 'patient'];
            }

            $stmt = $this->db->prepare("SELECT DISTINCT pr.id, pr.first_name, pr.last_name, pr.patient_id, pa.first_name AS pa_first, pa.last_name AS pa_last
                FROM users pr
                JOIN users pa ON pa.id = pr.patient_id
                JOIN appointments a ON a.patient_id = pa.id AND a.doctor_id = :d AND a.status IN ('confirmed','done')
                WHERE pr.role = 'proche' AND pr.status = 'active' AND pr.share_messages = 1 AND pr.access_revoked_at IS NULL
                  AND (pr.access_expires_at IS NULL OR pr.access_expires_at >= CURDATE())
                ORDER BY pr.last_name, pr.first_name");
            $stmt->execute(['d' => $uid]);
            foreach ($stmt->fetchAll() as $r) {
                $targets[] = ['id' => (int) $r['id'], 'label' => $r['first_name'] . ' ' . $r['last_name'], 'sub' => 'Proche de ' . $r['pa_first'] . ' ' . $r['pa_last'], 'patient_id' => (int) $r['patient_id'], 'kind' => 'proche'];
            }
            return $targets;
        }

        if ($role === 'patient') {
            $patientId = $uid;
            $kind = 'patient';
        } else {
            [$patient, $state] = $this->procheAccess();
            if ($state !== 'ok' || !$this->user->isShareMessages() || $patient === null) {
                return [];
            }
            $patientId = $patient->getId();
            $kind = 'proche';
        }

        $stmt = $this->db->prepare("SELECT DISTINCT d.id, d.first_name, d.last_name, d.speciality FROM users d
            JOIN appointments a ON a.doctor_id = d.id
            WHERE a.patient_id = :p AND a.status IN ('confirmed','done') AND d.status = 'active' AND d.role = 'medecin'
            ORDER BY d.last_name, d.first_name");
        $stmt->execute(['p' => $patientId]);
        foreach ($stmt->fetchAll() as $r) {
            $targets[] = ['id' => (int) $r['id'], 'label' => 'Dr ' . $r['first_name'] . ' ' . $r['last_name'], 'sub' => (string) $r['speciality'], 'patient_id' => $patientId, 'kind' => $kind];
        }
        return $targets;
    }

    /* ------------------------------- données -------------------------------- */

    private function loadConversation(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT c.*, d.first_name AS d_first, d.last_name AS d_last,
                u.first_name AS u_first, u.last_name AS u_last, p.first_name AS p_first, p.last_name AS p_last
            FROM conversations c
            JOIN users d ON d.id = c.doctor_id
            JOIN users u ON u.id = c.participant_id
            JOIN users p ON p.id = c.patient_id
            WHERE c.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    private function describe(array $c): array
    {
        $doctor = 'Dr ' . trim($c['d_first'] . ' ' . $c['d_last']);
        $participant = trim($c['u_first'] . ' ' . $c['u_last']);
        $patient = trim($c['p_first'] . ' ' . $c['p_last']);

        if ($this->user->getRole() === 'medecin') {
            return ['title' => $participant, 'subtitle' => $c['kind'] === 'proche' ? 'Proche de ' . $patient : 'Patient'];
        }
        return ['title' => $doctor, 'subtitle' => $this->user->getRole() === 'proche' ? 'Médecin de ' . $patient : 'Médecin'];
    }

    private function listConversations(): array
    {
        $uid = $this->user->getId();
        $stmt = $this->db->prepare('SELECT c.id, c.kind, c.doctor_id, c.participant_id, c.patient_id, c.last_message_at, c.created_at,
                d.first_name AS d_first, d.last_name AS d_last, u.first_name AS u_first, u.last_name AS u_last,
                p.first_name AS p_first, p.last_name AS p_last,
                (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> :u1 AND m.read_at IS NULL) AS unread,
                (SELECT m2.body FROM messages m2 WHERE m2.conversation_id = c.id ORDER BY m2.id DESC LIMIT 1) AS last_body
            FROM conversations c
            JOIN users d ON d.id = c.doctor_id
            JOIN users u ON u.id = c.participant_id
            JOIN users p ON p.id = c.patient_id
            WHERE c.doctor_id = :u2 OR c.participant_id = :u3
            ORDER BY COALESCE(c.last_message_at, c.created_at) DESC');
        $stmt->execute(['u1' => $uid, 'u2' => $uid, 'u3' => $uid]);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $access = $this->access($row);
            $row['locked'] = !$access['read'];
            if ($row['locked']) {
                $row['unread'] = 0;
                $row['last_body'] = null;
            }
            $rows[] = $row + $this->describe($row);
        }
        return $rows;
    }

    private function recentMessages(int $cid): array
    {
        $stmt = $this->db->prepare('SELECT * FROM (
                SELECT id, sender_id, body, created_at, read_at FROM messages WHERE conversation_id = :c ORDER BY id DESC LIMIT ' . self::PAGE_SIZE . '
            ) t ORDER BY id ASC');
        $stmt->execute(['c' => $cid]);
        return array_map(fn($r) => $this->formatMessage($r), $stmt->fetchAll());
    }

    private function formatMessage(array $row): array
    {
        $date = new \DateTimeImmutable($row['created_at']);
        $today = new \DateTimeImmutable('today');
        return [
            'id' => (int) $row['id'],
            'sender_id' => (int) $row['sender_id'],
            'mine' => (int) $row['sender_id'] === $this->user->getId(),
            'body' => (string) $row['body'],
            'time' => $date >= $today ? $date->format('H:i') : $date->format('d/m H:i'),
            'read' => $row['read_at'] !== null,
        ];
    }

    /** Marque comme lus les messages de l'autre participant et prévient l'expéditeur en temps réel. */
    private function markRead(int $cid): ?int
    {
        $uid = $this->user->getId();
        $stmt = $this->db->prepare('SELECT MAX(id) FROM messages WHERE conversation_id = :c AND sender_id <> :u AND read_at IS NULL');
        $stmt->execute(['c' => $cid, 'u' => $uid]);
        $max = $stmt->fetchColumn();
        if ($max === null || $max === false) {
            return null;
        }
        $stmt = $this->db->prepare('UPDATE messages SET read_at = NOW() WHERE conversation_id = :c AND sender_id <> :u AND read_at IS NULL AND id <= :m');
        $stmt->execute(['c' => $cid, 'u' => $uid, 'm' => (int) $max]);
        Pusher::trigger('private-conv-' . $cid, 'messages-read', ['reader_id' => $uid, 'up_to' => (int) $max]);
        return (int) $max;
    }

    /** Un seul e-mail par série de messages non lus (jamais le contenu du message). */
    private function notifyByEmail(array $conv, int $cid): void
    {
        try {
            $uid = $this->user->getId();
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM messages WHERE conversation_id = :c AND sender_id = :u AND read_at IS NULL');
            $stmt->execute(['c' => $cid, 'u' => $uid]);
            if ((int) $stmt->fetchColumn() !== 1) {
                return;
            }
            $recipientId = $uid === (int) $conv['doctor_id'] ? (int) $conv['participant_id'] : (int) $conv['doctor_id'];
            $recipient = $this->findUserById($recipientId);
            if ($recipient === null) {
                return;
            }
            $body = 'Bonjour ' . $recipient->getFirstName() . ",\n\n"
                . "Vous avez reçu un nouveau message sur VIE.\n"
                . 'Connectez-vous pour le lire : ' . $this->baseUrl() . "/index.php?page=messages&c=" . $cid . "\n\n"
                . "Pour votre confidentialité, le contenu du message n'est jamais envoyé par e-mail.\n";
            Mailer::send($recipient->getEmail(), 'Nouveau message sur VIE', $body);
        } catch (\Throwable $e) {
            error_log('Message notification failed: ' . $e->getMessage());
        }
    }

    private function baseUrl(): string
    {
        $config = require __DIR__ . '/../../config.php';
        if (!empty($config['app_url'])) {
            return rtrim((string) $config['app_url'], '/');
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
        return $scheme . '://' . $host . $dir;
    }

    /* -------------------------------- utilitaires --------------------------------- */

    private function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    private function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function fail(bool $ajax, string $message, int $code = 400, int $cid = 0): void
    {
        if ($ajax) {
            $this->json(['ok' => false, 'error' => $message], $code);
        }
        Flash::set('error', $message);
        if ($cid > 0) {
            $this->redirect('messages', ['c' => $cid]);
        }
        $this->redirect('messages');
    }
}
