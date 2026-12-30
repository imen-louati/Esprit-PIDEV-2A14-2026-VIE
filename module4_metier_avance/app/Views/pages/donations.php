<?php
$query = array_filter(['q' => $filters['q'], 'status' => $filters['status'], 'event' => $filters['event']], fn($v) => $v !== '');
$pageUrl = function (int $p) use ($query): string {
    return 'index.php?' . http_build_query(['page' => 'donations'] + $query + ['p' => $p]);
};
?>
<div class="page-head">
    <div>
        <h1>Dons</h1>
        <p>Confirmer les dons déclarés par les utilisateurs et enregistrer ceux des sponsors</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=donations-analytics"><svg class="ic"><use href="#i-pulse"/></svg>Analyse des dons</a>
        <a class="btn btn-ghost" href="index.php?page=donations-export">Exporter (CSV)</a>
        <a class="btn btn-primary" href="index.php?page=donations-create"><svg class="ic"><use href="#i-plus"/></svg>Enregistrer un don</a>
    </div>
</div>

<?php if ($provider === 'simulation'): ?>
    <div class="alert alert-warning" role="alert"><span>Passerelle en mode simulation : les paiements en ligne sont fictifs. Renseignez la clé Stripe dans <code>config.local.php</code> et passez <code>simulation_fallback</code> à <code>false</code> avant la mise en production.</span></div>
<?php elseif ($provider === 'off'): ?>
    <div class="alert alert-info" role="alert"><span>Paiement en ligne désactivé : les dons sont confirmés manuellement.</span></div>
<?php endif; ?>

<div class="grid cols-4">
    <article class="card stat"><div class="stat-icon i-green"><svg class="ic"><use href="#i-gift"/></svg></div><div><small>Total confirmé</small><strong class="stat-text"><?php echo e(formatMoney($stats['confirmed'])); ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-amber"><svg class="ic"><use href="#i-clock"/></svg></div><div><small>À confirmer</small><strong><?php echo (int) $stats['pending']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-blue"><svg class="ic"><use href="#i-pulse"/></svg></div><div><small>Montant en attente</small><strong class="stat-text"><?php echo e(formatMoney($stats['pendingAmount'])); ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-pink"><svg class="ic"><use href="#i-heart"/></svg></div><div><small>Dons enregistrés</small><strong><?php echo (int) $stats['count']; ?></strong></div></article>
</div>

<section class="card mt">
    <form class="filters" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="donations">
        <div class="field">
            <label for="f-q">Recherche</label>
            <input id="f-q" type="search" name="q" maxlength="100" placeholder="Donateur, e-mail ou sponsor" value="<?php echo e($filters['q']); ?>">
        </div>
        <div class="field">
            <label for="f-event">Événement</label>
            <select id="f-event" name="event">
                <option value="">Tous</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?php echo (int) $ev['id']; ?>" <?php echo $filters['event'] === (string) $ev['id'] ? 'selected' : ''; ?>><?php echo e($ev['titre']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-status">Statut</label>
            <select id="f-status" name="status">
                <option value="">Tous</option>
                <?php foreach (\App\Core\FundingValidator::DONATION_STATUSES as $s): ?>
                    <option value="<?php echo e($s); ?>" <?php echo $filters['status'] === $s ? 'selected' : ''; ?>><?php echo e(donationStatusLabel($s)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button class="btn btn-blue" type="submit">Filtrer</button>
            <a class="btn btn-ghost" href="index.php?page=donations">Réinitialiser</a>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <div class="empty-inline">Aucun don ne correspond à ces critères.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Donateur</th><th>Événement</th><th>Montant</th><th>Date</th><th>Paiement</th><th>Statut</th><th class="td-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <?php if ($row['sponsor_nom'] !== null): ?>
                                    <strong><?php echo e($row['sponsor_nom']); ?></strong> <span class="badge b-violet">Sponsor</span>
                                <?php elseif ($row['first_name'] !== null): ?>
                                    <strong><?php echo e($row['first_name'] . ' ' . $row['last_name']); ?></strong>
                                    <small class="cell-sub"><?php echo e(roleLabel((string) $row['donor_role'])); ?> · <?php echo e($row['email']); ?></small>
                                <?php else: ?>
                                    <span class="muted">Compte supprimé</span>
                                <?php endif; ?>
                                <?php if ($row['message'] !== null && $row['message'] !== ''): ?><small class="cell-sub">« <?php echo e(mb_strimwidth($row['message'], 0, 70, '…')); ?> »</small><?php endif; ?>
                            </td>
                            <td><?php echo $row['event_id'] !== null ? '<a class="link" href="index.php?page=events-show&amp;id=' . (int) $row['event_id'] . '">' . e($row['event_titre']) . '</a>' : '<span class="muted">Soutien général</span>'; ?></td>
                            <td><strong><?php echo e(formatMoney($row['montant'])); ?></strong></td>
                            <td><?php echo e(formatDate($row['created_at'])); ?></td>
                            <td>
                                <?php if ($row['pay_status'] === null): ?>
                                    <span class="muted"><?php echo $row['donateur_id'] !== null || $row['sponsor_nom'] !== null ? 'Manuel' : '—'; ?></span>
                                <?php else: ?>
                                    <span class="badge <?php echo $row['pay_status'] === 'completed' ? 'b-green' : ($row['pay_status'] === 'failed' ? 'b-red' : 'b-amber'); ?>"><?php echo e(['completed' => 'Payé', 'failed' => 'Échoué', 'pending' => 'En cours'][$row['pay_status']] ?? $row['pay_status']); ?></span>
                                    <small class="cell-sub"><?php echo e($row['pay_provider']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?php echo e(donationStatusBadge($row['status'])); ?>"><?php echo e(donationStatusLabel($row['status'])); ?></span></td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($row['status'] === 'confirmed'): ?>
                                        <a class="btn btn-sm btn-soft" href="index.php?page=donations-receipt-pdf&amp;id=<?php echo (int) $row['id']; ?>" title="Télécharger le reçu PDF">Reçu PDF</a>
                                    <?php endif; ?>
                                    <?php if ($row['pay_status'] === 'pending'): ?>
                                        <form method="post" action="index.php?page=donations-sync">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                            <button class="btn btn-sm btn-blue" type="submit">Vérifier</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($row['status'] !== 'confirmed'): ?>
                                        <form method="post" action="index.php?page=donations-status" data-confirm="Confirmer la réception de <?php echo e(formatMoney($row['montant'])); ?> ?">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                            <input type="hidden" name="do" value="confirm">
                                            <button class="btn btn-sm btn-ok" type="submit">Confirmer</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($row['status'] !== 'rejected'): ?>
                                        <form method="post" action="index.php?page=donations-status" data-confirm="Refuser ce don de <?php echo e(formatMoney($row['montant'])); ?> ?">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                            <input type="hidden" name="do" value="reject">
                                            <button class="btn btn-sm btn-ghost" type="submit">Refuser</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="index.php?page=donations-delete" data-confirm="Supprimer définitivement ce don ?">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer le don"><svg class="ic"><use href="#i-trash"/></svg></button>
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
