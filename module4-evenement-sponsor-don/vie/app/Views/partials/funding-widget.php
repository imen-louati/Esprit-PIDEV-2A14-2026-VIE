<?php
$community = $community ?? ['events' => [], 'sponsors' => [], 'ready' => false];
if (!$community['ready']) {
    return;
}
?>
<section class="card mt community-widget" id="evenements">
    <div class="card-head">
        <div><h2>Événements et solidarité</h2><p>Organisés par VIE et par la communauté</p></div>
        <a class="link" href="index.php?page=community">Tout voir</a>
    </div>

    <div class="cta-strip">
        <div>
            <strong>Vous pouvez agir</strong>
            <span>Proposez un événement de sensibilisation ou soutenez les actions de VIE par un don.</span>
        </div>
        <div class="cta-actions">
            <a class="btn btn-sm btn-blue" href="index.php?page=event-propose"><svg class="ic"><use href="#i-calendar"/></svg>Proposer un événement</a>
            <a class="btn btn-sm btn-primary" href="index.php?page=donate"><svg class="ic"><use href="#i-gift"/></svg>Faire un don</a>
        </div>
    </div>

    <?php if ($community['events'] === []): ?>
        <div class="empty-inline" style="margin-top:16px">Aucun événement à venir pour le moment.</div>
    <?php else: ?>
        <div class="evt-list">
            <?php foreach ($community['events'] as $ev): ?>
                <?php require __DIR__ . '/event-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($community['sponsors'] !== []): ?>
        <div class="sponsor-strip">
            <small>Nos partenaires</small>
            <div class="tags">
                <?php foreach ($community['sponsors'] as $sp): ?>
                    <?php if ($sp['website'] !== null): ?>
                        <a class="tag tag-sponsor" href="<?php echo e($sp['website']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($sp['nom']); ?></a>
                    <?php else: ?>
                        <span class="tag tag-sponsor"><?php echo e($sp['nom']); ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
