<?php
$isEdit = $mode === 'edit';
$action = $isEdit ? 'index.php?page=admin-blog-edit&id=' . (int) $blog['id_blog'] : 'index.php?page=admin-blog-create';
?>
<div class="page-head">
    <div>
        <h1><?php echo $isEdit ? 'Modifier le blog' : 'Nouveau blog'; ?></h1>
        <p><?php echo $isEdit ? 'Mettez à jour le contenu ou le statut de ce blog.' : 'Le blog sera publié sous votre nom d\'administrateur.'; ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=admin-blogs">Retour à la liste</a>
    </div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<form class="card form form-wide" method="post" action="<?php echo e($action); ?>" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

    <div class="field<?php echo hasError($errors, 'titre'); ?>">
        <label for="titre">Titre</label>
        <input id="titre" name="titre" type="text" minlength="5" maxlength="200"
               pattern=".*[A-Za-zÀ-ÿ؀-ۿ].*" data-error-pattern="Le titre doit contenir au moins une lettre."
               value="<?php echo e($form['titre']); ?>" required>
        <p class="hint">Entre 5 et 200 caractères.</p>
        <?php echo fieldError($errors, 'titre'); ?>
    </div>

    <div class="field<?php echo hasError($errors, 'contenu'); ?>">
        <label for="contenu">Contenu</label>
        <textarea id="contenu" name="contenu" rows="10" minlength="20" maxlength="5000" required><?php echo e($form['contenu']); ?></textarea>
        <p class="hint">Entre 20 et 5000 caractères.</p>
        <?php echo fieldError($errors, 'contenu'); ?>
    </div>

    <div class="field<?php echo hasError($errors, 'statut'); ?>">
        <label for="statut">Statut</label>
        <select id="statut" name="statut" required>
            <option value="publie" <?php echo $form['statut'] === 'publie' ? 'selected' : ''; ?>>Publié (visible par la communauté)</option>
            <option value="en_attente" <?php echo $form['statut'] === 'en_attente' ? 'selected' : ''; ?>>En attente de validation</option>
            <option value="refuse" <?php echo $form['statut'] === 'refuse' ? 'selected' : ''; ?>>Refusé (non visible)</option>
        </select>
        <?php echo fieldError($errors, 'statut'); ?>
    </div>

    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?page=admin-blogs">Annuler</a>
        <button class="btn btn-primary" type="submit"><?php echo $isEdit ? 'Enregistrer les modifications' : 'Créer le blog'; ?></button>
    </div>
</form>
