<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\FundingValidator;
use App\Core\Payment\PaymentService;
use App\Core\Security;
use App\Models\FundingModel;

class CommunityController extends Controller
{
    protected string $page = 'community';
    protected string $title = 'Événements et dons | VIE';
    protected array $allowedRoles = ['patient', 'proche', 'medecin'];

    private const MAX_PENDING_EVENTS = 3;
    private const MAX_PENDING_DONATIONS = 5;

    public function index(): void
    {
        $userId = $this->user->getId();
        $q = mb_substr($this->get('q'), 0, 100);
        $type = $this->get('type');
        if (!array_key_exists($type, FundingValidator::EVENT_TYPES)) {
            $type = '';
        }

        $stmt = $this->db->prepare(
            'SELECT id, titre, type, event_date, lieu, status FROM evenements WHERE created_by = :id ORDER BY id DESC LIMIT 10'
        );
        $stmt->execute(['id' => $userId]);
        $myEvents = $stmt->fetchAll();

        $stmt = $this->db->prepare(
            'SELECT d.id, d.montant, d.status, d.created_at, e.titre AS event_titre
             FROM dons d LEFT JOIN evenements e ON e.id = d.evenement_id
             WHERE d.donateur_id = :id ORDER BY d.id DESC LIMIT 10'
        );
        $stmt->execute(['id' => $userId]);
        $myDonations = $stmt->fetchAll();

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(montant), 0) FROM dons WHERE donateur_id = :id AND status = 'confirmed'");
        $stmt->execute(['id' => $userId]);
        $myTotal = (float) $stmt->fetchColumn();

        $this->render('community', [
            'upcoming' => FundingModel::searchUpcoming($this->db, $q, $type, 30),
            'filters' => ['q' => $q, 'type' => $type],
            'registeredIds' => FundingModel::registeredEventIds($this->db, $userId),
            'myRegistrations' => FundingModel::myRegistrations($this->db, $userId, 8),
            'past' => FundingModel::pastEvents($this->db, 4),
            'sponsors' => FundingModel::activeSponsors($this->db, 24),
            'myEvents' => $myEvents,
            'myDonations' => $myDonations,
            'myTotal' => $myTotal,
            'totalCollected' => FundingModel::totalConfirmed($this->db),
            'onlineEnabled' => PaymentService::make($this->db) !== null,
        ]);
    }

    public function show(): void
    {
        $event = FundingModel::findEvent($this->db, (int) $this->get('id'));
        if ($event === null || $event['status'] !== 'published') {
            Flash::set('error', 'Événement introuvable ou non publié.');
            $this->redirect('community');
        }

        $isPast = $event['event_date'] < date('Y-m-d H:i:s');
        $registered = FundingModel::isRegistered($this->db, (int) $event['id'], $this->user->getId());
        $left = seatsLeft($event);

        $this->title = $event['titre'] . ' | VIE';
        $this->render('event-view', [
            'event' => $event,
            'sponsors' => FundingModel::eventSponsors($this->db, (int) $event['id']),
            'isPast' => $isPast,
            'registered' => $registered,
            'isFull' => $left !== null && $left === 0,
            'onlineEnabled' => PaymentService::make($this->db) !== null,
        ]);
    }

    public function register(): void
    {
        $this->requirePost();
        $eventId = (int) $this->post('id');
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('community');
        }

        $userId = $this->user->getId();
        try {
            $this->db->beginTransaction();
            // Verrou sur la ligne de l'événement : deux inscriptions simultanées ne dépassent pas la capacité.
            $stmt = $this->db->prepare('SELECT id, titre, capacite, status, event_date FROM evenements WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $eventId]);
            $event = $stmt->fetch();

            if (!$event || $event['status'] !== 'published' || $event['event_date'] < date('Y-m-d H:i:s')) {
                $this->db->rollBack();
                Flash::set('error', 'Cet événement n\'accepte plus d\'inscriptions.');
                $this->redirect('community');
            }

            $stmt = $this->db->prepare('SELECT 1 FROM inscriptions WHERE evenement_id = :e AND user_id = :u LIMIT 1');
            $stmt->execute(['e' => $eventId, 'u' => $userId]);
            if ($stmt->fetchColumn()) {
                $this->db->rollBack();
                Flash::set('warning', 'Vous êtes déjà inscrit à cet événement.');
                $this->redirect('event-view', ['id' => $eventId]);
            }

            if ($event['capacite'] !== null) {
                $stmt = $this->db->prepare('SELECT COUNT(*) FROM inscriptions WHERE evenement_id = :e');
                $stmt->execute(['e' => $eventId]);
                if ((int) $stmt->fetchColumn() >= (int) $event['capacite']) {
                    $this->db->rollBack();
                    Flash::set('warning', 'Désolé, cet événement est complet.');
                    $this->redirect('event-view', ['id' => $eventId]);
                }
            }

            $stmt = $this->db->prepare('INSERT INTO inscriptions (evenement_id, user_id) VALUES (:e, :u)');
            $stmt->execute(['e' => $eventId, 'u' => $userId]);
            $this->db->commit();
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Register event failed: ' . $e->getMessage());
            Flash::set('error', 'Erreur lors de l\'inscription.');
            $this->redirect('community');
        }

        Flash::set('success', 'Inscription confirmée : « ' . $event['titre'] . ' ». Ajoutez-la à votre agenda depuis la fiche de l\'événement.');
        $this->redirect('event-view', ['id' => $eventId]);
    }

    public function unregister(): void
    {
        $this->requirePost();
        $eventId = (int) $this->post('id');
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('community');
        }

        $stmt = $this->db->prepare('DELETE FROM inscriptions WHERE evenement_id = :e AND user_id = :u');
        $stmt->execute(['e' => $eventId, 'u' => $this->user->getId()]);
        if ($stmt->rowCount() > 0) {
            Flash::set('success', 'Votre inscription a été annulée.');
        } else {
            Flash::set('warning', 'Aucune inscription à annuler.');
        }
        $this->redirect('event-view', ['id' => $eventId]);
    }

    /** Fichier .ics (Google Agenda, Outlook, Apple Calendar) d'un événement publié. */
    public function ics(): void
    {
        $event = FundingModel::findEvent($this->db, (int) $this->get('id'));
        if ($event === null || $event['status'] !== 'published') {
            Flash::set('error', 'Événement introuvable ou non publié.');
            $this->redirect('community');
        }

        $esc = static fn(string $v): string => str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'], $v);
        $start = new \DateTimeImmutable($event['event_date']);
        $end = $start->modify('+2 hours');
        $utc = new \DateTimeZone('UTC');
        $fmt = 'Ymd\THis\Z';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//VIE//Evenements//FR',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:evenement-' . (int) $event['id'] . '@vie.tn',
            'DTSTAMP:' . gmdate($fmt),
            'DTSTART:' . $start->setTimezone($utc)->format($fmt),
            'DTEND:' . $end->setTimezone($utc)->format($fmt),
            'SUMMARY:' . $esc($event['titre']),
            'DESCRIPTION:' . $esc(mb_substr($event['description'], 0, 500)),
            'LOCATION:' . $esc($event['lieu']),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="evenement-vie-' . (int) $event['id'] . '.ics"');
        echo implode("\r\n", $lines) . "\r\n";
        exit;
    }

    public function propose(): void
    {
        $form = ['titre' => '', 'type' => 'sensibilisation', 'description' => '', 'event_date' => '', 'lieu' => ''];
        $errors = [];

        if (Security::isPost()) {
            foreach (array_keys($form) as $key) {
                $form[$key] = $this->post($key);
            }
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = $this->validateProposal($form);
                if ($errors === [] && $this->countPending('evenements', 'created_by') >= self::MAX_PENDING_EVENTS) {
                    $errors['_form'] = 'Vous avez déjà ' . self::MAX_PENDING_EVENTS . ' propositions en attente de validation. Attendez la réponse de l\'équipe VIE.';
                }
                if ($errors === []) {
                    try {
                        $stmt = $this->db->prepare(
                            "INSERT INTO evenements (titre, type, description, event_date, lieu, status, created_by)
                             VALUES (:titre, :type, :description, :event_date, :lieu, 'pending', :created_by)"
                        );
                        $stmt->execute([
                            'titre' => $form['titre'],
                            'type' => $form['type'],
                            'description' => $form['description'],
                            'event_date' => FundingValidator::toSqlDateTime($form['event_date']),
                            'lieu' => $form['lieu'],
                            'created_by' => $this->user->getId(),
                        ]);
                        Flash::set('success', 'Votre proposition « ' . $form['titre'] . ' » a été envoyée. Elle sera publiée après validation par l\'équipe VIE.');
                        $this->redirect('community');
                    } catch (\PDOException $e) {
                        error_log('Propose event failed: ' . $e->getMessage());
                        $errors['_form'] = 'Erreur lors de l\'envoi de la proposition.';
                    }
                }
            }
        }

        $this->title = 'Proposer un événement | VIE';
        $this->render('event-propose', ['form' => $form, 'errors' => $errors, 'types' => FundingValidator::EVENT_TYPES]);
    }

    public function withdraw(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('community');
        }

        $stmt = $this->db->prepare("DELETE FROM evenements WHERE id = :id AND created_by = :user AND status = 'pending'");
        $stmt->execute(['id' => (int) $this->post('id'), 'user' => $this->user->getId()]);
        if ($stmt->rowCount() > 0) {
            Flash::set('success', 'Votre proposition a été retirée.');
        } else {
            Flash::set('error', 'Seule une proposition en attente que vous avez créée peut être retirée.');
        }
        $this->redirect('community');
    }

    public function donate(): void
    {
        $upcoming = FundingModel::upcomingEvents($this->db, 50);
        $onlineEnabled = PaymentService::make($this->db) !== null;
        $form = ['evenement_id' => $this->get('event'), 'montant' => '', 'message' => '', 'mode' => $onlineEnabled ? 'online' : 'later'];
        $errors = [];

        if (Security::isPost()) {
            foreach (array_keys($form) as $key) {
                $form[$key] = $this->post($key);
            }
            if (!$onlineEnabled || !in_array($form['mode'], ['online', 'later'], true)) {
                $form['mode'] = 'later';
            }
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $eventId = null;
                if ($form['evenement_id'] !== '') {
                    $event = ctype_digit($form['evenement_id']) ? FundingModel::findPublishedUpcomingEvent($this->db, (int) $form['evenement_id']) : null;
                    if ($event === null) {
                        $errors['evenement_id'] = 'Cet événement n\'accepte plus de dons.';
                    } else {
                        $eventId = (int) $event['id'];
                    }
                }
                if (($m = FundingValidator::amount($form['montant'])) !== null) {
                    $errors['montant'] = $m;
                }
                if (($m = FundingValidator::message($form['message'])) !== null) {
                    $errors['message'] = $m;
                }
                if ($errors === [] && $this->countPending('dons', 'donateur_id') >= self::MAX_PENDING_DONATIONS) {
                    $errors['_form'] = 'Vous avez déjà ' . self::MAX_PENDING_DONATIONS . ' dons en attente de confirmation. Attendez leur traitement avant d\'en déclarer un nouveau.';
                }
                if ($errors === []) {
                    try {
                        $stmt = $this->db->prepare(
                            "INSERT INTO dons (evenement_id, donateur_id, montant, message, status) VALUES (:evenement_id, :donateur_id, :montant, :message, 'pending')"
                        );
                        $stmt->execute([
                            'evenement_id' => $eventId,
                            'donateur_id' => $this->user->getId(),
                            'montant' => FundingValidator::normalizeAmount($form['montant']),
                            'message' => $this->nullIfEmpty($form['message']),
                        ]);
                        $donationId = (int) $this->db->lastInsertId();
                        if ($form['mode'] === 'online') {
                            $this->redirect('donate-checkout', ['id' => $donationId]);
                        }
                        Flash::set('success', 'Merci ! Votre don de ' . formatMoney(FundingValidator::normalizeAmount($form['montant'])) . ' est enregistré. L\'équipe VIE vous contactera pour le règlement et le confirmera.');
                        $this->redirect('community');
                    } catch (\PDOException $e) {
                        error_log('Donation failed: ' . $e->getMessage());
                        $errors['_form'] = 'Erreur lors de l\'enregistrement du don.';
                    }
                }
            }
        }

        $this->title = 'Faire un don | VIE';
        $this->render('donate', ['form' => $form, 'errors' => $errors, 'events' => $upcoming, 'onlineEnabled' => $onlineEnabled]);
    }

    private function validateProposal(array $form): array
    {
        $errors = [];
        if (($m = FundingValidator::title($form['titre'])) !== null) {
            $errors['titre'] = $m;
        }
        if (($m = FundingValidator::eventType($form['type'])) !== null) {
            $errors['type'] = $m;
        }
        if (($m = FundingValidator::description($form['description'])) !== null) {
            $errors['description'] = $m;
        }
        if (($m = FundingValidator::dateTime($form['event_date'], true)) !== null) {
            $errors['event_date'] = $m;
        }
        if (($m = FundingValidator::place($form['lieu'])) !== null) {
            $errors['lieu'] = $m;
        }
        return $errors;
    }

    private function countPending(string $table, string $ownerColumn): int
    {
        $allowed = ['evenements' => 'created_by', 'dons' => 'donateur_id'];
        if (($allowed[$table] ?? null) !== $ownerColumn) {
            throw new \InvalidArgumentException('Table ou colonne non autorisée.');
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $ownerColumn . " = :id AND status = 'pending'");
        $stmt->execute(['id' => $this->user->getId()]);
        return (int) $stmt->fetchColumn();
    }
}
