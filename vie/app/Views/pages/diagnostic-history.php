<?php
$role = $user->getRole();
$count = count($timeline);
$first = $timeline[0];
$last = $timeline[$count - 1];
$overallDelta = $last['niveau_gravite'] - $first['niveau_gravite'];
$overall = $count === 1 ? 'initial' : \App\Services\DiagnosticEvolutionService::trend($overallDelta);
$span = $count > 1 ? (int) (new DateTimeImmutable(substr($first['created_at'], 0, 10)))->diff(new DateTimeImmutable(substr($last['created_at'], 0, 10)))->format('%a') : 0;
$backHref = 'index.php?page=diagnostics';
$newHref = 'index.php?page=diagnostics-create&patient_id=' . (int) $patientId;
?>
<div class="page-head">
    <div>
        <h1>Historique évolutif</h1>
        <p><?php echo $role === 'medecin' ? e($patientName) : 'Votre parcours, diagnostic après diagnostic'; ?> · <?php echo $count; ?> fiche<?php echo $count > 1 ? 's' : ''; ?></p>
    </div>
    <div class="page-actions">
        <?php if ($role === 'medecin'): ?><a class="btn btn-primary" href="<?php echo e($newHref); ?>"><svg class="ic"><use href="#i-plus"/></svg>Nouveau suivi</a><?php endif; ?>
        <a class="btn btn-ghost" href="<?php echo e($backHref); ?>">Retour à la liste</a>
    </div>
</div>

<div class="stat-strip">
    <div class="card stat-box"><small class="muted">Gravité actuelle</small><?php echo gravityGauge((int) $last['niveau_gravite']); ?></div>
    <div class="card stat-box"><small class="muted">Évolution globale</small>
        <div><span class="badge <?php echo evolutionBadge($overall); ?>"><?php echo e($count === 1 ? 'Première fiche' : evolutionLabel($overall)); ?></span>
        <?php if ($count > 1): ?><span class="muted"> <?php echo e(gravityDeltaLabel($overallDelta)); ?> depuis le début</span><?php endif; ?></div>
    </div>
    <div class="card stat-box"><small class="muted">Période suivie</small><strong><?php echo $span; ?> jour<?php echo $span > 1 ? 's' : ''; ?></strong></div>
</div>

<?php if ($count > 1): ?>
    <?php
    $w = 640; $h = 150; $left = 46; $right = 24;
    $step = ($w - $left - $right) / ($count - 1);
    $pts = [];
    foreach ($timeline as $i => $t) {
        $pts[] = [round($left + $i * $step, 1), 120 - ($t['niveau_gravite'] - 1) * 30, $t];
    }
    $line = implode(' ', array_map(fn($p) => $p[0] . ',' . $p[1], $pts));
    ?>
    <section class="card" style="margin-bottom:22px">
        <div class="card-head"><div><h2>Courbe de gravité</h2><p class="muted">Plus la courbe descend, plus l'état s'améliore.</p></div></div>
        <div class="chart-scroll">
            <svg class="evo-chart" viewBox="0 0 <?php echo $w; ?> <?php echo $h; ?>" role="img" aria-label="Courbe du niveau de gravité au fil des diagnostics">
                <?php for ($lv = 1; $lv <= 4; $lv++): $y = 120 - ($lv - 1) * 30; ?>
                    <line x1="<?php echo $left; ?>" x2="<?php echo $w - $right; ?>" y1="<?php echo $y; ?>" y2="<?php echo $y; ?>" class="grid"/>
                    <text x="<?php echo $left - 10; ?>" y="<?php echo $y + 4; ?>" text-anchor="end" class="axis"><?php echo $lv; ?></text>
                <?php endfor; ?>
                <polyline points="<?php echo e($line); ?>" class="curve"/>
                <?php foreach ($pts as [$x, $y, $t]): ?>
                    <circle cx="<?php echo $x; ?>" cy="<?php echo $y; ?>" r="6" class="dot g-<?php echo (int) $t['niveau_gravite']; ?>"><title><?php echo e(formatDate($t['created_at']) . ' : ' . gravityLabel((int) $t['niveau_gravite']) . ' (' . $t['niveau_gravite'] . '/4)'); ?></title></circle>
                    <text x="<?php echo $x; ?>" y="144" text-anchor="middle" class="axis"><?php echo e(date('d/m', strtotime($t['created_at']))); ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
    </section>

    <form class="card compare-form" method="get" action="index.php">
        <input type="hidden" name="page" value="diagnostics-compare">
        <div class="card-head"><div><h2>Comparer deux fiches</h2><p class="muted">Gravité, symptômes, traitements et délai écoulé, côte à côte.</p></div></div>
        <div class="form-row">
            <div class="field">
                <label for="cmp-a">Fiche A</label>
                <select id="cmp-a" name="a">
                    <?php foreach ($timeline as $i => $t): ?>
                        <option value="<?php echo (int) $t['id']; ?>" <?php echo $i === $count - 2 ? 'selected' : ''; ?>><?php echo e(formatDate($t['created_at']) . ' · ' . $t['title'] . ' (' . $t['niveau_gravite'] . '/4)'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="cmp-b">Fiche B</label>
                <select id="cmp-b" name="b">
                    <?php foreach ($timeline as $i => $t): ?>
                        <option value="<?php echo (int) $t['id']; ?>" <?php echo $i === $count - 1 ? 'selected' : ''; ?>><?php echo e(formatDate($t['created_at']) . ' · ' . $t['title'] . ' (' . $t['niveau_gravite'] . '/4)'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Comparer</button></div>
    </form>
<?php endif; ?>

<h2 class="section-title">Chronologie</h2>
<ol class="timeline">
    <?php foreach (array_reverse($timeline) as $t): ?>
        <li class="tl-item g-<?php echo (int) $t['niveau_gravite']; ?>">
            <span class="tl-dot" aria-hidden="true"></span>
            <article class="card">
                <div class="card-head">
                    <div>
                        <h3><?php echo e($t['title']); ?></h3>
                        <p class="muted"><?php echo e(formatDate($t['created_at'])); ?> · Dr <?php echo e($t['d_first'] . ' ' . $t['d_last']); ?><?php if ($t['days_since_previous'] !== null): ?> · <?php echo (int) $t['days_since_previous']; ?> jour<?php echo $t['days_since_previous'] > 1 ? 's' : ''; ?> après la fiche précédente<?php endif; ?></p>
                    </div>
                    <div class="tags">
                        <span class="badge <?php echo evolutionBadge($t['trend']); ?>"><?php echo e(evolutionLabel($t['trend'])); ?><?php if ($t['trend'] !== 'initial'): ?> · <?php echo e(gravityDeltaLabel((int) $t['delta'])); ?><?php endif; ?></span>
                        <?php if ($t['cancer_type'] !== null): ?><span class="badge b-pink"><?php echo e($t['cancer_type']); ?></span><?php endif; ?>
                        <?php if ($t['stage'] !== null): ?><span class="badge b-violet"><?php echo e($t['stage']); ?></span><?php endif; ?>
                    </div>
                </div>
                <?php echo gravityGauge((int) $t['niveau_gravite']); ?>
                <p class="pre-line"><?php echo e($t['summary']); ?></p>
                <?php if (!empty($t['symptomes_cles']) || !empty($t['traitement_prescrit'])): ?>
                    <div class="diag-meta">
                        <?php if (!empty($t['symptomes_cles'])): ?><div><small class="muted">Symptômes clés</small><p class="pre-line"><?php echo e($t['symptomes_cles']); ?></p></div><?php endif; ?>
                        <?php if (!empty($t['traitement_prescrit'])): ?><div><small class="muted">Médicaments</small><p class="pre-line"><?php echo e($t['traitement_prescrit']); ?></p></div><?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php $list = $analyses[(int) $t['id']] ?? []; $diagId = (int) $t['id']; require __DIR__ . '/../partials/analyses-block.php'; ?>
                <?php if ($role === 'medecin'): ?>
                    <div class="row-actions"><a class="btn btn-sm btn-soft" href="index.php?page=diagnostics-edit&amp;id=<?php echo (int) $t['id']; ?>">Modifier</a></div>
                <?php endif; ?>
            </article>
        </li>
    <?php endforeach; ?>
</ol>
