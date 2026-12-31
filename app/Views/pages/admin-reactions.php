<?php
use App\Models\ReactionModel;

$query = array_filter(['q' => $filters['q'], 'type' => $filters['type']], fn($v) => $v !== '');
$pageUrl = function (int $p) use ($query): string {
    return 'index.php?' . http_build_query(['page' => 'admin-reactions'] + $query + ['p' => $p]);
};
?>
<div class="page-head">
    <div>
        <h1>Réactions</h1>
        <p>Toutes les réactions laissées sous les blogs de la communauté</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=admin-blogs">Voir les blogs</a>
    </div>
</div>

<div class="grid cols-4">
    <?php foreach (ReactionModel::TYPES as $type => $label): ?>
        <article class="card stat"><div><small><?php echo e($label); ?></small><strong><?php echo (int) $totals[$type]; ?></strong></div></article>
    <?php endforeach; ?>
</div>

<section class="card mt">
    <form class="filters" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="admin-reactions">
        <div class="field">
            <label for="f-q">Recherche</label>
            <input id="f-q" type="search" name="q" maxlength="100" placeholder="Titre du blog ou nom" value="<?php echo e($filters['q']); ?>">
        </div>
        <div class="field">
            <label for="f-type">Type</label>
            <select id="f-type" name="type">
                <option value="">Tous</option>
                <?php foreach (ReactionModel::TYPES as $type => $label): ?>
                    <option value="<?php echo e($type); ?>" <?php echo $filters['type'] === $type ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button class="btn btn-blue" type="submit">Filtrer</button>
            <a class="btn btn-ghost" href="index.php?page=admin-reactions">Réinitialiser</a>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <div class="empty-inline">Aucune réaction ne correspond à ces critères.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Utilisateur</th><th>Réaction</th><th>Blog</th><th>Date</th><th class="td-end">Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $name = $row['first_name'] . ' ' . $row['last_name']; ?>
                        <tr>
                            <td><div class="person"><span class="avatar <?php echo e(avatarClass($row['role'])); ?>"><?php echo e(initials($name)); ?></span><div><strong><?php echo e($name); ?></strong><small><?php echo e(roleLabel($row['role'])); ?></small></div></div></td>
                            <td><?php echo e(ReactionModel::TYPES[$row['type']]); ?></td>
                            <td><a href="index.php?page=admin-blog-show&amp;id=<?php echo (int) $row['id_blog']; ?>"><strong><?php echo e($row['titre']); ?></strong></a></td>
                            <td><?php echo e(formatDate($row['created_at'], true)); ?></td>
                            <td>
                                <div class="row-actions">
                                    <form method="post" action="index.php?page=admin-reaction-delete" data-confirm="Supprimer cette réaction ?">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id_reaction']; ?>">
                                        <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer la réaction de <?php echo e($name); ?>"><svg class="ic"><use href="#i-trash"/></svg></button>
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
