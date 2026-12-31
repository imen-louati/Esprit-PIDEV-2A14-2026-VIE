<?php
$isEdit = (int) $form['id_pv'] > 0;
?>
<div class="page-head">
    <div>
        <h1>Points de vente</h1>
        <p>Lieux de vente affichés sur la carte des patients</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=stocks">Gérer les prix et stocks</a>
    </div>
</div>

<div class="grid main-side">
    <section class="card">
        <div class="card-head">
            <div><h2>Liste</h2><p><?php echo count($rows); ?> point<?php echo count($rows) > 1 ? 's' : ''; ?> de vente</p></div>
        </div>
        <?php if ($rows === []): ?>
            <div class="empty-inline">Aucun point de vente enregistré. Utilisez le formulaire pour en ajouter un.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nom</th><th>Ville</th><th>Adresse</th><th>Position</th><th class="td-end">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <?php $located = $row['latitude'] !== null && $row['longitude'] !== null; ?>
                            <tr>
                                <td><strong><?php echo e($row['nom']); ?></strong></td>
                                <td><?php echo e($row['ville']); ?></td>
                                <td><?php echo e($row['adresse'] ?? '—'); ?></td>
                                <td>
                                    <?php if ($located): ?>
                                        <span class="badge b-green">Sur la carte</span>
                                    <?php else: ?>
                                        <span class="badge b-amber">Sans position</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-sm btn-soft" href="index.php?page=points-vente&amp;id=<?php echo (int) $row['id_pv']; ?>" aria-label="Modifier <?php echo e($row['nom']); ?>"><svg class="ic"><use href="#i-note"/></svg></a>
                                        <form method="post" action="index.php?page=points-vente-delete" data-confirm="Supprimer <?php echo e($row['nom']); ?> ? Ses prix et stocks seront aussi supprimés.">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id_pv" value="<?php echo (int) $row['id_pv']; ?>">
                                            <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer <?php echo e($row['nom']); ?>"><svg class="ic"><use href="#i-trash"/></svg></button>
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

    <form class="card form" method="post" action="index.php?page=points-vente-save" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="id_pv" value="<?php echo (int) $form['id_pv']; ?>">
        <h2><?php echo $isEdit ? 'Modifier le point de vente' : 'Nouveau point de vente'; ?></h2>

        <div class="field<?php echo hasError($errors, 'nom'); ?>">
            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" minlength="2" maxlength="150" value="<?php echo e($form['nom']); ?>" required>
            <?php echo fieldError($errors, 'nom'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'ville'); ?>">
            <label for="ville">Ville</label>
            <input id="ville" name="ville" type="text" minlength="2" maxlength="100" value="<?php echo e($form['ville']); ?>" required>
            <?php echo fieldError($errors, 'ville'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'adresse'); ?>">
            <label for="adresse">Adresse <span class="optional">(facultatif)</span></label>
            <input id="adresse" name="adresse" type="text" maxlength="255" value="<?php echo e($form['adresse']); ?>">
            <?php echo fieldError($errors, 'adresse'); ?>
        </div>
        <div class="form-row">
            <div class="field<?php echo hasError($errors, 'latitude'); ?>">
                <label for="latitude">Latitude</label>
                <input id="latitude" name="latitude" type="text" inputmode="decimal" maxlength="12" value="<?php echo e($form['latitude']); ?>" placeholder="36.8065">
                <?php echo fieldError($errors, 'latitude'); ?>
            </div>
            <div class="field<?php echo hasError($errors, 'longitude'); ?>">
                <label for="longitude">Longitude</label>
                <input id="longitude" name="longitude" type="text" inputmode="decimal" maxlength="12" value="<?php echo e($form['longitude']); ?>" placeholder="10.1815">
                <?php echo fieldError($errors, 'longitude'); ?>
            </div>
        </div>
        <p class="hint">Sans latitude ni longitude, le point de vente n'apparaît pas sur la carte. Exemple : Tunis centre = 36.8065 / 10.1815.</p>
        <div class="form-actions">
            <?php if ($isEdit): ?><a class="btn btn-ghost" href="index.php?page=points-vente">Annuler</a><?php endif; ?>
            <button class="btn btn-primary" type="submit"><?php echo $isEdit ? 'Enregistrer' : 'Ajouter'; ?></button>
        </div>
    </form>
</div>
