<?php
$percent = goalPercent($event['collected'], $event['goal_amount']);
?>
<div class="page-head">
    <div>
        <h1><?php echo e($event['titre']); ?></h1>
        <p><?php echo e(eventTypeLabel($event['type'])); ?> · <?php echo e(formatDateTime($event['event_date'])); ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=events">Retour à la liste</a>
        <?php if ($participants !== []): ?><a class="btn btn-ghost" href="index.php?page=events-participants-export&amp;id=<?php echo (int) $event['id']; ?>">Exporter les inscrits (CSV)</a><?php endif; ?>
        <a class="btn btn-soft" href="index.php?page=donations-create&amp;event=<?php echo (int) $event['id']; ?>">Enregistrer un don</a>
        <a class="btn btn-primary" href="index.php?page=events-edit&amp;id=<?php echo (int) $event['id']; ?>"><svg class="ic"><use href="#i-note"/></svg>Modifier</a>
    </div>
</div>

<div class="grid main-side">
    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Détails</h2><span class="badge <?php echo e(eventStatusBadge($event['status'])); ?>"><?php echo e(eventStatusLabel($event['status'])); ?></span></div>
            <dl class="kv kv-wide">
                <div><dt>Description</dt><dd><?php echo nl2br(e($event['description'])); ?></dd></div>
                <div><dt>Date</dt><dd><?php echo e(formatDateTime($event['event_date'])); ?></dd></div>
                <div><dt>Lieu</dt><dd><?php echo e($event['lieu']); ?></dd></div>
                <div><dt>Places</dt><dd><?php echo e(seatsLabel($event)); ?></dd></div>
                <div><dt>Centre</dt><dd><?php echo $event['centre_nom'] !== null ? e($event['centre_nom'] . ' — ' . $event['centre_ville']) : '—'; ?></dd></div>
                <div><dt>Proposé par</dt><dd><?php echo $creator !== null ? e($creator->getFullName()) . ' (' . e(roleLabel($creator->getRole())) . ')' : '—'; ?></dd></div>
                <div><dt>Créé le</dt><dd><?php echo e(formatDate($event['created_at'], true)); ?></dd></div>
            </dl>
            <?php if ($event['status'] === 'pending'): ?>
                <div class="row-actions" style="margin-top:18px">
                    <form method="post" action="index.php?page=events-status">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $event['id']; ?>">
                        <input type="hidden" name="do" value="publish">
                        <input type="hidden" name="return" value="show">
                        <button class="btn btn-ok" type="submit">Publier</button>
                    </form>
                    <form method="post" action="index.php?page=events-status" data-confirm="Refuser cette proposition ?">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $event['id']; ?>">
                        <input type="hidden" name="do" value="reject">
                        <input type="hidden" name="return" value="show">
                        <button class="btn btn-danger" type="submit">Refuser</button>
                    </form>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><div><h2>Inscrits</h2><p>Utilisateurs inscrits à l'événement (visible par l'admin uniquement)</p></div><span class="badge b-pink"><?php echo count($participants); ?></span></div>
            <?php if ($participants === []): ?>
                <div class="empty-inline">Aucune inscription pour le moment.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Participant</th><th>Rôle</th><th>E-mail</th><th>Inscrit le</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($participants as $p): ?>
                                <tr>
                                    <td><strong><?php echo e($p['first_name'] . ' ' . $p['last_name']); ?></strong></td>
                                    <td><span class="badge <?php echo e(roleBadge($p['role'])); ?>"><?php echo e(roleLabel($p['role'])); ?></span></td>
                                    <td><?php echo e($p['email']); ?></td>
                                    <td><?php echo e(formatDate($p['created_at'])); ?></td>
                                    <td>
                                        <form method="post" action="index.php?page=events-participant-remove" data-confirm="Retirer cette inscription ?">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="event_id" value="<?php echo (int) $event['id']; ?>">
                                            <input type="hidden" name="user_id" value="<?php echo (int) $p['user_id']; ?>">
                                            <button class="btn btn-sm btn-danger" type="submit" aria-label="Retirer l'inscription"><svg class="ic"><use href="#i-x"/></svg></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><div><h2>Dons liés</h2><p>50 derniers dons rattachés à cet événement</p></div><span class="badge b-blue"><?php echo count($donations); ?></span></div>
            <?php if ($donations === []): ?>
                <div class="empty-inline">Aucun don pour cet événement.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Donateur</th><th>Montant</th><th>Date</th><th>Statut</th></tr></thead>
                        <tbody>
                            <?php foreach ($donations as $don): ?>
                                <tr>
                                    <td><?php
                                        if ($don['sponsor_nom'] !== null) {
                                            echo e($don['sponsor_nom']) . ' <span class="badge b-violet">Sponsor</span>';
                                        } elseif ($don['first_name'] !== null) {
                                            echo e($don['first_name'] . ' ' . $don['last_name']);
                                        } else {
                                            echo '<span class="muted">Compte supprimé</span>';
                                        }
                                    ?></td>
                                    <td><strong><?php echo e(formatMoney($don['montant'])); ?></strong></td>
                                    <td><?php echo e(formatDate($don['created_at'])); ?></td>
                                    <td><span class="badge <?php echo e(donationStatusBadge($don['status'])); ?>"><?php echo e(donationStatusLabel($don['status'])); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Collecte</h2></div>
            <div class="stat-big"><?php echo e(formatMoney($event['collected'])); ?></div>
            <?php if ($event['goal_amount'] !== null): ?>
                <div class="progress-row">
                    <div class="progress-meta"><span><?php echo (int) $percent; ?> %</span><span>Objectif <?php echo e(formatMoney($event['goal_amount'])); ?></span></div>
                    <div class="progress"><i style="width:<?php echo (int) $percent; ?>%"></i></div>
                </div>
            <?php else: ?>
                <p class="muted">Aucun objectif défini. Les dons confirmés sont cumulés.</p>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><h2>Participation</h2></div>
            <div class="stat-big"><?php echo (int) $event['registered']; ?><?php echo $event['capacite'] !== null ? ' / ' . (int) $event['capacite'] : ''; ?></div>
            <?php if ($event['capacite'] !== null): ?>
                <?php $fill = goalPercent($event['registered'], $event['capacite']); ?>
                <div class="progress-row">
                    <div class="progress-meta"><span><?php echo (int) $fill; ?> % rempli</span><span><?php echo e(seatsLabel($event)); ?></span></div>
                    <div class="progress"><i style="width:<?php echo (int) $fill; ?>%"></i></div>
                </div>
            <?php else: ?>
                <p class="muted">Places illimitées.</p>
            <?php endif; ?>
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
                            <div class="grow"><strong><?php echo e($sponsor['nom']); ?></strong><small><?php echo e(formatMoney($sponsor['total'])); ?></small></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
