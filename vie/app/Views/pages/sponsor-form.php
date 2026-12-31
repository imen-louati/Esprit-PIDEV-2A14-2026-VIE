<?php
$isEdit = $mode === 'edit';
$action = $isEdit ? 'index.php?page=sponsors-edit&id=' . (int) $sponsor['id'] : 'index.php?page=sponsors-create';
?>
<div class="page-head">
    <div>
        <h1><?php echo $isEdit ? 'Modifier le sponsor' : 'Nouveau sponsor'; ?></h1>
        <p><?php echo $isEdit ? 'Mettez à jour « ' . e($sponsor['nom']) . ' ».' : 'Un sponsor actif apparaît dans la section « Nos partenaires ».'; ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=sponsors">Retour à la liste</a>
    </div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<form class="card form form-wide" method="post" action="<?php echo e($action); ?>" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

    <div class="field<?php echo hasError($errors, 'nom'); ?>">
        <label for="nom">Nom du sponsor</label>
        <input id="nom" name="nom" type="text" minlength="2" maxlength="150" value="<?php echo e($form['nom']); ?>" required>
        <?php echo fieldError($errors, 'nom'); ?>
    </div>
    <div class="field<?php echo hasError($errors, 'description'); ?>">
        <label for="description">Description <span class="optional">(facultatif)</span></label>
        <textarea id="description" name="description" maxlength="500"><?php echo e($form['description']); ?></textarea>
        <?php echo fieldError($errors, 'description'); ?>
    </div>
    <div class="form-row">
        <div class="field<?php echo hasError($errors, 'website'); ?>">
            <label for="website">Site web <span class="optional">(facultatif)</span></label>
            <input id="website" name="website" type="url" maxlength="255" placeholder="https://" pattern="https?://.+" data-error-pattern="Adresse invalide (http:// ou https://)." value="<?php echo e($form['website']); ?>">
            <?php echo fieldError($errors, 'website'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'email'); ?>">
            <label for="email">E-mail de contact <span class="optional">(facultatif)</span></label>
            <input id="email" name="email" type="email" maxlength="255" value="<?php echo e($form['email']); ?>">
            <?php echo fieldError($errors, 'email'); ?>
        </div>
    </div>
    <div class="field<?php echo hasError($errors, 'status'); ?>">
        <label for="status">Statut</label>
        <select id="status" name="status" required>
            <?php foreach (\App\Core\FundingValidator::SPONSOR_STATUSES as $s): ?>
                <option value="<?php echo e($s); ?>" <?php echo $form['status'] === $s ? 'selected' : ''; ?>><?php echo e(sponsorStatusLabel($s)); ?></option>
            <?php endforeach; ?>
        </select>
        <?php echo fieldError($errors, 'status'); ?>
    </div>

    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?page=sponsors">Annuler</a>
        <button class="btn btn-primary" type="submit"><?php echo $isEdit ? 'Enregistrer les modifications' : 'Créer le sponsor'; ?></button>
    </div>
</form>
