<?php
$query = array_filter(['q' => $filters['q'], 'status' => $filters['status']], fn($v) => $v !== '');
$pageUrl = function (int $p) use ($query): string {
    return 'index.php?' . http_build_query(['page' => 'sponsors'] + $query + ['p' => $p]);
};
?>
<div class="page-head">
    <div>
        <h1>Sponsors</h1>
        <p>Gérer les partenaires affichés sur le site et dans les espaces utilisateurs</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=donations-create">Enregistrer un don</a>
        <a class="btn btn-primary" href="index.php?page=sponsors-create"><svg class="ic"><use href="#i-plus"/></svg>Nouveau sponsor</a>
    </div>
</div>

<div class="grid cols-4">
    <article class="card stat"><div class="stat-icon i-violet"><svg class="ic"><use href="#i-award"/></svg></div><div><small>Sponsors</small><strong><?php echo (int) $counts['total']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-green"><svg class="ic"><use href="#i-check"/></svg></div><div><small>Actifs</small><strong><?php echo (int) $counts['active']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-amber"><svg class="ic"><use href="#i-clock"/></svg></div><div><small>Inactifs</small><strong><?php echo (int) $counts['inactive']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-pink"><svg class="ic"><use href="#i-gift"/></svg></div><div><small>Total parrainé</small><strong class="stat-text"><?php echo e(formatMoney($totalSponsored)); ?></strong></div></article>
</div>

<section class="card mt">
    <form class="filters filters-2" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="sponsors">
        <div class="field">
            <label for="f-q">Recherche</label>
            <input id="f-q" type="search" name="q" maxlength="100" placeholder="Nom ou e-mail" value="<?php echo e($filters['q']); ?>">
        </div>
        <div class="field">
            <label for="f-status">Statut</label>
            <select id="f-status" name="status">
                <option value="">Tous</option>
                <?php foreach (\App\Core\FundingValidator::SPONSOR_STATUSES as $s): ?>
                    <option value="<?php echo e($s); ?>" <?php echo $filters['status'] === $s ? 'selected' : ''; ?>><?php echo e(sponsorStatusLabel($s)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button class="btn btn-blue" type="submit">Filtrer</button>
            <a class="btn btn-ghost" href="index.php?page=sponsors">Réinitialiser</a>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <div class="empty-inline">Aucun sponsor ne correspond à ces critères.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Sponsor</th><th>Contact</th><th>Dons</th><th>Total confirmé</th><th>Statut</th><th class="td-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><div class="person"><span class="avatar av-violet"><?php echo e(initials($row['nom'])); ?></span><div><strong><?php echo e($row['nom']); ?></strong><small><?php echo e($row['description'] !== null ? mb_strimwidth($row['description'], 0, 60, '…') : '—'); ?></small></div></div></td>
                            <td>
                                <?php echo e($row['email'] !== null ? $row['email'] : '—'); ?>
                                <?php if ($row['website'] !== null): ?><small class="cell-sub"><a class="link" href="<?php echo e($row['website']); ?>" target="_blank" rel="noopener noreferrer">Site web</a></small><?php endif; ?>
                            </td>
                            <td><?php echo (int) $row['donations_count']; ?></td>
                            <td><strong><?php echo e(formatMoney($row['total'])); ?></strong></td>
                            <td><span class="badge <?php echo e(sponsorStatusBadge($row['status'])); ?>"><?php echo e(sponsorStatusLabel($row['status'])); ?></span></td>
                            <td>
                                <div class="row-actions">
                                    <form method="post" action="index.php?page=sponsors-status">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <input type="hidden" name="do" value="<?php echo $row['status'] === 'active' ? 'deactivate' : 'activate'; ?>">
                                        <button class="btn btn-sm <?php echo $row['status'] === 'active' ? 'btn-ghost' : 'btn-ok'; ?>" type="submit"><?php echo $row['status'] === 'active' ? 'Désactiver' : 'Activer'; ?></button>
                                    </form>
                                    <a class="btn btn-sm btn-soft" href="index.php?page=sponsors-edit&amp;id=<?php echo (int) $row['id']; ?>" aria-label="Modifier <?php echo e($row['nom']); ?>"><svg class="ic"><use href="#i-note"/></svg></a>
                                    <form method="post" action="index.php?page=sponsors-delete" data-confirm="Supprimer le sponsor « <?php echo e($row['nom']); ?> » ? Ses dons sont conservés.">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer <?php echo e($row['nom']); ?>"><svg class="ic"><use href="#i-trash"/></svg></button>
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
