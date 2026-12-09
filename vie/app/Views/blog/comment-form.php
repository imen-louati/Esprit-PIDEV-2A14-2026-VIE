<?php
$id = (int) $comment['id_commentaire'];
$back = 'index.php?page=blog-show&id=' . (int) $comment['id_blog'] . '#comment-' . $id;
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
                <a class="blog-back" href="<?php echo e($back); ?>">← Retour au blog</a>

                <div class="blog-form-card glass">
                    <h1>Modifier mon commentaire</h1>
                    <p class="sub">Sous le blog « <?php echo e($blog['titre']); ?> »</p>

                    <?php if (isset($errors['_form'])): ?>
                        <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
                    <?php endif; ?>

                    <form method="post" action="index.php?page=comment-edit&amp;id=<?php echo $id; ?>" data-validate novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                        <div class="field<?php echo hasError($errors, 'contenu'); ?>">
                            <label for="contenu">Commentaire</label>
                            <textarea id="contenu" name="contenu" rows="5" minlength="2" maxlength="1000" required><?php echo e($contenu); ?></textarea>
                            <p class="blog-hint">Entre 2 et 1000 caractères.</p>
                            <?php echo fieldError($errors, 'contenu'); ?>
                        </div>

                        <div class="blog-form-actions">
                            <a class="btn btn-ghost btn-sm" href="<?php echo e($back); ?>">Annuler</a>
                            <button class="btn btn-primary btn-sm" type="submit">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../../../includes/scripts.php'; ?>
    <script src="assets/js/forms.js"></script>
</body>
</html>
