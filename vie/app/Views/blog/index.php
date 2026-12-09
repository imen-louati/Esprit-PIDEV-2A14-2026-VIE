<?php
$query = array_filter(['q' => $q, 'mine' => $mine ? '1' : ''], fn($v) => $v !== '');
$pageUrl = function (int $p) use ($query): string {
    return 'index.php?' . http_build_query(['page' => 'blog'] + $query + ['p' => $p]);
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../../../includes/head.php'; ?>
</head>
<body>
    <div class="page-bg" aria-hidden="true"></div>
    <?php require_once __DIR__ . '/../../../includes/navbar.php'; ?>

    <main>
        <section class="section blog-page">
            <div class="container">
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert"><?php echo e($flash['message']); ?></div>
                <?php endforeach; ?>

                <div class="blog-head">
                    <div>
                        <h1><?php echo $mine ? 'Mes blogs' : 'Blog communautaire'; ?></h1>
                        <p><?php echo $mine
                            ? 'Les blogs que vous avez écrits, avec leur statut : en attente de validation, publié ou refusé.'
                            : 'Un espace où patients et proches partagent leur expérience, leurs conseils et leur soutien.'; ?></p>
                    </div>
                    <div class="blog-head-actions">
                        <?php if ($user !== null): ?>
                            <?php if ($mine): ?>
                                <a class="btn btn-ghost btn-sm" href="index.php?page=blog">Tous les blogs</a>
                            <?php else: ?>
                                <a class="btn btn-ghost btn-sm" href="index.php?page=blog&amp;mine=1">Mes blogs</a>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($canWrite): ?>
                            <a class="btn btn-primary btn-sm" href="index.php?page=blog-create">Écrire un blog</a>
                        <?php endif; ?>
                    </div>
                </div>

                <form class="blog-search" method="get" action="index.php" role="search">
                    <input type="hidden" name="page" value="blog">
                    <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
                    <div class="field">
                        <label for="q">Rechercher</label>
                        <input id="q" type="search" name="q" maxlength="100" placeholder="Titre, contenu ou auteur" value="<?php echo e($q); ?>">
                    </div>
                    <button class="btn btn-ghost btn-sm" type="submit">Rechercher</button>
                </form>

                <?php if ($rows === []): ?>
                    <div class="blog-empty glass">
                        <p><?php echo $q !== '' ? 'Aucun blog ne correspond à votre recherche.' : 'Aucun blog pour le moment.'; ?></p>
                        <?php if ($canWrite): ?>
                            <a class="btn btn-primary btn-sm" href="index.php?page=blog-create">Écrire le premier blog</a>
                        <?php elseif ($user === null): ?>
                            <a class="btn btn-primary btn-sm" href="index.php?page=login">Se connecter</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="blog-grid">
                        <?php foreach ($rows as $row): ?>
                            <?php $author = $row['first_name'] . ' ' . $row['last_name']; ?>
                            <article class="blog-card glass">
                                <div class="blog-tags">
                                    <span class="blog-tag"><?php echo e(roleLabel($row['auteur_role'])); ?></span>
                                    <?php if ($row['statut'] === 'en_attente'): ?><span class="blog-tag blog-tag-warn">En attente de validation</span><?php endif; ?>
                                    <?php if ($row['statut'] === 'refuse'): ?><span class="blog-tag blog-tag-bad">Refusé</span><?php endif; ?>
                                </div>
                                <h2><a href="index.php?page=blog-show&amp;id=<?php echo (int) $row['id_blog']; ?>"><?php echo e($row['titre']); ?></a></h2>
                                <p class="blog-meta">Par <?php echo e($author); ?> · <?php echo e(formatDate($row['created_at'])); ?></p>
                                <p class="blog-excerpt"><?php echo e(mb_strimwidth($row['contenu'], 0, 170, '…')); ?></p>
                                <div class="blog-card-foot">
                                    <span><?php echo (int) $row['nb_reactions']; ?> réaction<?php echo (int) $row['nb_reactions'] > 1 ? 's' : ''; ?> · <?php echo (int) $row['nb_commentaires']; ?> commentaire<?php echo (int) $row['nb_commentaires'] > 1 ? 's' : ''; ?></span>
                                    <a class="link-arrow" href="index.php?page=blog-show&amp;id=<?php echo (int) $row['id_blog']; ?>">Lire
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="blog-pager">
                        <span><?php echo (int) $total; ?> blog<?php echo $total > 1 ? 's' : ''; ?> · page <?php echo (int) $pageNumber; ?> sur <?php echo (int) $pages; ?></span>
                        <?php if ($pages > 1): ?>
                            <div class="blog-pager-links">
                                <?php if ($pageNumber > 1): ?><a class="btn btn-ghost btn-sm" href="<?php echo e($pageUrl($pageNumber - 1)); ?>">Précédent</a><?php endif; ?>
                                <?php if ($pageNumber < $pages): ?><a class="btn btn-ghost btn-sm" href="<?php echo e($pageUrl($pageNumber + 1)); ?>">Suivant</a><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../../../includes/scripts.php'; ?>
</body>
</html>
