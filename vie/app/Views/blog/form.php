<?php
$isEdit = $mode === 'edit';
$action = $isEdit ? 'index.php?page=blog-edit&id=' . (int) $blog['id_blog'] : 'index.php?page=blog-create';
$cancel = $isEdit ? 'index.php?page=blog-show&id=' . (int) $blog['id_blog'] : 'index.php?page=blog';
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
                <a class="blog-back" href="<?php echo e($cancel); ?>">← Retour</a>

                <div class="blog-form-card glass">
                    <h1><?php echo $isEdit ? 'Modifier mon blog' : 'Écrire un blog'; ?></h1>
                    <p class="sub"><?php echo $isEdit
                        ? 'Après modification, votre blog sera de nouveau soumis à la validation de l\'administrateur avant d\'être visible par la communauté.'
                        : 'Partagez votre expérience ou un conseil avec la communauté. L\'administrateur validera votre blog avant sa publication. Évitez les informations médicales trop personnelles : un blog publié est lisible par tous.'; ?></p>

                    <?php if (isset($errors['_form'])): ?>
                        <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?php echo e($action); ?>" data-validate novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                        <div class="field<?php echo hasError($errors, 'titre'); ?>">
                            <label for="titre">Titre</label>
                            <input id="titre" name="titre" type="text" minlength="5" maxlength="200"
                                   pattern=".*[A-Za-zÀ-ÿ؀-ۿ].*" data-error-pattern="Le titre doit contenir au moins une lettre."
                                   value="<?php echo e($form['titre']); ?>" required>
                            <p class="blog-hint">Entre 5 et 200 caractères.</p>
                            <?php echo fieldError($errors, 'titre'); ?>
                        </div>

                        <div class="field<?php echo hasError($errors, 'contenu'); ?>">
                            <label for="contenu">Contenu</label>
                            <textarea id="contenu" name="contenu" rows="10" minlength="20" maxlength="5000" required><?php echo e($form['contenu']); ?></textarea>
                            <p class="blog-hint">Entre 20 et 5000 caractères.</p>
                            <?php echo fieldError($errors, 'contenu'); ?>
                        </div>

                        <p class="comment-notice">Pour mieux soutenir la communauté, les blogs et les commentaires sont analysés automatiquement : ceux qui expriment une détresse peuvent être lus par un modérateur ou un professionnel habilité, même avant leur publication. Ce n'est pas un diagnostic, et le site n'est pas surveillé en continu.</p>

                        <div class="blog-form-actions">
                            <a class="btn btn-ghost btn-sm" href="<?php echo e($cancel); ?>">Annuler</a>
                            <button class="btn btn-primary btn-sm" type="submit"><?php echo $isEdit ? 'Enregistrer' : 'Publier'; ?></button>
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
