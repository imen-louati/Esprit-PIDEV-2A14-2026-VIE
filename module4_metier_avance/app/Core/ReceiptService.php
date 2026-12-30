<?php

namespace App\Core;

use PDO;

/** Charge un don confirmé et produit son reçu PDF. */
final class ReceiptService
{
    /**
     * @param ?int $ownerId  si renseigné, le don doit appartenir à cet utilisateur (espace donateur).
     * @return ?array{pdf: string, filename: string}  null si le don est introuvable ou non confirmé
     */
    public static function forDonation(PDO $db, int $donId, ?int $ownerId = null): ?array
    {
        $sql = "SELECT d.id, d.evenement_id, d.sponsor_id, d.donateur_id, d.montant, d.status, d.message, d.created_at, d.confirmed_at,
                    e.titre AS event_titre, u.first_name, u.last_name, u.email, s.nom AS sponsor_nom, s.email AS sponsor_email
                FROM dons d
                LEFT JOIN evenements e ON e.id = d.evenement_id
                LEFT JOIN users u ON u.id = d.donateur_id
                LEFT JOIN sponsors s ON s.id = d.sponsor_id
                WHERE d.id = :id" . ($ownerId !== null ? ' AND d.donateur_id = :owner' : '') . ' LIMIT 1';
        $stmt = $db->prepare($sql);
        $params = ['id' => $donId];
        if ($ownerId !== null) {
            $params['owner'] = $ownerId;
        }
        $stmt->execute($params);
        $don = $stmt->fetch();
        if (!$don || $don['status'] !== 'confirmed') {
            return null;
        }

        $stmt = $db->prepare("SELECT provider, payment_ref, completed_at FROM paiements WHERE don_id = :id AND status = 'completed' ORDER BY id DESC LIMIT 1");
        $stmt->execute(['id' => $don['id']]);
        $paiement = $stmt->fetch() ?: null;

        if ($don['sponsor_nom'] !== null) {
            $donor = ['kind' => 'Sponsor', 'name' => $don['sponsor_nom'], 'email' => (string) ($don['sponsor_email'] ?? '')];
        } elseif ($don['first_name'] !== null) {
            $donor = ['kind' => 'Donateur', 'name' => trim($don['first_name'] . ' ' . $don['last_name']), 'email' => (string) $don['email']];
        } else {
            $donor = ['kind' => 'Donateur', 'name' => 'Donateur anonyme', 'email' => ''];
        }

        return [
            'pdf' => ReceiptPdf::build($don, $donor, $paiement),
            'filename' => donationReceiptNumber($don) . '.pdf',
        ];
    }

    public static function send(string $filename, string $pdf, bool $inline = false): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        echo $pdf;
        exit;
    }
}
