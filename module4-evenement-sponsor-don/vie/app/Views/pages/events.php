<?php
$query = array_filter(['q' => $filters['q'], 'status' => $filters['status'], 'type' => $filters['type']], fn($v) => $v !== '');
$pageUrl = function (int $p) use ($query): string {
    return 'index.php?' . http_build_query(['page' => 'events'] + $query + ['p' => $p]);
};
?>
<div class="page-head">
    <div>
        <h1>Événements</h1>
        <p>Créer, publier et suivre les événements visibles par les patients, proches et médecins</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="index.php?page=events-create"><svg class="ic"><use href="#i-plus"/></svg>Nouvel événement</a>
    </div>
</div>

<div class="grid cols-4">
    <article class="card stat"><div class="stat-icon i-pink"><svg class="ic"><use href="#i-calendar"/></svg></div><div><small>Événements</small><strong><?php echo (int) $counts['total']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-green"><svg class="ic"><use href="#i-check"/></svg></div><div><small>Publiés</small><strong><?php echo (int) $counts['published']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-blue"><svg class="ic"><use href="#i-clock"/></svg></div><div><small>À venir</small><strong><?php echo (int) $counts['upcoming']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-amber"><svg class="ic"><use href="#i-bell"/></svg></div><div><small>Propositions à traiter</small><strong><?php echo (int) $counts['pending']; ?></strong></div></article>
</div>

<section class="card mt">
    <form class="filters" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="events">
        <div class="field">
            <label for="f-q">Recherche</label>
            <input id="f-q" type="search" name="q" maxlength="100" placeholder="Titre ou lieu" value="<?php echo e($filters['q']); ?>">
        </div>
        <div class="field">
            <label for="f-type">Type</label>
            <select id="f-type" name="type">
                <option value="">Tous</option>
                <?php foreach (\App\Core\FundingValidator::EVENT_TYPES as $key => $label): ?>
                    <option value="<?php echo e($key); ?>" <?php echo $filters['type'] === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-status">Statut</label>
            <select id="f-status" name="status">
                <option value="">Tous</option>
                <?php foreach (\App\Core\FundingValidator::EVENT_STATUSES as $s): ?>
                    <option value="<?php echo e($s); ?>" <?php echo $filters['status'] === $s ? 'selected' : ''; ?>><?php echo e(eventStatusLabel($s)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button class="btn btn-blue" type="submit">Filtrer</button>
            <a class="btn btn-ghost" href="index.php?page=events">Réinitialiser</a>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <div class="empty-inline">Aucun événement ne correspond à ces critères.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Événement</th><th>Date</th><th>Proposé par</th><th>Collecte</th><th>Statut</th><th class="td-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($row['titre']); ?></strong>
                                <small class="cell-sub"><?php echo e(eventTypeLabel($row['type'])); ?> · <?php echo e($row['lieu']); ?></small>
                            </td>
                            <td><?php echo e(formatDateTime($row['event_date'])); ?></td>
                            <td>
                                <?php if ($row['creator_first'] !== null): ?>
                                    <?php echo e($row['creator_first'] . ' ' . $row['creator_last']); ?>
                                    <small class="cell-sub"><?php echo e(roleLabel((string) $row['creator_role'])); ?></small>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['goal_amount'] !== null): ?>
                                    <?php echo e(formatMoney($row['collected'])); ?>
                                    <small class="cell-sub">objectif <?php echo e(formatMoney($row['goal_amount'])); ?></small>
                                <?php else: ?>
                                    <?php echo (float) $row['collected'] > 0 ? e(formatMoney($row['collected'])) : '<span class="muted">—</span>'; ?>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?php echo e(eventStatusBadge($row['status'])); ?>"><?php echo e(eventStatusLabel($row['status'])); ?></span></td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($row['status'] === 'pending'): ?>
                                        <form method="post" action="index.php?page=events-status">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                            <input type="hidden" name="do" value="publish">
                                            <button class="btn btn-sm btn-ok" type="submit">Publier</button>
                                        </form>
                                        <form method="post" action="index.php?page=events-status" data-confirm="Refuser la proposition « <?php echo e($row['titre']); ?> » ?">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                            <input type="hidden" name="do" value="reject">
                                            <button class="btn btn-sm btn-ghost" type="submit">Refuser</button>
                                        </form>
                                    <?php elseif ($row['status'] === 'published'): ?>
                                        <form method="post" action="index.php?page=events-status" data-confirm="Annuler l'événement « <?php echo e($row['titre']); ?> » ? Il disparaîtra des espaces utilisateurs.">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                            <input type="hidden" name="do" value="cancel">
                                            <button class="btn btn-sm btn-ghost" type="submit">Annuler</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="index.php?page=events-status">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                            <input type="hidden" name="do" value="publish">
                                            <button class="btn btn-sm btn-ok" type="submit">Publier</button>
                                        </form>
                                    <?php endif; ?>
                                    <a class="btn btn-sm btn-soft" href="index.php?page=events-show&amp;id=<?php echo (int) $row['id']; ?>" aria-label="Voir <?php echo e($row['titre']); ?>"><svg class="ic"><use href="#i-eye"/></svg></a>
                                    <a class="btn btn-sm btn-soft" href="index.php?page=events-edit&amp;id=<?php echo (int) $row['id']; ?>" aria-label="Modifier <?php echo e($row['titre']); ?>"><svg class="ic"><use href="#i-note"/></svg></a>
                                    <form method="post" action="index.php?page=events-delete" data-confirm="Supprimer définitivement « <?php echo e($row['titre']); ?> » ? Les dons liés seront conservés.">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer <?php echo e($row['titre']); ?>"><svg class="ic"><use href="#i-trash"/></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span><?php echo (int) $totalRows; ?> résultat<?php echo $totalRows > 1 ? 's' : ''; ?> · page <?php echo (int) $pageNumber; ?> sur <?php echo (int) $pages; ?></span>
            <?php if ($pages > 1): ?>
                <div class="pager-links">
                    <?php if ($pageNumber > 1): ?><a class="btn btn-sm btn-ghost" href="<?php echo e($pageUrl($pageNumber - 1)); ?>">Précédent</a><?php endif; ?>
                    <?php if ($pageNumber < $pages): ?><a class="btn btn-sm btn-ghost" href="<?php echo e($pageUrl($pageNumber + 1)); ?>">Suivant</a><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
