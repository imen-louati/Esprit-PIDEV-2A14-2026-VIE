<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Validator;
use App\Services\GoogleCalendarService;

class AppointmentsController extends Controller
{
    protected string $page = 'appointments';
    protected string $title = 'Rendez-vous | VIE';
    protected array $allowedRoles = ['patient', 'medecin', 'proche'];

    private const DURATION = 30;

    public function index(): void
    {
        $this->showIndex();
    }

    private function showIndex(array $errors = [], ?array $old = null): void
    {
        $role = $this->user->getRole();
        $patient = null;
        $state = 'ok';
        $rows = [];

        if ($role === 'proche') {
            [$patient, $state] = $this->procheAccess();
            if ($state === 'ok' && !$this->user->isShareAppointments()) {
                $state = 'not-shared';
            }
            if ($state === 'ok') {
                $rows = $this->fetchAppointments('a.patient_id = :id', $patient->getId(), true);
            }
        } elseif ($role === 'patient') {
            $rows = $this->fetchAppointments('a.patient_id = :id', $this->user->getId());
        } else {
            $rows = $this->fetchAppointments('a.doctor_id = :id', $this->user->getId());
        }

        $now = date('Y-m-d H:i:s');
        $upcoming = [];
        $history = [];
        foreach ($rows as $row) {
            if (in_array($row['status'], ['pending', 'confirmed'], true) && $row['starts_at'] >= $now) {
                $upcoming[] = $row;
            } else {
                $history[] = $row;
            }
        }
        usort($upcoming, fn($a, $b) => strcmp($a['starts_at'], $b['starts_at']));

        $doctors = [];
        if ($role === 'patient') {
            $doctors = $this->db->query("SELECT id, first_name, last_name, speciality, city FROM users WHERE role = 'medecin' AND status = 'active' ORDER BY last_name, first_name")->fetchAll();
        }

        $this->render('appointments', [
            'upcoming' => $upcoming,
            'history' => $history,
            'doctors' => $doctors,
            'patient' => $patient,
            'state' => $state,
            'errors' => $errors,
            'old' => $old ?? ['doctor_id' => '', 'starts_at' => '', 'mode' => 'presentiel', 'reason' => ''],
            'now' => $now,
            'google' => $this->googleState(),
        ]);
    }

    private function fetchAppointments(string $where, int $id, bool $sharedOnly = false): array
    {
        $sql = 'SELECT a.id, a.patient_id, a.starts_at, a.duration_minutes, a.mode, a.reason, a.status, a.meeting_url,
                    ce.sync_status, ce.last_error,
                    p.first_name AS p_first, p.last_name AS p_last,
                    d.first_name AS d_first, d.last_name AS d_last, d.speciality AS d_speciality
                FROM appointments a
                JOIN users p ON p.id = a.patient_id
                JOIN users d ON d.id = a.doctor_id
                LEFT JOIN calendar_events ce ON ce.appointment_id = a.id AND ce.user_id = :me
                WHERE ' . $where . ($sharedOnly ? " AND a.status IN ('confirmed','done')" : '') . '
                ORDER BY a.starts_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id, 'me' => $this->user->getId()]);
        return $stmt->fetchAll();
    }

    public function create(): void
    {
        $this->requirePost();
        if ($this->user->getRole() !== 'patient') {
            $this->forbidden();
        }

        $old = [
            'doctor_id' => $this->post('doctor_id'),
            'starts_at' => $this->post('starts_at'),
            'mode' => $this->post('mode') !== '' ? $this->post('mode') : 'presentiel',
            'reason' => $this->post('reason'),
        ];

        if (!$this->csrfValid()) {
            $this->showIndex(['_form' => 'Jeton de sécurité invalide. Rechargez la page.'], $old);
            return;
        }

        $errors = [];
        $doctorId = (int) $old['doctor_id'];
        if ($doctorId <= 0 || !$this->activeDoctorExists($doctorId)) {
            $errors['doctor_id'] = 'Choisissez un médecin dans la liste.';
        }
        if (($m = Validator::appointmentDateTime($old['starts_at'])) !== null) {
            $errors['starts_at'] = $m;
        }
        if (!in_array($old['mode'], Validator::APPOINTMENT_MODES, true)) {
            $errors['mode'] = 'Mode de consultation invalide.';
        }
        if (($m = Validator::reason($old['reason'])) !== null) {
            $errors['reason'] = $m;
        }

        $start = $end = '';
        if ($errors === []) {
            $startDt = Validator::parseDateTime($old['starts_at']);
            $start = $startDt->format('Y-m-d H:i:s');
            $end = $startDt->modify('+' . self::DURATION . ' minutes')->format('Y-m-d H:i:s');
            if ($this->hasOverlap('doctor_id', $doctorId, $start, $end)) {
                $errors['starts_at'] = 'Ce créneau n\'est pas disponible pour ce médecin.';
            } elseif ($this->hasOverlap('patient_id', $this->user->getId(), $start, $end)) {
                $errors['starts_at'] = 'Vous avez déjà un rendez-vous sur ce créneau.';
            } elseif ($this->googleBusy($doctorId, $startDt) === true) {
                $errors['starts_at'] = 'Ce créneau n\'est pas disponible pour ce médecin.';
            }
        }

        if ($errors !== []) {
            $this->showIndex($errors, $old);
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO appointments (patient_id, doctor_id, starts_at, duration_minutes, mode, reason, meeting_url, status)
            VALUES (:patient, :doctor, :starts, :duration, :mode, :reason, :meeting, \'pending\')');
        $stmt->execute([
            'patient' => $this->user->getId(),
            'doctor' => $doctorId,
            'starts' => $start,
            'duration' => self::DURATION,
            'mode' => $old['mode'],
            'reason' => $old['reason'],
            'meeting' => $old['mode'] === 'teleconsultation' ? $this->newMeetingUrl() : null,
        ]);

        if ($this->googleBusy($this->user->getId(), $startDt) === true) {
            Flash::set('warning', 'Attention : ce créneau est déjà occupé dans votre agenda Google.');
        }
        Flash::set('success', 'Demande envoyée. Le médecin doit la confirmer.');
        $this->redirect('appointments');
    }

    public function setStatus(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('appointments');
        }

        $role = $this->user->getRole();
        if (!in_array($role, ['patient', 'medecin'], true)) {
            $this->forbidden();
        }

        $column = $role === 'patient' ? 'patient_id' : 'doctor_id';
        $stmt = $this->db->prepare('SELECT id, status, starts_at, mode, meeting_url FROM appointments WHERE id = :id AND ' . $column . ' = :uid LIMIT 1');
        $stmt->execute(['id' => (int) $this->post('id'), 'uid' => $this->user->getId()]);
        $appt = $stmt->fetch();

        $rules = [
            'patient' => ['cancel' => [['pending', 'confirmed'], 'cancelled']],
            'medecin' => [
                'confirm' => [['pending'], 'confirmed'],
                'decline' => [['pending'], 'declined'],
                'cancel' => [['confirmed'], 'cancelled'],
                'done' => [['confirmed'], 'done'],
            ],
        ];
        $action = $this->post('do');

        if (!$appt || !isset($rules[$role][$action])) {
            Flash::set('error', 'Action impossible.');
            $this->redirect('appointments');
        }

        [$from, $to] = $rules[$role][$action];
        if (!in_array($appt['status'], $from, true)) {
            Flash::set('warning', 'Ce rendez-vous ne peut plus être modifié de cette façon.');
            $this->redirect('appointments');
        }
        if ($action === 'done' && $appt['starts_at'] > date('Y-m-d H:i:s')) {
            Flash::set('warning', 'Vous ne pouvez clôturer qu\'une consultation déjà commencée.');
            $this->redirect('appointments');
        }

        if ($action === 'confirm') {
            if ($appt['mode'] === 'teleconsultation' && empty($appt['meeting_url'])) {
                $stmt = $this->db->prepare('UPDATE appointments SET meeting_url = :u WHERE id = :id');
                $stmt->execute(['u' => $this->newMeetingUrl(), 'id' => $appt['id']]);
            }
            if ($this->googleBusy($this->user->getId(), new \DateTimeImmutable($appt['starts_at'])) === true) {
                Flash::set('warning', 'Attention : ce créneau est déjà occupé dans votre agenda Google.');
            }
        }

        $stmt = $this->db->prepare('UPDATE appointments SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $to, 'id' => $appt['id']]);

        $this->syncGoogle((int) $appt['id']);

        Flash::set('success', 'Rendez-vous mis à jour : ' . mb_strtolower(appointmentStatusLabel($to)) . '.');
        $this->redirect('appointments');
    }

    /** Export .ics : ajout à n'importe quel agenda (Google, Apple, Outlook) sans connexion OAuth. */
    public function ics(): void
    {
        if (!in_array($this->user->getRole(), ['patient', 'medecin'], true)) {
            $this->forbidden();
        }
        $stmt = $this->db->prepare("SELECT id, starts_at, duration_minutes, mode, meeting_url FROM appointments
            WHERE id = :id AND (patient_id = :a OR doctor_id = :b) AND status = 'confirmed' LIMIT 1");
        $uid = $this->user->getId();
        $stmt->execute(['id' => (int) $this->get('id'), 'a' => $uid, 'b' => $uid]);
        $appt = $stmt->fetch();
        if (!$appt) {
            Flash::set('error', 'Rendez-vous introuvable ou non confirmé.');
            $this->redirect('appointments');
        }

        $utc = new \DateTimeZone('UTC');
        $start = (new \DateTimeImmutable($appt['starts_at']))->setTimezone($utc);
        $end = $start->modify('+' . (int) $appt['duration_minutes'] . ' minutes');
        $esc = fn(string $t): string => str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $t);
        $remote = $appt['mode'] === 'teleconsultation' && !empty($appt['meeting_url']);
        $description = 'Rendez-vous géré sur VIE.' . ($remote ? ' Visioconférence : ' . $appt['meeting_url'] : '');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//VIE//Rendez-vous//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:vie-appointment-' . (int) $appt['id'] . '@vie.tn',
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . $start->format('Ymd\THis\Z'),
            'DTEND:' . $end->format('Ymd\THis\Z'),
            'SUMMARY:' . $esc('Consultation médicale (VIE)'),
            'DESCRIPTION:' . $esc($description),
        ];
        if ($remote) {
            $lines[] = 'LOCATION:' . $esc((string) $appt['meeting_url']);
        }
        array_push($lines, 'BEGIN:VALARM', 'TRIGGER:-PT1H', 'ACTION:DISPLAY', 'DESCRIPTION:Rappel de consultation', 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR');

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="rendez-vous-vie-' . (int) $appt['id'] . '.ics"');
        $folded = [];
        foreach ($lines as $line) {
            while (strlen($line) > 74) {
                $chunk = mb_strcut($line, 0, 74, 'UTF-8');
                $folded[] = $chunk;
                $line = ' ' . substr($line, strlen($chunk));
            }
            $folded[] = $line;
        }
        echo implode("\r\n", $folded) . "\r\n";
        exit;
    }

    /** Lien Jitsi Meet : gratuit, sans clé d'API, nom de salle imprévisible. */
    private function newMeetingUrl(): string
    {
        return 'https://meet.jit.si/VIE-' . bin2hex(random_bytes(10));
    }

    private function googleState(): ?array
    {
        if (!in_array($this->user->getRole(), ['patient', 'medecin'], true)) {
            return null;
        }
        try {
            $svc = new GoogleCalendarService($this->db);
            $uid = $this->user->getId();
            return ['enabled' => $svc->enabled(), 'connected' => $svc->isConnected($uid), 'since' => $svc->connectedSince($uid)];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** true = occupé dans l'agenda Google, false = libre, null = inconnu (jamais bloquant). */
    private function googleBusy(int $userId, \DateTimeImmutable $start): ?bool
    {
        try {
            $svc = new GoogleCalendarService($this->db);
            if (!$svc->enabled() || !$svc->isConnected($userId)) {
                return null;
            }
            return $svc->isBusy($userId, $start, $start->modify('+' . self::DURATION . ' minutes'));
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function syncGoogle(int $appointmentId): void
    {
        try {
            $svc = new GoogleCalendarService($this->db);
            if ($svc->enabled()) {
                $svc->syncAppointment($appointmentId);
            }
        } catch (\Throwable $e) {
            error_log('Google sync skipped: ' . $e->getMessage());
        }
    }

    private function activeDoctorExists(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE id = :id AND role = 'medecin' AND status = 'active' LIMIT 1");
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetch();
    }

    private function hasOverlap(string $column, int $id, string $start, string $end): bool
    {
        $column = $column === 'doctor_id' ? 'doctor_id' : 'patient_id';
        $stmt = $this->db->prepare("SELECT 1 FROM appointments WHERE $column = :id AND status IN ('pending','confirmed')
            AND starts_at < :end AND DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE) > :start LIMIT 1");
        $stmt->execute(['id' => $id, 'start' => $start, 'end' => $end]);
        return (bool) $stmt->fetchColumn();
    }
}
