<?php

namespace App\Core;

/** Reçu de don au format PDF (A4). */
final class ReceiptPdf
{
    /**
     * @param array $don      ligne dons (+ event_titre)
     * @param array $donor    ['name' => ..., 'email' => ..., 'kind' => 'Donateur'|'Sponsor']
     * @param ?array $paiement ligne paiements (provider, payment_ref, completed_at) ou null si confirmé manuellement
     */
    public static function build(array $don, array $donor, ?array $paiement): string
    {
        $marine = [27, 59, 90];
        $pink = [194, 24, 106];
        $ink = [20, 38, 61];
        $muted = [122, 140, 163];
        $line = [230, 236, 246];
        $soft = [244, 247, 254];

        $pdf = new SimplePdf();
        $number = donationReceiptNumber($don);
        $issued = $don['confirmed_at'] ?? $don['created_at'];
        $fmt = static fn(?string $d, bool $t = false): string => $d === null || $d === '' ? '—' : date($t ? 'd/m/Y à H:i' : 'd/m/Y', strtotime($d));
        $money = static fn($v): string => number_format((float) $v, 2, ',', ' ') . ' TND';

        // En-tête
        $pdf->rect(0, 0, SimplePdf::W, 120, $marine);
        $pdf->rect(0, 120, SimplePdf::W, 5, $pink);
        $pdf->circle(70, 60, 26, [255, 255, 255]);
        $pdf->text(70, 47, 'V', 30, true, $marine, 'C');
        $pdf->text(110, 38, 'VIE', 26, true, [255, 255, 255]);
        $pdf->text(110, 70, 'Plateforme de santé et bien-être inclusif', 10, false, [214, 226, 240]);
        $pdf->text(110, 85, 'Cancer Care : patients, proches et médecins', 9, false, [214, 226, 240]);
        $pdf->text(SimplePdf::W - 45, 40, 'REÇU DE DON', 18, true, [255, 255, 255], 'R');
        $pdf->text(SimplePdf::W - 45, 66, 'N° ' . $number, 11, true, [255, 200, 226], 'R');
        $pdf->text(SimplePdf::W - 45, 84, 'Émis le ' . $fmt($issued), 10, false, [214, 226, 240], 'R');

        // Montant
        $pdf->rect(45, 150, SimplePdf::W - 90, 92, $soft, $line);
        $pdf->text(65, 166, 'MONTANT DU DON', 9, true, $muted);
        $pdf->text(65, 184, $money($don['montant']), 30, true, $pink);
        $pdf->paragraph(65, 222, SimplePdf::W - 200, 'Arrêté à la somme de : ' . amountInWords($don['montant']) . '.', 9, false, $ink);
        $pdf->rect(SimplePdf::W - 150, 170, 85, 26, [227, 246, 236]);
        $pdf->text(SimplePdf::W - 107.5, 177, 'DON CONFIRMÉ', 9, true, [30, 158, 92], 'C');

        // Détails
        $y = 275;
        $pdf->text(45, $y, 'DÉTAILS', 9, true, $muted);
        $pdf->line(45, $y + 16, SimplePdf::W - 45, $y + 16, $line, 1);
        $y += 28;

        $mode = $paiement !== null
            ? 'Paiement en ligne (' . ucfirst((string) $paiement['provider']) . ')'
            : 'Confirmé par l\'équipe VIE';
        $rows = [
            [$donor['kind'] ?? 'Donateur', (string) $donor['name']],
            ['E-mail', (string) ($donor['email'] !== '' ? $donor['email'] : '—')],
            ['Destination du don', (string) ($don['event_titre'] ?? 'Actions générales de VIE')],
            ['Date du don', $fmt($don['created_at'], true)],
            ['Date de confirmation', $fmt($don['confirmed_at'] ?? null, true)],
            ['Mode de règlement', $mode],
            ['Référence de transaction', $paiement !== null ? (string) $paiement['payment_ref'] : '—'],
        ];
        foreach ($rows as $i => $r) {
            if ($i % 2 === 0) {
                $pdf->rect(45, $y - 6, SimplePdf::W - 90, 26, [250, 251, 254]);
            }
            $pdf->text(60, $y + 1, $r[0], 10, true, $muted);
            $height = $pdf->paragraph(210, $y + 1, SimplePdf::W - 270, $r[1], 10, true, $ink, 1.3);
            $y += max(26, $height + 14);
        }

        if (!empty($don['message'])) {
            $y += 6;
            $pdf->text(45, $y, 'MESSAGE DU DONATEUR', 9, true, $muted);
            $h = $pdf->paragraph(45, $y + 16, SimplePdf::W - 90, '« ' . $don['message'] . ' »', 10, false, $ink);
            $y += 16 + $h + 10;
        }

        // Remerciement
        $y = max($y + 20, 560);
        $pdf->rect(45, $y, SimplePdf::W - 90, 74, [252, 232, 242]);
        $pdf->text(65, $y + 16, 'Merci pour votre générosité', 14, true, $pink);
        $pdf->paragraph(65, $y + 38, SimplePdf::W - 130, 'Grâce à votre soutien, VIE finance des actions de sensibilisation, de dépistage et d\'accompagnement auprès des personnes touchées par le cancer et de leurs proches.', 9.5, false, $ink);

        // Authenticité
        $y += 100;
        $pdf->text(45, $y, 'CODE D\'AUTHENTICITÉ', 8, true, $muted);
        $pdf->text(45, $y + 14, donationReceiptCode($don), 14, true, $marine);
        $pdf->text(SimplePdf::W - 45, $y, 'Document généré automatiquement', 8, true, $muted, 'R');
        $pdf->text(SimplePdf::W - 45, $y + 14, date('d/m/Y H:i'), 10, false, $ink, 'R');

        // Pied de page
        $pdf->line(45, 780, SimplePdf::W - 45, 780, $line, 1);
        $pdf->paragraph(45, 788, SimplePdf::W - 90, 'Ce document atteste de la réception du don. Il ne constitue pas un reçu fiscal. Pour toute question, contactez l\'équipe VIE en indiquant le numéro de reçu et le code d\'authenticité ci-dessus.', 8, false, $muted);

        return $pdf->output('Reçu de don ' . $number, 'VIE');
    }
}
