<?php
use App\Models\ReactionModel;

$author = $blog['first_name'] . ' ' . $blog['last_name'];
$id = (int) $blog['id_blog'];
$statut = $blog['statut'];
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

                <?php if ($statut === 'en_attente'): ?>
                    <div class="alert alert-info" role="status">
                        <?php echo $isOwner
                            ? 'Votre blog est en attente de validation par l\'administrateur. Les autres utilisateurs ne le voient pas encore.'
                            : 'Ce blog est en attente de validation : il n\'est visible que par son auteur et par l\'administrateur.'; ?>
                    </div>
                <?php elseif ($statut === 'refuse'): ?>
                    <div class="alert alert-warning" role="status">
                        <?php echo $isOwner ? 'Votre blog a été refusé par l\'administrateur.' : 'Ce blog a été refusé : il n\'est visible que par son auteur et par l\'administrateur.'; ?>
                        <?php if (!empty($blog['raison_refus'])): ?><br><strong>Raison :</strong> <?php echo e($blog['raison_refus']); ?><?php endif; ?>
                        <?php if ($isOwner): ?><br>Modifiez-le pour le soumettre à nouveau.<?php endif; ?>
                    </div>
                <?php endif; ?>

                <a class="blog-back" href="index.php?page=blog">← Tous les blogs</a>

                <article class="blog-article glass">
                    <div class="blog-tags">
                        <span class="blog-tag"><?php echo e(roleLabel($blog['auteur_role'])); ?></span>
                    </div>
                    <h1><?php echo e($blog['titre']); ?></h1>
                    <p class="blog-meta">Par <?php echo e($author); ?> · <?php echo e(formatDate($blog['created_at'], true)); ?></p>

                    <div class="blog-text"><?php echo e($blog['contenu']); ?></div>

                    <?php if ($isOwner): ?>
                        <div class="blog-owner-actions">
                            <a class="btn btn-ghost btn-sm" href="index.php?page=blog-edit&amp;id=<?php echo $id; ?>">Modifier</a>
                            <form method="post" action="index.php?page=blog-delete" data-confirm="Supprimer définitivement ce blog, ses réactions et ses commentaires ?">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>

                <?php if ($isPublished): ?>
                    <section class="blog-reactions glass" aria-labelledby="reactions-title">
                        <h2 id="reactions-title">Réactions</h2>

                        <div class="react-bar">
                            <?php foreach (ReactionModel::TYPES as $type => $label): ?>
                                <?php if ($canReact): ?>
                                    <form method="post" action="index.php?page=react">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id_blog" value="<?php echo $id; ?>">
                                        <input type="hidden" name="type" value="<?php echo e($type); ?>">
                                        <button class="react-btn<?php echo $myReaction === $type ? ' is-active' : ''; ?>" type="submit" aria-pressed="<?php echo $myReaction === $type ? 'true' : 'false'; ?>">
                                            <?php echo e($label); ?> <strong><?php echo (int) $counts[$type]; ?></strong>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="react-btn"><?php echo e($label); ?> <strong><?php echo (int) $counts[$type]; ?></strong></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($user === null): ?>
                            <p class="react-note"><a href="index.php?page=login">Connectez-vous</a> pour réagir et commenter.</p>
                        <?php elseif ($isOwner): ?>
                            <p class="react-note">Vous ne pouvez pas réagir à votre propre blog, mais vous pouvez répondre aux commentaires.</p>
                        <?php else: ?>
                            <p class="react-note">Cliquez sur votre réaction une seconde fois pour la retirer.</p>
                        <?php endif; ?>

                        <?php if ($reactors !== []): ?>
                            <div class="react-list">
                                <?php foreach ($reactors as $r): ?>
                                    <span><strong><?php echo e($r['first_name'] . ' ' . $r['last_name']); ?></strong> · <?php echo e(ReactionModel::TYPES[$r['type']]); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="blog-comments glass" id="commentaires" aria-labelledby="comments-title">
                        <h2 id="comments-title">Commentaires <span class="blog-count"><?php echo count($comments); ?></span></h2>

                        <?php if ($canComment): ?>
                            <form class="comment-form" method="post" action="index.php?page=comment-create" data-validate novalidate>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="id_blog" value="<?php echo $id; ?>">
                                <div class="field">
                                    <label class="blog-sr" for="commentaire">Votre commentaire</label>
                                    <textarea id="commentaire" name="contenu" rows="3" minlength="2" maxlength="1000" placeholder="Écrivez un commentaire…" required></textarea>
                                </div>
                                <div class="comment-form-foot">
                                    <button class="btn btn-primary btn-sm" type="submit">Commenter</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="react-note"><a href="index.php?page=login">Connectez-vous</a> pour écrire un commentaire.</p>
                        <?php endif; ?>

                        <?php if ($comments === []): ?>
                            <p class="comment-empty">Aucun commentaire pour le moment. Soyez le premier à répondre.</p>
                        <?php else: ?>
                            <div class="comment-list">
                                <?php foreach ($comments as $c): ?>
                                    <?php
                                    $cName = $c['first_name'] . ' ' . $c['last_name'];
                                    $cMine = $userId !== 0 && $userId === (int) $c['id_auteur'];
                                    $cCanDelete = $cMine || $isOwner || $isAdmin;
                                    ?>
                                    <article class="comment" id="comment-<?php echo (int) $c['id_commentaire']; ?>">
                                        <span class="comment-avatar" aria-hidden="true"><?php echo e(initials($cName)); ?></span>
                                        <div class="comment-body">
                                            <div class="comment-bubble">
                                                <strong><?php echo e($cName); ?></strong>
                                                <span class="blog-tag"><?php echo e(roleLabel($c['auteur_role'])); ?></span>
                                                <p class="blog-text"><?php echo e($c['contenu']); ?></p>
                                            </div>
                                            <div class="comment-meta">
                                                <span><?php echo e(formatDate($c['created_at'], true)); ?><?php echo $c['updated_at'] !== $c['created_at'] ? ' · modifié' : ''; ?></span>
                                                <?php if ($cMine): ?>
                                                    <a class="comment-link" href="index.php?page=comment-edit&amp;id=<?php echo (int) $c['id_commentaire']; ?>">Modifier</a>
                                                <?php endif; ?>
                                                <?php if ($cCanDelete): ?>
                                                    <form class="comment-inline" method="post" action="index.php?page=comment-delete" data-confirm="Supprimer ce commentaire ?">
                                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                        <input type="hidden" name="id" value="<?php echo (int) $c['id_commentaire']; ?>">
                                                        <button class="comment-link" type="submit">Supprimer</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../../../includes/scripts.php'; ?>
    <script src="assets/js/forms.js"></script>
</body>
</html>
