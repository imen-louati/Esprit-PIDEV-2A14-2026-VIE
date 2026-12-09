<div class="page-head">
    <div>
        <h1>Nouvelle mise à jour proche</h1>
        <p>Rédigez un message clair pour les proches de <?php echo e($diag['first_name'] . ' ' . $diag['last_name']); ?>. Ils le verront uniquement si le patient l'autorise.</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="index.php?page=diagnostics">Retour</a></div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<form class="card form form-wide" method="post" action="index.php?page=updates-create" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
    <input type="hidden" name="diagnostic_id" value="<?php echo (int) $diag['id']; ?>">

    <div class="form-row">
        <div class="field"><label>Diagnostic</label><input type="text" value="<?php echo e($diag['title']); ?>" disabled></div>
        <div class="field"><label>Code proche</label><input type="text" value="<?php echo e($diag['share_code']); ?>" disabled></div>
    </div>
    <div class="field<?php echo hasError($errors, 'message'); ?>">
        <label for="message">Message pour les proches</label>
        <textarea id="message" name="message" minlength="5" maxlength="1000" required><?php echo e($message); ?></textarea>
        <?php echo fieldError($errors, 'message'); ?>
        <p class="hint">Évitez les détails médicaux superflus : écrivez ce que les proches ont besoin de savoir.</p>
    </div>
    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?page=diagnostics">Annuler</a>
        <button class="btn btn-primary" type="submit">Publier</button>
    </div>
</form>
