<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Security;
use App\Core\Validator;

/**
 * Analyses (résultats de laboratoire) jointes à un diagnostic.
 *
 *  - le PATIENT ajoute une analyse à l'un de SES diagnostics, et peut supprimer les siennes ;
 *  - le MÉDECIN qui a rédigé le diagnostic peut les ouvrir et les télécharger ;
 *  - le PROCHE les consulte en lecture seule (page « Analyses ») uniquement si le patient a activé
 *    « Analyses » pour lui et que son accès n'est ni révoqué ni expiré ; il ne voit ni le diagnostic ni le médecin.
 *
 * Les fichiers sont stockés dans storage/analyses (fermé au web par .htaccess) sous un nom
 * aléatoire, et ne sont servis que par la route analyses-download après contrôle d'accès.
 */
class AnalysesController extends Controller
{
    protected string $page = 'diagnostics';
    protected string $title = 'Analyses | VIE';
    protected array $allowedRoles = ['patient', 'medecin', 'proche'];

    private const MAX_SIZE = 5242880; // 5 Mo

    /** Page du proche : analyses du patient, en lecture seule. */
    public function index(): void
    {
        if ($this->user->getRole() !== 'proche') {
            $this->redirect('diagnostics');
        }
        $this->page = 'analyses';
        $this->title = 'Analyses | VIE';

        [$patient, $state] = $this->procheAccess();
        if ($state === 'ok' && !$this->user->isShareDocuments()) {
            $state = 'not-shared';
        }
        $rows = [];
        if ($state === 'ok') {
            $stmt = $this->db->prepare('SELECT id, title, original_name, size_bytes, created_at FROM diagnostic_analyses
                WHERE patient_id = :p ORDER BY created_at DESC, id DESC');
            $stmt->execute(['p' => (int) $patient->getId()]);
            $rows = $stmt->fetchAll();
        }
        $this->render('analyses', ['rows' => $rows, 'state' => $state, 'patient' => $patient]);
    }

    public function add(): void
    {
        if ($this->user->getRole() !== 'patient') {
            $this->forbidden();
        }
        if (!Security::isPost()) {
            $this->redirect('diagnostics');
        }
        if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->fail('Le fichier dépasse la taille maximale acceptée par le serveur (5 Mo maximum).');
        }
        if (!$this->csrfValid()) {
            $this->fail('Jeton de sécurité invalide. Rechargez la page.');
        }

        // L'analyse doit être jointe à l'un des diagnostics du patient connecté.
        $diagnosticId = (int) $this->post('diagnostic_id');
        $stmt = $this->db->prepare('SELECT id FROM diagnostics WHERE id = :id AND patient_id = :p LIMIT 1');
        $stmt->execute(['id' => $diagnosticId, 'p' => $this->user->getId()]);
        if (!$stmt->fetchColumn()) {
            $this->fail('Diagnostic introuvable.');
        }

        $title = $this->post('title');
        if (($m = Validator::text($title, 'Titre', 3, 150)) !== null) {
            $this->fail($m);
        }

        $errors = [];
        $upload = $this->inspectUpload($_FILES['file'] ?? null, $errors);
        if ($upload === null) {
            $this->fail((string) reset($errors));
        }

        $this->store($upload, $diagnosticId, $title);
        Flash::set('success', 'Analyse ajoutée au diagnostic.');
        $this->redirect('diagnostics');
    }

    /** Ouvre (aperçu) ou télécharge une analyse, après contrôle d'accès. */
    public function download(): void
    {
        $row = $this->findAnalysis((int) $this->get('id'));
        if ($row === null || !$this->canView($row)) {
            Flash::set('error', 'Analyse introuvable.');
            $this->redirect($this->home());
        }

        $path = $this->storageDir() . '/' . basename((string) $row['stored_name']);
        if (!is_file($path)) {
            Flash::set('error', 'Le fichier n’est plus disponible sur le serveur.');
            $this->redirect($this->home());
        }

        $name = (string) $row['original_name'];
        $fallback = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?: 'analyse';
        $disposition = $this->get('dl') === '1' ? 'attachment' : 'inline';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $row['mime']);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: ' . $disposition . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    public function delete(): void
    {
        if ($this->user->getRole() !== 'patient') {
            $this->forbidden();
        }
        if (!Security::isPost() || !$this->csrfValid()) {
            $this->fail('Action refusée.');
        }
        $row = $this->findAnalysis((int) $this->post('id'));
        if ($row === null || (int) $row['patient_id'] !== $this->user->getId()) {
            $this->fail('Analyse introuvable.');
        }

        $stmt = $this->db->prepare('DELETE FROM diagnostic_analyses WHERE id = :id AND patient_id = :p');
        $stmt->execute(['id' => (int) $row['id'], 'p' => $this->user->getId()]);
        $path = $this->storageDir() . '/' . basename((string) $row['stored_name']);
        if (is_file($path)) {
            @unlink($path);
        }
        Flash::set('success', 'Analyse supprimée.');
        $this->redirect('diagnostics');
    }

    /* ------------------------------ accès aux données ------------------------------ */

    /** Page de retour selon le rôle : le proche n'a pas accès aux diagnostics. */
    private function home(): string
    {
        return $this->user->getRole() === 'proche' ? 'analyses' : 'diagnostics';
    }

    private function fail(string $message): void
    {
        Flash::set('error', $message);
        $this->redirect($this->home());
    }

    private function findAnalysis(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT a.*, g.doctor_id FROM diagnostic_analyses a JOIN diagnostics g ON g.id = a.diagnostic_id WHERE a.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    private function canView(array $row): bool
    {
        $uid = $this->user->getId();
        $role = $this->user->getRole();
        if ($role === 'patient') {
            return (int) $row['patient_id'] === $uid;
        }
        if ($role === 'proche') {
            [$patient, $state] = $this->procheAccess();
            return $state === 'ok' && $patient !== null && $this->user->isShareDocuments()
                && (int) $patient->getId() === (int) $row['patient_id'];
        }
        // Médecin : seulement les analyses jointes à un diagnostic qu'il a rédigé.
        return (int) $row['doctor_id'] === $uid;
    }

    /* ------------------------------ envoi de fichier ------------------------------ */

    /**
     * Contrôle le fichier envoyé : taille, envoi HTTP réel et type réel d'après les premiers octets
     * (PDF, JPEG ou PNG), sans se fier à l'extension ni au type annoncé par le navigateur.
     */
    private function inspectUpload($file, array &$errors): ?array
    {
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors['file'] = 'Choisissez un fichier.';
            return null;
        }
        $err = (int) $file['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $errors['file'] = 'Fichier trop volumineux (5 Mo maximum).';
            return null;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $errors['file'] = 'L’envoi du fichier a échoué. Réessayez.';
            return null;
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            $errors['file'] = 'Fichier invalide.';
            return null;
        }
        $size = (int) $file['size'];
        if ($size <= 0) {
            $errors['file'] = 'Le fichier est vide.';
            return null;
        }
        if ($size > self::MAX_SIZE) {
            $errors['file'] = 'Fichier trop volumineux (5 Mo maximum).';
            return null;
        }

        $head = (string) file_get_contents($tmp, false, null, 0, 8);
        if (strncmp($head, '%PDF-', 5) === 0) {
            [$ext, $mime] = ['pdf', 'application/pdf'];
        } elseif (strncmp($head, "\xFF\xD8\xFF", 3) === 0) {
            [$ext, $mime] = ['jpg', 'image/jpeg'];
        } elseif (strncmp($head, "\x89PNG\r\n\x1A\n", 8) === 0) {
            [$ext, $mime] = ['png', 'image/png'];
        } else {
            $errors['file'] = 'Format non pris en charge : envoyez un PDF, un JPG ou un PNG.';
            return null;
        }

        $name = basename(str_replace('\\', '/', (string) $file['name']));
        $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', $name) ?? '';
        $name = mb_substr($name, 0, 150);
        if ($name === '') {
            $name = 'analyse.' . $ext;
        }
        return ['tmp' => $tmp, 'ext' => $ext, 'mime' => $mime, 'size' => $size, 'name' => $name];
    }

    private function store(array $upload, int $diagnosticId, string $title): void
    {
        $dir = $this->storageDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('Dossier de stockage impossible à créer.');
        }
        $guard = $dir . '/.htaccess';
        if (!is_file($guard)) {
            @file_put_contents($guard, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }

        $stored = bin2hex(random_bytes(16)) . '.' . $upload['ext'];
        if (!move_uploaded_file($upload['tmp'], $dir . '/' . $stored)) {
            throw new \RuntimeException('Enregistrement du fichier impossible.');
        }

        try {
            $stmt = $this->db->prepare('INSERT INTO diagnostic_analyses (diagnostic_id, patient_id, title, original_name, stored_name, mime, size_bytes)
                VALUES (:diag, :patient, :title, :original, :stored, :mime, :size)');
            $stmt->execute([
                'diag' => $diagnosticId,
                'patient' => $this->user->getId(),
                'title' => $title,
                'original' => $upload['name'],
                'stored' => $stored,
                'mime' => $upload['mime'],
                'size' => $upload['size'],
            ]);
        } catch (\Throwable $e) {
            @unlink($dir . '/' . $stored);
            throw $e;
        }
    }

    private function storageDir(): string
    {
        return dirname(__DIR__, 2) . '/storage/analyses';
    }
}
