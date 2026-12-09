<?php $role = $user->getRole(); ?>
<div class="page-head">
    <div>
        <h1>Mises à jour proche</h1>
        <p>
            <?php if ($role === 'medecin'): ?>Messages que vous avez publiés pour les proches de vos patients.
            <?php elseif ($role === 'patient'): ?>Messages que vos médecins destinent à vos proches.
            <?php else: ?>Nouvelles du patient que vous accompagnez, rédigées par son médecin.<?php endif; ?>
        </p>
    </div>
</div>

<?php if ($role === 'proche' && $state !== 'ok'): ?>
    <section class="empty-state card">
        <div class="empty-icon"><svg class="ic"><use href="#i-lock"/></svg></div>
        <?php if ($state === 'none'): ?>
            <h1>Aucun patient lié</h1><p>Votre compte n'est lié à aucun patient.</p>
        <?php elseif ($state === 'revoked'): ?>
            <h1>Accès révoqué</h1><p>Le patient a révoqué votre accès.</p>
        <?php elseif ($state === 'expired'): ?>
            <h1>Accès expiré</h1><p>Votre accès a expiré. Demandez au patient de le prolonger.</p>
        <?php else: ?>
            <h1>Non partagé</h1><p>Le patient ne partage pas les mises à jour avec vous.</p>
        <?php endif; ?>
    </section>
<?php elseif ($rows === []): ?>
    <div class="card"><div class="empty-inline">Aucune mise à jour pour le moment.</div></div>
<?php else: ?>
    <?php if ($role === 'proche'): ?>
        <div class="notice notice-readonly">
            <div class="notice-icon"><svg class="ic"><use href="#i-lock"/></svg></div>
            <div><strong>Suivi de <?php echo e($patient->getFullName()); ?></strong><span>Lecture seule.</span></div>
            <span class="badge b-violet">Lecture seule</span>
        </div>
    <?php endif; ?>
    <div class="stack">
        <?php foreach ($rows as $m): ?>
            <article class="card diag-card">
                <div class="card-head">
                    <div>
                        <h2><?php echo e($m['title']); ?></h2>
                        <p>
                            <?php echo e(formatDate($m['created_at'], true)); ?> · Dr <?php echo e($m['d_first'] . ' ' . $m['d_last']); ?>
                            <?php if ($role === 'medecin'): ?> · Patient : <?php echo e($m['p_first'] . ' ' . $m['p_last']); ?><?php endif; ?>
                        </p>
                    </div>
                    <span class="badge b-blue"><?php echo e($m['code_proche']); ?></span>
                </div>
                <p class="pre-line"><?php echo e($m['message']); ?></p>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
