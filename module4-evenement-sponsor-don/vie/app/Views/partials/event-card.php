<?php
$percent = goalPercent($ev['collected'], $ev['goal_amount']);
$isPast = $ev['event_date'] < date('Y-m-d H:i:s');
$showDonate = $showDonate ?? true;
$isRegistered = in_array((int) $ev['id'], $registeredIds ?? [], true);
$left = seatsLeft($ev);
?>
<article class="evt-card">
    <div class="news-date"><b><?php echo e(dayNumber($ev['event_date'])); ?></b><span><?php echo e(monthShort($ev['event_date'])); ?></span></div>
    <div class="evt-body">
        <div class="tags">
            <span class="tag"><?php echo e(eventTypeLabel($ev['type'])); ?></span>
            <?php if ($isPast): ?><span class="tag">Terminé</span><?php endif; ?>
            <?php if ($isRegistered): ?><span class="tag">Inscrit</span><?php endif; ?>
            <?php if (!$isPast && $left === 0): ?><span class="tag">Complet</span><?php endif; ?>
        </div>
        <strong><a href="index.php?page=event-view&amp;id=<?php echo (int) $ev['id']; ?>"><?php echo e($ev['titre']); ?></a></strong>
        <p><?php echo e(mb_strimwidth($ev['description'], 0, 140, '…')); ?></p>
        <div class="evt-meta">
            <span><svg class="ic"><use href="#i-clock"/></svg><?php echo e(formatDateTime($ev['event_date'])); ?></span>
            <span><svg class="ic"><use href="#i-map"/></svg><?php echo e($ev['lieu']); ?></span>
            <?php if (!$isPast && isset($ev['registered'])): ?><span><svg class="ic"><use href="#i-users"/></svg><?php echo e(seatsLabel($ev)); ?></span><?php endif; ?>
        </div>
        <?php if ($ev['goal_amount'] !== null): ?>
            <div class="progress-row evt-goal">
                <div class="progress-meta"><span><?php echo e(formatMoney($ev['collected'])); ?></span><span><?php echo (int) $percent; ?> % de <?php echo e(formatMoney($ev['goal_amount'])); ?></span></div>
                <div class="progress"><i style="width:<?php echo (int) $percent; ?>%"></i></div>
            </div>
        <?php endif; ?>
        <?php if ($showDonate && !$isPast): ?>
            <a class="btn btn-sm btn-soft evt-donate" href="index.php?page=event-view&amp;id=<?php echo (int) $ev['id']; ?>">Détails<?php echo $isRegistered ? '' : ' et inscription'; ?></a>
            <a class="btn btn-sm btn-primary evt-donate" href="index.php?page=donate&amp;event=<?php echo (int) $ev['id']; ?>"><svg class="ic"><use href="#i-gift"/></svg>Faire un don</a>
        <?php endif; ?>
    </div>
</article>
