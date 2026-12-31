<?php

namespace App\Controllers;

use App\Models\FundingModel;

class DoctorController extends Controller
{
    protected string $page = 'doctor';
    protected string $title = 'Espace médecin | VIE';
    protected array $allowedRoles = ['medecin'];

    public function index(): void
    {
        $uid = $this->user->getId();

        $stats = ['patients' => 0, 'doctors' => 0, 'newPatients' => 0];
        foreach ($this->db->query("SELECT role, COUNT(*) AS c FROM users WHERE status = 'active' AND role IN ('patient', 'medecin') GROUP BY role")->fetchAll() as $row) {
            if ($row['role'] === 'patient') {
                $stats['patients'] = (int) $row['c'];
            } else {
                $stats['doctors'] = (int) $row['c'];
            }
        }
        $stats['newPatients'] = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'patient' AND created_at >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();

        $base = 'SELECT a.id, a.starts_at, a.mode, a.status, p.first_name, p.last_name FROM appointments a JOIN users p ON p.id = a.patient_id WHERE a.doctor_id = :id AND ';

        $stmt = $this->db->prepare($base . "DATE(a.starts_at) = CURDATE() AND a.status IN ('pending','confirmed','done') ORDER BY a.starts_at");
        $stmt->execute(['id' => $uid]);
        $todayList = $stmt->fetchAll();

        $stmt = $this->db->prepare($base . "a.starts_at >= NOW() AND a.status IN ('pending','confirmed') ORDER BY a.starts_at LIMIT 5");
        $stmt->execute(['id' => $uid]);
        $nextList = $stmt->fetchAll();

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = :id AND status = 'pending' AND starts_at >= NOW()");
        $stmt->execute(['id' => $uid]);
        $pendingCount = (int) $stmt->fetchColumn();

        $first = new \DateTimeImmutable('first day of this month 00:00:00');
        $stmt = $this->db->prepare("SELECT DISTINCT DAY(starts_at) AS d FROM appointments WHERE doctor_id = :id
            AND status IN ('pending','confirmed','done') AND starts_at >= :from AND starts_at < :to");
        $stmt->execute(['id' => $uid, 'from' => $first->format('Y-m-d H:i:s'), 'to' => $first->modify('+1 month')->format('Y-m-d H:i:s')]);
        $busyDays = array_map('intval', array_column($stmt->fetchAll(), 'd'));

        $this->render('doctor', [
            'stats' => $stats,
            'calendar' => $this->buildCalendar($busyDays),
            'todayList' => $todayList,
            'nextList' => $nextList,
            'pendingCount' => $pendingCount,
            'community' => FundingModel::widgetData($this->db),
        ]);
    }

    private function buildCalendar(array $busyDays = []): array
    {
        $months = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        $first = new \DateTimeImmutable('first day of this month 00:00:00');
        $daysInMonth = (int) $first->format('t');
        $offset = (int) $first->format('N') - 1;
        $todayDay = (int) date('j');
        $cells = [];

        $previous = $first->modify('-' . $offset . ' days');
        for ($i = 0; $i < $offset; $i++) {
            $cells[] = ['day' => (int) $previous->modify('+' . $i . ' days')->format('j'), 'class' => 'day off'];
        }
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $class = 'day' . ($d === $todayDay ? ' today' : '') . (in_array($d, $busyDays, true) ? ' has' : '');
            $cells[] = ['day' => $d, 'class' => $class];
        }
        $trailing = (7 - (count($cells) % 7)) % 7;
        for ($i = 1; $i <= $trailing; $i++) {
            $cells[] = ['day' => $i, 'class' => 'day off'];
        }

        return [
            'label' => $months[(int) $first->format('n') - 1] . ' ' . $first->format('Y'),
            'cells' => $cells,
        ];
    }
}
