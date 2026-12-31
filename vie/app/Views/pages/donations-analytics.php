<?php
use App\Core\SvgChart;

$k = $a['kpi'];
$m = $a['monthly'];
$fc = $m['forecast'];
$palette = SvgChart::PALETTE;

// Barres de prévision (mois en cours + mois suivant) ajoutées au graphique.
$extraLabels = [];
$extraValues = [];
if ($fc['next'] !== null) {
    $extraLabels[] = $m['nextLabel'] . ' *';
    $extraValues[] = $fc['next'];
}

$statusMap = [
    'reached' => ['Objectif atteint', 'b-green'],
    'on_track' => ['Sur la bonne voie', 'b-green'],
    'watch' => ['À surveiller', 'b-amber'],
    'risk' => ['À risque', 'b-red'],
    'missed' => ['Objectif manqué', 'b-gray'],
    'none' => ['Aucun don', 'b-gray'],
];
$insightIcon = ['good' => '✔', 'warn' => '!', 'info' => 'i'];
$q = ['page' => 'donations-analytics'];
?>
<div class="page-head no-print">
    <div>
        <h1>Analyse des dons</h1>
        <p>Indicateurs, tendance, prévision et recommandations calculés sur les dons confirmés.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=donations">Retour aux dons</a>
        <button class="btn btn-primary" type="button" data-action="print"><svg class="ic"><use href="#i-doc"/></svg>Imprimer le rapport</button>
    </div>
</div>

<section class="card no-print">
    <form class="filters" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="donations-analytics">
        <div class="field">
            <label for="a-months">Période</label>
            <select id="a-months" name="months">
                <?php foreach ([3 => '3 derniers mois', 6 => '6 derniers mois', 12 => '12 derniers mois', 24 => '24 derniers mois'] as $v => $lab): ?>
                    <option value="<?php echo $v; ?>" <?php echo (int) $a['months'] === $v ? 'selected' : ''; ?>><?php echo e($lab); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="a-event">Événement</label>
            <select id="a-event" name="event">
                <option value="">Tous les événements</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?php echo (int) $ev['id']; ?>" <?php echo (int) $a['eventId'] === (int) $ev['id'] ? 'selected' : ''; ?>><?php echo e($ev['titre']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button class="btn btn-blue" type="submit">Analyser</button>
            <a class="btn btn-ghost" href="index.php?page=donations-analytics">Réinitialiser</a>
        </div>
    </form>
</section>

<div class="grid cols-4 mt">
    <article class="card stat"><div class="stat-icon i-green"><svg class="ic"><use href="#i-gift"/></svg></div><div><small>Total collecté</small><strong class="stat-text"><?php echo e(formatMoney($k['total'])); ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-blue"><svg class="ic"><use href="#i-pulse"/></svg></div><div><small>Don moyen / médian</small><strong class="stat-text"><?php echo e(formatMoney($k['average'])); ?></strong><small><?php echo e(formatMoney($k['median'])); ?> médian</small></div></article>
    <article class="card stat"><div class="stat-icon i-pink"><svg class="ic"><use href="#i-heart"/></svg></div><div><small>Donateurs · fidèles</small><strong><?php echo (int) $k['donors']; ?></strong><small><?php echo (int) $k['repeatDonors']; ?> fidèle(s) · <?php echo (int) $k['retention']; ?> %</small></div></article>
    <article class="card stat"><div class="stat-icon i-amber"><svg class="ic"><use href="#i-clock"/></svg></div><div><small>Taux de confirmation</small><strong><?php echo (int) $k['confirmRate']; ?> %</strong><small><?php echo (int) $k['pending']; ?> en attente</small></div></article>
</div>

<section class="card mt">
    <div class="card-head">
        <div><h2>Évolution mensuelle</h2><p>Barres : dons confirmés · ligne : moyenne mobile sur 3 mois · pointillés : prévision<?php echo $fc['next'] !== null ? '' : ' (non disponible : moins de 3 mois complets)'; ?></p></div>
        <?php if ($m['growth'] !== null): ?>
            <span class="badge <?php echo $m['growth'] >= 0 ? 'b-green' : 'b-red'; ?>"><?php echo $m['growth'] >= 0 ? '▲ +' : '▼ '; ?><?php echo e((string) $m['growth']); ?> % vs mois précédent</span>
        <?php endif; ?>
    </div>
    <?php if ($k['count'] === 0): ?>
        <div class="empty-inline">Aucun don confirmé sur cette période.</div>
    <?php else: ?>
        <div class="chart-wrap"><?php echo SvgChart::monthlyCombo($m['labels'], $m['values'], $m['ma'], $m['currentIndex'] === false ? null : $m['currentIndex'], $extraLabels, $extraValues); ?></div>
        <div class="legend">
            <span><i style="background:#2C92E5"></i>Dons du mois</span>
            <span><i style="background:#6E4BD8"></i>Moyenne mobile 3 mois</span>
            <?php if ($fc['next'] !== null): ?><span><i class="legend-dash"></i>Prévision <?php echo e($m['nextLabel']); ?> : <strong><?php echo e(formatMoney($fc['next'])); ?></strong></span><?php endif; ?>
            <?php if ($m['best'] !== null): ?><span>Meilleur mois : <strong><?php echo e($m['best']['label']); ?></strong> (<?php echo e(formatMoney($m['best']['value'])); ?>)</span><?php endif; ?>
        </div>
        <?php if ($fc['next'] !== null): ?>
            <p class="muted chart-note">* Prévision par régression linéaire sur les mois complets (R² = <?php echo e(number_format($fc['r2'], 2, ',', '')); ?>). Le mois en cours (barre plus claire) n'est pas encore terminé.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="card mt">
    <div class="card-head"><div><h2>Recommandations</h2><p>Générées automatiquement à partir des chiffres ci-dessus.</p></div></div>
    <ul class="insights">
        <?php foreach ($a['insights'] as $in): ?>
            <li class="insight insight-<?php echo e($in['type']); ?>"><b aria-hidden="true"><?php echo e($insightIcon[$in['type']] ?? 'i'); ?></b><span><?php echo e($in['text']); ?></span></li>
        <?php endforeach; ?>
    </ul>
</section>

<div class="grid cols-2 mt">
    <section class="card">
        <div class="card-head"><div><h2>Origine des dons</h2><p>Par mode de règlement</p></div></div>
        <?php if ($a['sources'] === []): ?>
            <div class="empty-inline">Pas de données.</div>
        <?php else: ?>
            <div class="donut-row">
                <?php echo SvgChart::donut($a['sources'], formatMoney($k['total']), 'total'); ?>
                <ul class="legend-list">
                    <?php foreach ($a['sources'] as $i => $s): ?>
                        <li><i style="background:<?php echo e($palette[$i % count($palette)]); ?>"></i><span><?php echo e($s['label']); ?></span><strong><?php echo e(formatMoney($s['value'])); ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head"><div><h2>Profil des montants</h2><p>Segmentation par taille de don</p></div></div>
        <?php if ($k['count'] === 0): ?>
            <div class="empty-inline">Pas de données.</div>
        <?php else: ?>
            <div class="donut-row">
                <?php echo SvgChart::donut(array_map(static fn($t) => ['label' => $t['label'], 'value' => $t['value']], $a['tiers']), (string) $k['count'], 'dons'); ?>
                <ul class="legend-list">
                    <?php foreach ($a['tiers'] as $i => $t): ?>
                        <li><i style="background:<?php echo e($palette[$i % count($palette)]); ?>"></i><span><?php echo e($t['label']); ?><small><?php echo (int) $t['count']; ?> don(s)</small></span><strong><?php echo e(formatMoney($t['value'])); ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="card mt">
    <div class="card-head"><div><h2>Objectifs par événement</h2><p>Collecté, objectif et projection jusqu'à la date de l'événement</p></div></div>
    <?php if ($a['events'] === []): ?>
        <div class="empty-inline">Aucun événement publié avec un objectif de collecte.</div>
    <?php else: ?>
        <div class="goal-list">
            <?php foreach ($a['events'] as $ev): [$label, $badge] = $statusMap[$ev['status']]; ?>
                <div class="goal">
                    <div class="goal-top">
                        <a class="link" href="index.php?page=events-show&amp;id=<?php echo (int) $ev['id']; ?>"><strong><?php echo e($ev['titre']); ?></strong></a>
                        <span class="badge <?php echo e($badge); ?>"><?php echo e($label); ?></span>
                    </div>
                    <div class="progress"><i style="width:<?php echo (int) min(100, round($ev['pct'])); ?>%"></i></div>
                    <div class="goal-meta">
                        <span><strong><?php echo e(formatMoney($ev['collected'])); ?></strong> sur <?php echo e(formatMoney($ev['goal'])); ?> (<?php echo (int) round($ev['pct']); ?> %) · <?php echo (int) $ev['gifts']; ?> don(s)</span>
                        <span class="muted">
                            <?php if ($ev['status'] === 'reached'): ?>Objectif dépassé
                            <?php elseif ($ev['daysLeft'] <= 0): ?>Événement terminé
                            <?php else: ?>J-<?php echo (int) $ev['daysLeft']; ?> · il faut <?php echo e(formatMoney($ev['perDayNeeded'])); ?>/jour<?php echo $ev['projected'] !== null ? ' · projection ' . e(formatMoney($ev['projected'])) : ''; ?>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="grid cols-2 mt">
    <section class="card">
        <div class="card-head"><div><h2>Meilleurs donateurs</h2><p>Part du total collecté</p></div></div>
        <?php if ($a['topDonors'] === []): ?>
            <div class="empty-inline">Pas de données.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Donateur</th><th>Dons</th><th>Total</th><th>Part</th></tr></thead>
                    <tbody>
                        <?php foreach ($a['topDonors'] as $t): ?>
                            <tr>
                                <td><strong><?php echo e($t['name']); ?></strong><?php echo $t['sponsor'] ? ' <span class="badge b-violet">Sponsor</span>' : ''; ?></td>
                                <td><?php echo (int) $t['gifts']; ?></td>
                                <td><?php echo e(formatMoney($t['total'])); ?></td>
                                <td><?php echo e(number_format($t['share'], 1, ',', '')); ?> %</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head"><div><h2>Jours les plus généreux</h2><p>Montants cumulés par jour de la semaine</p></div></div>
        <?php if ($k['count'] === 0): ?>
            <div class="empty-inline">Pas de données.</div>
        <?php else: ?>
            <div class="chart-wrap chart-narrow"><?php echo SvgChart::weekdayBars($a['weekdays']); ?></div>
        <?php endif; ?>
    </section>
</div>

<?php if ($a['anomalies'] !== []): ?>
    <section class="card mt">
        <div class="card-head"><div><h2>Dons atypiques</h2><p>Montants nettement supérieurs à la moyenne (écart ≥ 2 écarts-types) : à remercier personnellement</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Donateur</th><th>Montant</th><th>Date</th><th>Écart (z)</th></tr></thead>
                <tbody>
                    <?php foreach ($a['anomalies'] as $x): ?>
                        <tr><td><strong><?php echo e($x['name']); ?></strong></td><td><?php echo e(formatMoney($x['amount'])); ?></td><td><?php echo e(formatDate($x['date'])); ?></td><td><?php echo e(number_format($x['z'], 1, ',', '')); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
