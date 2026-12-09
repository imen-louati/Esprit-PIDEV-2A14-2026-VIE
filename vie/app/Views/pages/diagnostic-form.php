<?php
$isEdit = $existing !== null;
$action = $isEdit ? 'index.php?page=diagnostics-edit&id=' . (int) $existing['id'] : 'index.php?page=diagnostics-create';
?>
<div class="page-head">
    <div>
        <h1><?php echo $isEdit ? 'Modifier le diagnostic' : 'Nouveau diagnostic'; ?></h1>
        <p>Seul le patient voit ce résumé. Pour informer ses proches, publiez ensuite une mise à jour.</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="index.php?page=diagnostics">Retour à la liste</a></div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<form class="card form form-wide" method="post" action="<?php echo e($action); ?>" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

    <div class="field<?php echo hasError($errors, 'patient_id'); ?>">
        <label for="patient_id">Patient</label>
        <?php if ($isEdit): ?>
            <input type="text" value="<?php echo e($existing['p_first'] . ' ' . $existing['p_last']); ?>" disabled>
        <?php else: ?>
            <select id="patient_id" name="patient_id" required>
                <option value="">Choisir</option>
                <?php foreach ($patients as $p): ?>
                    <option value="<?php echo (int) $p['id']; ?>" <?php echo $form['patient_id'] === (string) $p['id'] ? 'selected' : ''; ?>><?php echo e($p['first_name'] . ' ' . $p['last_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($patients === []): ?><p class="hint">Aucun patient : confirmez d'abord un rendez-vous.</p><?php endif; ?>
        <?php endif; ?>
        <?php echo fieldError($errors, 'patient_id'); ?>
    </div>

    <div class="field<?php echo hasError($errors, 'title'); ?>">
        <label for="title">Titre</label>
        <input id="title" name="title" type="text" minlength="3" maxlength="150" value="<?php echo e($form['title']); ?>" required>
        <?php echo fieldError($errors, 'title'); ?>
    </div>

    <div class="form-row">
        <div class="field<?php echo hasError($errors, 'cancer_type'); ?>">
            <label for="cancer_type">Type de cancer <span class="optional">(facultatif)</span></label>
            <select id="cancer_type" name="cancer_type">
                <option value="">—</option>
                <?php foreach ($cancerTypes as $item): ?>
                    <option value="<?php echo e($item); ?>" <?php echo $form['cancer_type'] === $item ? 'selected' : ''; ?>><?php echo e($item); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo fieldError($errors, 'cancer_type'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'stage'); ?>">
            <label for="stage">Stade <span class="optional">(facultatif)</span></label>
            <select id="stage" name="stage">
                <option value="">—</option>
                <?php foreach ($stages as $item): ?>
                    <option value="<?php echo e($item); ?>" <?php echo $form['stage'] === $item ? 'selected' : ''; ?>><?php echo e($item); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo fieldError($errors, 'stage'); ?>
        </div>
    </div>

    <div class="field<?php echo hasError($errors, 'summary'); ?>">
        <label for="summary">Résumé</label>
        <textarea id="summary" name="summary" minlength="10" maxlength="5000" required><?php echo e($form['summary']); ?></textarea>
        <?php echo fieldError($errors, 'summary'); ?>
    </div>

    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?page=diagnostics">Annuler</a>
        <button class="btn btn-primary" type="submit"><?php echo $isEdit ? 'Enregistrer' : 'Enregistrer le diagnostic'; ?></button>
    </div>
</form>
