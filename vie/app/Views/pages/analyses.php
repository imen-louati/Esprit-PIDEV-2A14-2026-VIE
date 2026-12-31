<div class="page-head">
    <div>
        <h1>Analyses</h1>
        <p>Résultats d'analyses du patient que vous accompagnez.</p>
    </div>
</div>

<?php if ($state !== 'ok'): ?>
    <section class="empty-state card">
        <div class="empty-icon"><svg class="ic"><use href="#i-lock"/></svg></div>
        <?php if ($state === 'none'): ?>
            <h1>Aucun patient lié</h1><p>Votre compte n'est lié à aucun patient.</p>
        <?php elseif ($state === 'revoked'): ?>
            <h1>Accès révoqué</h1><p>Le patient a révoqué votre accès.</p>
        <?php elseif ($state === 'expired'): ?>
            <h1>Accès expiré</h1><p>Votre accès a expiré. Demandez au patient de le prolonger.</p>
        <?php else: ?>
            <h1>Non partagé</h1><p>Le patient ne partage pas ses analyses avec vous. Il peut activer « Analyses » dans sa page « Mon suivi ».</p>
        <?php endif; ?>
    </section>
<?php else: ?>
    <div class="notice notice-readonly">
        <div class="notice-icon"><svg class="ic"><use href="#i-lock"/></svg></div>
        <div><strong>Analyses de <?php echo e($patient->getFullName()); ?></strong><span>Lecture seule : vous pouvez consulter et télécharger.</span></div>
        <span class="badge b-violet">Lecture seule</span>
    </div>

    <?php if ($rows === []): ?>
        <div class="card"><div class="empty-inline">Aucune analyse pour le moment.</div></div>
    <?php else: ?>
        <div class="card">
            <ul class="analysis-list">
                <?php foreach ($rows as $a): ?>
                    <li>
                        <span class="analysis-name"><svg class="ic"><use href="#i-doc"/></svg><strong><?php echo e($a['title']); ?></strong>
                            <span class="muted"><?php echo e(formatDate($a['created_at'])); ?> · <?php echo e(formatFileSize((int) $a['size_bytes'])); ?></span></span>
                        <span class="analysis-actions">
                            <a class="btn btn-sm btn-soft" href="index.php?page=analyses-download&amp;id=<?php echo (int) $a['id']; ?>" target="_blank" rel="noopener">Ouvrir</a>
                            <a class="btn btn-sm btn-ghost" href="index.php?page=analyses-download&amp;id=<?php echo (int) $a['id']; ?>&amp;dl=1">Télécharger</a>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
<?php endif; ?>
