<?php
use App\Models\BlogModel;

$query = array_filter(['q' => $filters['q'], 'statut' => $filters['statut']], fn($v) => $v !== '');
$pageUrl = function (int $p) use ($query): string {
    return 'index.php?' . http_build_query(['page' => 'admin-blogs'] + $query + ['p' => $p]);
};
$statutBadge = ['en_attente' => 'b-amber', 'publie' => 'b-green', 'refuse' => 'b-red'];
?>
<div class="page-head">
    <div>
        <h1>Blogs</h1>
        <p>Valider les blogs envoyés par la communauté : accepter pour publier, décliner pour refuser</p>
    </div>
    <div class="page-actions">
        <?php if ((int) $stats['en_attente'] > 0): ?>
            <a class="btn btn-blue" href="index.php?page=admin-blogs&amp;statut=en_attente">À valider (<?php echo (int) $stats['en_attente']; ?>)</a>
        <?php endif; ?>
        <a class="btn btn-ghost" href="index.php?page=admin-comments">Commentaires</a>
        <a class="btn btn-ghost" href="index.php?page=admin-reactions">Réactions</a>
        <a class="btn btn-primary" href="index.php?page=admin-blog-create"><svg class="ic"><use href="#i-plus"/></svg>Ajouter un blog</a>
    </div>
</div>

<div class="grid cols-4">
    <article class="card stat"><div class="stat-icon i-amber"><svg class="ic"><use href="#i-clock"/></svg></div><div><small>En attente</small><strong><?php echo (int) $stats['en_attente']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-green"><svg class="ic"><use href="#i-check"/></svg></div><div><small>Publiés</small><strong><?php echo (int) $stats['publies']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-pink"><svg class="ic"><use href="#i-x"/></svg></div><div><small>Refusés</small><strong><?php echo (int) $stats['refuses']; ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-blue"><svg class="ic"><use href="#i-heart"/></svg></div><div><small>Réactions</small><strong><?php echo (int) $reactionTotal; ?></strong></div></article>
</div>

<section class="card mt">
    <form class="filters" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="admin-blogs">
        <div class="field">
            <label for="f-q">Recherche</label>
            <input id="f-q" type="search" name="q" maxlength="100" placeholder="Titre, contenu ou auteur" value="<?php echo e($filters['q']); ?>">
        </div>
        <div class="field">
            <label for="f-statut">Statut</label>
            <select id="f-statut" name="statut">
                <option value="">Tous</option>
                <?php foreach (BlogModel::STATUT_LABELS as $value => $label): ?>
                    <option value="<?php echo e($value); ?>" <?php echo $filters['statut'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button class="btn btn-blue" type="submit">Filtrer</button>
            <a class="btn btn-ghost" href="index.php?page=admin-blogs">Réinitialiser</a>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <div class="empty-inline">Aucun blog ne correspond à ces critères.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Blog</th><th>Auteur</th><th>Statut</th><th>Réactions</th><th>Commentaires</th><th>Envoyé le</th><th class="td-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $author = $row['first_name'] . ' ' . $row['last_name']; ?>
                        <tr>
                            <td><strong><?php echo e($row['titre']); ?></strong><small class="blog-excerpt-cell"><?php echo e(mb_strimwidth($row['contenu'], 0, 70, '…')); ?></small></td>
                            <td><div class="person"><span class="avatar <?php echo e(avatarClass($row['auteur_role'])); ?>"><?php echo e(initials($author)); ?></span><div><strong><?php echo e($author); ?></strong><small><?php echo e(roleLabel($row['auteur_role'])); ?></small></div></div></td>
                            <td><span class="badge <?php echo e($statutBadge[$row['statut']]); ?>"><?php echo e(BlogModel::STATUT_LABELS[$row['statut']]); ?></span></td>
                            <td><?php echo (int) $row['nb_reactions']; ?></td>
                            <td><?php echo (int) $row['nb_commentaires']; ?></td>
                            <td><?php echo e(formatDate($row['created_at'], true)); ?></td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($row['statut'] !== 'publie'): ?>
                                        <form method="post" action="index.php?page=admin-blog-moderate">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id_blog']; ?>">
                                            <input type="hidden" name="do" value="accept">
                                            <button class="btn btn-sm btn-ok" type="submit">Accepter</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($row['statut'] !== 'refuse'): ?>
                                        <form method="post" action="index.php?page=admin-blog-moderate" data-confirm="Décliner ce blog ? Il ne sera pas visible par la communauté.">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $row['id_blog']; ?>">
                                            <input type="hidden" name="do" value="decline">
                                            <button class="btn btn-sm btn-ghost" type="submit">Décliner</button>
                                        </form>
                                    <?php endif; ?>
                                    <a class="btn btn-sm btn-soft" href="index.php?page=admin-blog-show&amp;id=<?php echo (int) $row['id_blog']; ?>" aria-label="Voir le blog <?php echo e($row['titre']); ?>"><svg class="ic"><use href="#i-eye"/></svg></a>
                                    <a class="btn btn-sm btn-soft" href="index.php?page=admin-blog-edit&amp;id=<?php echo (int) $row['id_blog']; ?>" aria-label="Modifier le blog <?php echo e($row['titre']); ?>"><svg class="ic"><use href="#i-note"/></svg></a>
                                    <form method="post" action="index.php?page=admin-blog-delete" data-confirm="Supprimer définitivement ce blog, ses réactions et ses commentaires ? Cette action est irréversible.">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id_blog']; ?>">
                                        <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer le blog <?php echo e($row['titre']); ?>"><svg class="ic"><use href="#i-trash"/></svg></button>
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
