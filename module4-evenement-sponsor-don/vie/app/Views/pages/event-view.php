<?php
$percent = goalPercent($event['collected'], $event['goal_amount']);
$left = seatsLeft($event);
?>
<div class="page-head">
    <div>
        <h1><?php echo e($event['titre']); ?></h1>
        <p><?php echo e(eventTypeLabel($event['type'])); ?> · <?php echo e(formatDateTime($event['event_date'])); ?><?php echo $isPast ? ' · Terminé' : ''; ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=community">Retour aux événements</a>
        <?php if (!$isPast): ?>
            <a class="btn btn-soft" href="index.php?page=event-ics&amp;id=<?php echo (int) $event['id']; ?>"><svg class="ic"><use href="#i-calendar"/></svg>Ajouter à mon agenda</a>
            <a class="btn btn-primary" href="index.php?page=donate&amp;event=<?php echo (int) $event['id']; ?>"><svg class="ic"><use href="#i-gift"/></svg>Faire un don</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid main-side">
    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>À propos</h2><span class="badge b-pink"><?php echo e(eventTypeLabel($event['type'])); ?></span></div>
            <dl class="kv kv-wide">
                <div><dt>Description</dt><dd><?php echo nl2br(e($event['description'])); ?></dd></div>
                <div><dt>Date</dt><dd><?php echo e(formatDateTime($event['event_date'])); ?></dd></div>
                <div><dt>Lieu</dt><dd><?php echo e($event['lieu']); ?></dd></div>
                <div><dt>Centre</dt><dd><?php echo $event['centre_nom'] !== null ? e($event['centre_nom'] . ' — ' . $event['centre_ville']) : '—'; ?></dd></div>
            </dl>
        </section>

        <section class="card">
            <div class="card-head"><h2>Sponsors de l'événement</h2></div>
            <?php if ($sponsors === []): ?>
                <div class="empty-inline">Aucun sponsor n'a encore financé cet événement.</div>
            <?php else: ?>
                <div class="mini-list">
                    <?php foreach ($sponsors as $sponsor): ?>
                        <div class="mini">
                            <span class="avatar av-violet"><?php echo e(initials($sponsor['nom'])); ?></span>
                            <div class="grow"><strong><?php echo e($sponsor['nom']); ?></strong></div>
                            <?php if ($sponsor['website'] !== null): ?><a class="link" href="<?php echo e($sponsor['website']); ?>" target="_blank" rel="noopener noreferrer">Site</a><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Participation</h2></div>
            <div class="stat-big"><?php echo (int) $event['registered']; ?><?php echo $event['capacite'] !== null ? ' / ' . (int) $event['capacite'] : ''; ?></div>
            <p class="muted"><?php echo e(seatsLabel($event)); ?></p>
            <?php if ($event['capacite'] !== null): ?>
                <?php $fill = goalPercent($event['registered'], $event['capacite']); ?>
                <div class="progress-row"><div class="progress"><i style="width:<?php echo (int) $fill; ?>%"></i></div></div>
            <?php endif; ?>

            <div class="row-actions" style="margin-top:18px">
                <?php if ($isPast): ?>
                    <p class="muted">Cet événement est terminé : les inscriptions sont closes.</p>
                <?php elseif ($registered): ?>
                    <span class="badge b-green">Vous êtes inscrit</span>
                    <form method="post" action="index.php?page=event-unregister" data-confirm="Annuler votre inscription ?">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $event['id']; ?>">
                        <button class="btn btn-danger" type="submit">Annuler mon inscription</button>
                    </form>
                <?php elseif ($isFull): ?>
                    <span class="badge b-red">Complet</span>
                <?php else: ?>
                    <form method="post" action="index.php?page=event-register">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $event['id']; ?>">
                        <button class="btn btn-primary" type="submit">Je m'inscris</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Collecte</h2></div>
            <div class="stat-big"><?php echo e(formatMoney($event['collected'])); ?></div>
            <?php if ($event['goal_amount'] !== null): ?>
                <div class="progress-row">
                    <div class="progress-meta"><span><?php echo (int) $percent; ?> %</span><span>Objectif <?php echo e(formatMoney($event['goal_amount'])); ?></span></div>
                    <div class="progress"><i style="width:<?php echo (int) $percent; ?>%"></i></div>
                </div>
            <?php else: ?>
                <p class="muted">Les dons confirmés sont cumulés pour cet événement.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
