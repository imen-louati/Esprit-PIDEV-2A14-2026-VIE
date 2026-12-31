<?php
use App\Models\AlertModel;

$query = array_filter(['q' => $filters['q'], 'niveau' => $filters['niveau']], fn($v) => $v !== '') + ['statut' => $filters['statut']];
$pageUrl = function (int $p) use ($query): string {
    return 'index.php?' . http_build_query(['page' => 'alerts'] + $query + ['p' => $p]);
};
$cards = [
    ['urgent', 'Urgents, à lire', 'i-pink', 'i-bell'],
    ['eleve', 'Élevés, à lire', 'i-amber', 'i-clock'],
    ['moyen', 'Moyens, à lire', 'i-blue', 'i-eye'],
    ['en_cours', 'Pris en charge', 'i-violet', 'i-users'],
];
?>
<div class="page-head">
    <div>
        <h1>Signalements</h1>
        <p>Commentaires et blogs qui expriment une détresse ou un besoin de soutien, les plus prioritaires d'abord</p>
    </div>
</div>

<div class="alert alert-info" role="note">
    <span>Repérage automatique pour aider à trier les lectures. Il peut se tromper, dans les deux sens : ce n'est ni un diagnostic psychologique, ni une évaluation de la dangerosité.
    <?php if (!$usesApi): ?><br>Aucune API d'analyse n'est active : seul le lexique local fonctionne, et des formulations indirectes peuvent lui échapper.<?php endif; ?></span>
</div>

<?php if ($pendingCount > 0): ?>
    <div class="alert alert-warning">
        <span><?php echo (int) $pendingCount; ?> texte<?php echo $pendingCount > 1 ? 's n\'ont' : ' n\'a'; ?> pas encore été analysé<?php echo $pendingCount > 1 ? 's' : ''; ?> (écrits avant l'installation, ou analyse interrompue).</span>
        <form method="post" action="index.php?page=alert-scan">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <button class="btn btn-sm btn-blue" type="submit">Analyser<?php echo $pendingCount > 20 ? ' les 20 plus récents' : ''; ?></button>
        </form>
    </div>
<?php endif; ?>

<div class="grid cols-4">
    <?php foreach ($cards as [$key, $label, $color, $icon]): ?>
        <article class="card stat"><div class="stat-icon <?php echo $color; ?>"><svg class="ic"><use href="#<?php echo $icon; ?>"/></svg></div><div><small><?php echo e($label); ?></small><strong><?php echo (int) $stats[$key]; ?></strong></div></article>
    <?php endforeach; ?>
</div>

<section class="card mt">
    <form class="filters" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="alerts">
        <div class="field">
            <label for="f-q">Recherche</label>
            <input id="f-q" type="search" name="q" maxlength="100" placeholder="Auteur, titre ou texte" value="<?php echo e($filters['q']); ?>">
        </div>
        <div class="field">
            <label for="f-niveau">Priorité</label>
            <select id="f-niveau" name="niveau">
                <option value="">Toutes</option>
                <?php foreach (['urgent', 'eleve', 'moyen'] as $value): ?>
                    <option value="<?php echo $value; ?>" <?php echo $filters['niveau'] === $value ? 'selected' : ''; ?>><?php echo e(AlertModel::NIVEAUX[$value]); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-statut">Suivi</label>
            <select id="f-statut" name="statut">
                <?php foreach (['ouverts' => 'À suivre', '' => 'Tous'] + AlertModel::STATUTS as $value => $label): ?>
                    <option value="<?php echo e($value); ?>" <?php echo $filters['statut'] === (string) $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button class="btn btn-blue" type="submit">Filtrer</button>
            <a class="btn btn-ghost" href="index.php?page=alerts">Réinitialiser</a>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <div class="empty-inline">Aucun signalement ne correspond à ces critères.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Priorité</th><th>Auteur</th><th>Texte</th><th>Suivi</th><th>Signalé le</th><th class="td-end">Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $name = $row['first_name'] . ' ' . $row['last_name']; ?>
                        <tr>
                            <td><span class="badge <?php echo e(AlertModel::NIVEAU_BADGES[$row['niveau']]); ?>"><?php echo e(AlertModel::NIVEAUX[$row['niveau']]); ?></span><small class="blog-excerpt-cell"><?php echo (int) $row['score']; ?> / 100</small></td>
                            <td><div class="person"><span class="avatar <?php echo e(avatarClass($row['auteur_role'])); ?>"><?php echo e(initials($name)); ?></span><div><strong><?php echo e($name); ?></strong><small><?php echo e(roleLabel($row['auteur_role'])); ?></small></div></div></td>
                            <td class="blog-text"><small class="alert-type"><?php echo e(AlertModel::TYPES[$row['type']]); ?></small><?php echo $row['contenu'] === null ? '<em>Texte supprimé</em>' : e(mb_strimwidth((string) preg_replace('/\s+/u', ' ', $row['contenu']), 0, 140, '…')); ?></td>
                            <td><span class="badge <?php echo e(AlertModel::STATUT_BADGES[$row['statut']]); ?>"><?php echo e(AlertModel::STATUTS[$row['statut']]); ?></span><?php if ($row['mod_first'] !== null): ?><small class="blog-excerpt-cell"><?php echo e($row['mod_first'] . ' ' . $row['mod_last']); ?></small><?php endif; ?></td>
                            <td><?php echo e(formatDate($row['created_at'], true)); ?></td>
                            <td><div class="row-actions"><a class="btn btn-sm btn-soft" href="index.php?page=alert-show&amp;id=<?php echo (int) $row['id_signalement']; ?>" aria-label="Lire le signalement de <?php echo e($name); ?>">Lire</a></div></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span><?php echo (int) $totalRows; ?> signalement<?php echo $totalRows > 1 ? 's' : ''; ?> · page <?php echo (int) $pageNumber; ?> sur <?php echo (int) $pages; ?></span>
            <?php if ($pages > 1): ?>
                <div class="pager-links">
                    <?php if ($pageNumber > 1): ?><a class="btn btn-sm btn-ghost" href="<?php echo e($pageUrl($pageNumber - 1)); ?>">Précédent</a><?php endif; ?>
                    <?php if ($pageNumber < $pages): ?><a class="btn btn-sm btn-ghost" href="<?php echo e($pageUrl($pageNumber + 1)); ?>">Suivant</a><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($role === 'admin'): ?>
    <section class="card mt">
        <div class="card-head"><div><h2>Professionnels habilités</h2><p>Seuls les médecins autorisés ici voient les signalements et reçoivent les alertes par e-mail.</p></div></div>
        <?php if ($doctors === []): ?>
            <div class="empty-inline">Aucun médecin actif pour le moment.</div>
        <?php else: ?>
            <ul class="alert-doctors">
                <?php foreach ($doctors as $d): ?>
                    <?php $dName = $d['first_name'] . ' ' . $d['last_name']; $on = (int) $d['habilite'] === 1; ?>
                    <li>
                        <div class="person"><span class="avatar av-violet"><?php echo e(initials($dName)); ?></span><div><strong><?php echo e($dName); ?></strong><small><?php echo e($d['speciality']); ?></small></div></div>
                        <form method="post" action="index.php?page=alert-access">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo (int) $d['id']; ?>">
                            <input type="hidden" name="do" value="<?php echo $on ? 'remove' : 'allow'; ?>">
                            <button class="btn btn-sm <?php echo $on ? 'btn-danger' : 'btn-ok'; ?>" type="submit" aria-label="<?php echo e(($on ? 'Retirer l\'accès de ' : 'Habiliter ') . $dName); ?>"><?php echo $on ? 'Retirer l\'accès' : 'Habiliter'; ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>
