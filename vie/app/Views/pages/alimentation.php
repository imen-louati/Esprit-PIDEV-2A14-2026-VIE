<?php
$isEdit = (int) $form['id_alim'] > 0;
?>
<div class="page-head">
    <div>
        <h1>Alimentation</h1>
        <p>Régimes alimentaires associés aux patients</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=stocks">Gérer les prix et stocks</a>
    </div>
</div>

<div class="grid main-side">
    <section class="card">
        <div class="card-head">
            <div><h2>Liste</h2><p><?php echo count($rows); ?> régime<?php echo count($rows) > 1 ? 's' : ''; ?></p></div>
        </div>
        <?php if ($rows === []): ?>
            <div class="empty-inline">Aucune alimentation enregistrée. Utilisez le formulaire pour en ajouter une.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>N°</th><th>Régime</th><th>Patient</th><th class="td-end">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td>#<?php echo (int) $row['id_alim']; ?></td>
                                <td><strong><?php echo e($row['regime']); ?></strong></td>
                                <td><?php echo e($row['patient_nom'] ?? '—'); ?></td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-sm btn-soft" href="index.php?page=alimentation&amp;id=<?php echo (int) $row['id_alim']; ?>" aria-label="Modifier l'alimentation <?php echo (int) $row['id_alim']; ?>"><svg class="ic"><use href="#i-note"/></svg></a>
                                        <form method="post" action="index.php?page=alimentation-delete" data-confirm="Supprimer cette alimentation ? Ses prix et stocks dans les points de vente seront aussi supprimés.">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id_alim" value="<?php echo (int) $row['id_alim']; ?>">
                                            <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer l'alimentation <?php echo (int) $row['id_alim']; ?>"><svg class="ic"><use href="#i-trash"/></svg></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <form class="card form" method="post" action="index.php?page=alimentation-save" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="id_alim" value="<?php echo (int) $form['id_alim']; ?>">
        <h2><?php echo $isEdit ? 'Modifier l\'alimentation #' . (int) $form['id_alim'] : 'Nouvelle alimentation'; ?></h2>

        <div class="field<?php echo hasError($errors, 'id_patient'); ?>">
            <label for="id_patient">Patient</label>
            <select id="id_patient" name="id_patient" required>
                <option value="">— Choisir —</option>
                <?php foreach ($patients as $p): ?>
                    <option value="<?php echo (int) $p['id']; ?>" <?php echo (int) $form['id_patient'] === (int) $p['id'] ? 'selected' : ''; ?>><?php echo e($p['first_name'] . ' ' . $p['last_name']); ?> (#<?php echo (int) $p['id']; ?>)</option>
                <?php endforeach; ?>
            </select>
            <?php echo fieldError($errors, 'id_patient'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'regime'); ?>">
            <label for="regime">Régime</label>
            <input id="regime" name="regime" type="text" minlength="2" maxlength="255" value="<?php echo e($form['regime']); ?>" placeholder="Ex. Hyperprotéiné, sans sel" required>
            <?php echo fieldError($errors, 'regime'); ?>
        </div>
        <div class="form-actions">
            <?php if ($isEdit): ?><a class="btn btn-ghost" href="index.php?page=alimentation">Annuler</a><?php endif; ?>
            <button class="btn btn-primary" type="submit"><?php echo $isEdit ? 'Enregistrer' : 'Ajouter'; ?></button>
        </div>
    </form>
</div>
