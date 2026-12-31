<?php
$isEdit = $existing !== null;
$action = $isEdit ? 'index.php?page=diagnostics-edit&id=' . (int) $existing['id'] : 'index.php?page=diagnostics-create';
?>
<div class="page-head">
    <div>
        <h1><?php echo $isEdit ? 'Modifier le diagnostic' : 'Nouveau diagnostic'; ?></h1>
        <p>Seul le patient voit ce résumé. Pour informer ses proches, publiez ensuite une mise à jour. L'évolution est calculée automatiquement par rapport à la fiche précédente.</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="index.php?page=diagnostics">Retour à la liste</a></div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<?php if ($previous !== null): ?>
    <section class="context-box" aria-label="Diagnostic précédent">
        <div class="context-head">
            <strong><?php echo $previousIsParent ? 'Diagnostic précédent' : 'Dernier diagnostic connu'; ?></strong>
            <span class="muted"><?php echo e(formatDate($previous['created_at'])); ?><?php if (isset($previous['days_ago'])): ?> · il y a <?php echo (int) $previous['days_ago']; ?> jour<?php echo (int) $previous['days_ago'] > 1 ? 's' : ''; ?><?php endif; ?></span>
        </div>
        <p class="context-title"><?php echo e($previous['title']); ?></p>
        <div class="diag-indicators">
            <?php echo gravityGauge((int) $previous['niveau_gravite']); ?>
            <span class="badge <?php echo evolutionBadge($previous['statut_evolution']); ?>"><?php echo e(evolutionLabel($previous['statut_evolution'])); ?></span>
        </div>
        <?php if (!empty($previous['symptomes_cles'])): ?><p><small class="muted">Symptômes :</small> <span class="pre-line"><?php echo e($previous['symptomes_cles']); ?></span></p><?php endif; ?>
        <?php if (!empty($previous['traitement_prescrit'])): ?><p><small class="muted">Médicaments :</small> <span class="pre-line"><?php echo e($previous['traitement_prescrit']); ?></span></p><?php endif; ?>
        <a class="btn btn-sm btn-ghost" href="index.php?page=diagnostics-history&amp;patient_id=<?php echo (int) $previous['patient_id']; ?>">Voir tout l'historique</a>
    </section>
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
            <?php if ($patients !== [] && $previous === null): ?><p class="hint">Le rappel du dernier diagnostic s'affiche quand le patient est présélectionné : utilisez « Nouveau suivi » depuis la liste des diagnostics.</p><?php endif; ?>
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

    <div class="form-row">
        <div class="field<?php echo hasError($errors, 'niveau_gravite'); ?>">
            <label for="niveau_gravite">Niveau de gravité</label>
            <select id="niveau_gravite" name="niveau_gravite" required>
                <?php foreach ($gravityLevels as $level => $label): ?>
                    <option value="<?php echo (int) $level; ?>" <?php echo $form['niveau_gravite'] === (string) $level ? 'selected' : ''; ?>><?php echo (int) $level; ?> / 4 · <?php echo e($label); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="hint">Sert à calculer l'évolution : amélioration, stable ou aggravation par rapport à la fiche précédente.</p>
            <?php echo fieldError($errors, 'niveau_gravite'); ?>
        </div>
    </div>

    <div class="field<?php echo hasError($errors, 'symptomes_cles'); ?>">
        <label for="symptomes_cles">Symptômes clés <span class="optional">(facultatif)</span></label>
        <textarea id="symptomes_cles" name="symptomes_cles" maxlength="2000" rows="3" placeholder="Un symptôme par ligne ou séparés par des virgules"><?php echo e($form['symptomes_cles']); ?></textarea>
        <?php echo fieldError($errors, 'symptomes_cles'); ?>
    </div>

    <div class="field<?php echo hasError($errors, 'traitement_prescrit'); ?>">
        <label for="traitement_prescrit">Médicaments prescrits <span class="optional">(facultatif)</span></label>
        <textarea id="traitement_prescrit" name="traitement_prescrit" maxlength="2000" rows="3" placeholder="Un médicament par ligne ou séparés par des virgules"><?php echo e($form['traitement_prescrit']); ?></textarea>
        <?php echo fieldError($errors, 'traitement_prescrit'); ?>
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
