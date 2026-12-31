<?php $role = $user->getRole(); ?>
<div class="page-head">
    <div>
        <h1>Diagnostics</h1>
        <p><?php echo $role === 'medecin' ? 'Résumés que vous avez rédigés pour vos patients.' : 'Résumés rédigés par vos médecins. Vos proches ne les voient pas : ils reçoivent seulement les mises à jour publiées pour eux.'; ?></p>
    </div>
    <?php if ($role === 'medecin'): ?>
        <div class="page-actions">
            <a class="btn btn-primary" href="index.php?page=diagnostics-create"><svg class="ic"><use href="#i-plus"/></svg>Nouveau diagnostic</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($rows === []): ?>
    <div class="card"><div class="empty-inline">Aucun diagnostic enregistré pour le moment.</div></div>
<?php else: ?>
    <div class="stack">
        <?php foreach ($rows as $g): ?>
            <article class="card diag-card">
                <div class="card-head">
                    <div>
                        <h2><?php echo e($g['title']); ?></h2>
                        <p>
                            <?php echo e(formatDate($g['created_at'])); ?> ·
                            <?php echo $role === 'medecin' ? e($g['p_first'] . ' ' . $g['p_last']) : 'Dr ' . e($g['d_first'] . ' ' . $g['d_last']) . ' (' . e($g['d_speciality']) . ')'; ?>
                        </p>
                    </div>
                    <div class="tags">
                        <?php if ($g['cancer_type'] !== null): ?><span class="badge b-pink"><?php echo e($g['cancer_type']); ?></span><?php endif; ?>
                        <?php if ($g['stage'] !== null): ?><span class="badge b-violet"><?php echo e($g['stage']); ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="diag-indicators">
                    <?php echo gravityGauge((int) $g['niveau_gravite']); ?>
                    <span class="badge <?php echo evolutionBadge($g['statut_evolution']); ?>"><?php echo e(evolutionLabel($g['statut_evolution'])); ?></span>
                </div>
                <div>
                    <small class="muted">Résumé</small>
                    <p class="pre-line"><?php echo e($g['summary']); ?></p>
                </div>
                <?php if (!empty($g['symptomes_cles']) || !empty($g['traitement_prescrit'])): ?>
                    <div class="diag-meta">
                        <?php if (!empty($g['symptomes_cles'])): ?>
                            <div><small class="muted">Symptômes clés</small><p class="pre-line"><?php echo e($g['symptomes_cles']); ?></p></div>
                        <?php endif; ?>
                        <?php if (!empty($g['traitement_prescrit'])): ?>
                            <div><small class="muted">Médicaments</small><p class="pre-line"><?php echo e($g['traitement_prescrit']); ?></p></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php $list = $analyses[(int) $g['id']] ?? []; $diagId = (int) $g['id']; require __DIR__ . '/../partials/analyses-block.php'; ?>
                <?php $historyHref = $role === 'medecin' ? 'index.php?page=diagnostics-history&amp;patient_id=' . (int) $g['patient_id'] : 'index.php?page=diagnostics-history'; ?>
                <?php if ($role === 'medecin'): ?>
                    <div class="row-actions">
                        <a class="btn btn-sm btn-ghost" href="<?php echo $historyHref; ?>">Historique</a>
                        <a class="btn btn-sm btn-ghost" href="index.php?page=diagnostics-create&amp;patient_id=<?php echo (int) $g['patient_id']; ?>">Nouveau suivi</a>
                        <a class="btn btn-sm btn-soft" href="index.php?page=diagnostics-edit&amp;id=<?php echo (int) $g['id']; ?>">Modifier</a>
                        <a class="btn btn-sm btn-blue" href="index.php?page=updates-create&amp;diagnostic_id=<?php echo (int) $g['id']; ?>">Publier une mise à jour proche</a>
                    </div>
                <?php else: ?>
                    <div class="row-actions">
                        <a class="btn btn-sm btn-ghost" href="<?php echo $historyHref; ?>">Voir l'historique évolutif</a>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
