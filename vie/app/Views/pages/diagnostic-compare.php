<?php
$role = $user->getRole();
$a = $cmp['a'];
$b = $cmp['b'];
$g = $cmp['gravity'];
$backHref = $role === 'medecin' ? 'index.php?page=diagnostics-history&patient_id=' . (int) $patientId : 'index.php?page=diagnostics-history';

$chips = function (array $items, string $class, string $empty): string {
    if ($items === []) {
        return '<span class="muted">' . e($empty) . '</span>';
    }
    $out = '<div class="chips">';
    foreach ($items as $item) {
        $out .= '<span class="chip ' . $class . '">' . e($item) . '</span>';
    }
    return $out . '</div>';
};
?>
<div class="page-head">
    <div>
        <h1>Comparaison de diagnostics</h1>
        <p><?php echo e(formatDate($a['created_at'])); ?> → <?php echo e(formatDate($b['created_at'])); ?> · <?php echo (int) $cmp['days']; ?> jour<?php echo $cmp['days'] > 1 ? 's' : ''; ?> d'écart</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e($backHref); ?>">Retour à l'historique</a></div>
</div>

<div class="stat-strip">
    <div class="card stat-box">
        <small class="muted">Évolution de la gravité</small>
        <div><span class="badge <?php echo evolutionBadge($g['trend']); ?>"><?php echo e(evolutionLabel($g['trend'])); ?></span>
        <span class="muted"> <?php echo e($g['from_label']); ?> (<?php echo (int) $g['from']; ?>) → <?php echo e($g['to_label']); ?> (<?php echo (int) $g['to']; ?>) · <?php echo e(gravityDeltaLabel((int) $g['delta'])); ?></span></div>
    </div>
    <div class="card stat-box"><small class="muted">Délai écoulé</small><strong><?php echo (int) $cmp['days']; ?> jour<?php echo $cmp['days'] > 1 ? 's' : ''; ?></strong></div>
    <div class="card stat-box"><small class="muted">Symptômes</small><span><?php echo count($cmp['symptoms']['disparus']); ?> disparu(s) · <?php echo count($cmp['symptoms']['nouveaux']); ?> nouveau(x)</span></div>
</div>

<div class="card">
    <div class="table-scroll">
        <table class="compare-table">
            <thead>
                <tr>
                    <th scope="col">Critère</th>
                    <th scope="col">Fiche A · antérieure<br><span class="muted"><?php echo e(formatDate($a['created_at'])); ?></span></th>
                    <th scope="col">Fiche B · plus récente<br><span class="muted"><?php echo e(formatDate($b['created_at'])); ?></span></th>
                </tr>
            </thead>
            <tbody>
                <tr><th scope="row">Titre</th><td><?php echo e($a['title']); ?><br><small class="muted">Dr <?php echo e($a['d_first'] . ' ' . $a['d_last']); ?></small></td><td><?php echo e($b['title']); ?><br><small class="muted">Dr <?php echo e($b['d_first'] . ' ' . $b['d_last']); ?></small></td></tr>
                <tr><th scope="row">Gravité</th><td><?php echo gravityGauge((int) $g['from']); ?></td><td><?php echo gravityGauge((int) $g['to']); ?></td></tr>
                <tr><th scope="row">Type / stade</th>
                    <td><?php echo e(trim(($a['cancer_type'] ?? '—') . ' · ' . ($a['stage'] ?? '—'))); ?></td>
                    <td><?php echo e(trim(($b['cancer_type'] ?? '—') . ' · ' . ($b['stage'] ?? '—'))); ?></td></tr>
                <tr><th scope="row">Symptômes</th>
                    <td><p class="pre-line"><?php echo e($a['symptomes_cles'] ?? '—'); ?></p></td>
                    <td><p class="pre-line"><?php echo e($b['symptomes_cles'] ?? '—'); ?></p></td></tr>
                <tr><th scope="row">Médicaments</th>
                    <td><p class="pre-line"><?php echo e($a['traitement_prescrit'] ?? '—'); ?></p></td>
                    <td><p class="pre-line"><?php echo e($b['traitement_prescrit'] ?? '—'); ?></p></td></tr>
                <tr><th scope="row">Observations</th>
                    <td><p class="pre-line"><?php echo e($a['summary']); ?></p></td>
                    <td><p class="pre-line"><?php echo e($b['summary']); ?></p></td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="grid cols-2 diff-grid">
    <section class="card">
        <h2>Symptômes</h2>
        <h3 class="diff-title">Disparus</h3><?php echo $chips($cmp['symptoms']['disparus'], 'chip-good', 'Aucun'); ?>
        <h3 class="diff-title">Persistants</h3><?php echo $chips($cmp['symptoms']['persistants'], 'chip-neutral', 'Aucun'); ?>
        <h3 class="diff-title">Nouveaux</h3><?php echo $chips($cmp['symptoms']['nouveaux'], 'chip-bad', 'Aucun'); ?>
    </section>
    <section class="card">
        <h2>Médicaments</h2>
        <h3 class="diff-title">Arrêtés</h3><?php echo $chips($cmp['treatments']['arretes'], 'chip-neutral', 'Aucun'); ?>
        <h3 class="diff-title">Maintenus</h3><?php echo $chips($cmp['treatments']['maintenus'], 'chip-good', 'Aucun'); ?>
        <h3 class="diff-title">Ajoutés</h3><?php echo $chips($cmp['treatments']['ajoutes'], 'chip-info', 'Aucun'); ?>
    </section>
</div>
