<div class="page-head">
    <div>
        <h1>Prix et stocks</h1>
        <p>Ce que chaque point de vente propose, à quel prix et en quelle quantité</p>
    </div>
</div>

<div class="grid main-side">
    <section class="card">
        <div class="card-head">
            <div><h2>Liaisons</h2><p><?php echo count($rows); ?> ligne<?php echo count($rows) > 1 ? 's' : ''; ?></p></div>
        </div>
        <?php if ($rows === []): ?>
            <div class="empty-inline">Aucune liaison. Ajoutez d'abord une alimentation et un point de vente, puis associez-les ici.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Alimentation</th><th>Point de vente</th><th>Prix (TND)</th><th>Stock</th><th class="td-end">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><strong><?php echo e($row['regime']); ?></strong><small>#<?php echo (int) $row['id_alim']; ?></small></td>
                                <td><?php echo e($row['nom']); ?><small><?php echo e($row['ville']); ?></small></td>
                                <td><?php echo e(number_format((float) $row['prix'], 3, ',', ' ')); ?></td>
                                <td>
                                    <?php if ((int) $row['stock'] > 0): ?>
                                        <span class="badge b-green"><?php echo (int) $row['stock']; ?></span>
                                    <?php else: ?>
                                        <span class="badge b-red">Rupture</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-sm btn-soft" href="index.php?page=stocks&amp;id_alim=<?php echo (int) $row['id_alim']; ?>&amp;id_pv=<?php echo (int) $row['id_pv']; ?>" aria-label="Modifier"><svg class="ic"><use href="#i-note"/></svg></a>
                                        <form method="post" action="index.php?page=stocks-delete" data-confirm="Retirer ce produit de ce point de vente ?">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="id_alim" value="<?php echo (int) $row['id_alim']; ?>">
                                            <input type="hidden" name="id_pv" value="<?php echo (int) $row['id_pv']; ?>">
                                            <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer la liaison"><svg class="ic"><use href="#i-trash"/></svg></button>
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

    <form class="card form" method="post" action="index.php?page=stocks-save" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <h2><?php echo $isEdit ? 'Modifier prix et stock' : 'Ajouter ou mettre à jour'; ?></h2>

        <div class="field<?php echo hasError($errors, 'id_alim'); ?>">
            <label for="id_alim">Alimentation</label>
            <select id="id_alim" name="id_alim" required>
                <option value="">— Choisir —</option>
                <?php foreach ($alimentations as $a): ?>
                    <option value="<?php echo (int) $a['id_alim']; ?>" <?php echo (int) $form['id_alim'] === (int) $a['id_alim'] ? 'selected' : ''; ?>><?php echo e($a['regime']); ?> (#<?php echo (int) $a['id_alim']; ?>)</option>
                <?php endforeach; ?>
            </select>
            <?php echo fieldError($errors, 'id_alim'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'id_pv'); ?>">
            <label for="id_pv">Point de vente</label>
            <select id="id_pv" name="id_pv" required>
                <option value="">— Choisir —</option>
                <?php foreach ($points as $p): ?>
                    <option value="<?php echo (int) $p['id_pv']; ?>" <?php echo (int) $form['id_pv'] === (int) $p['id_pv'] ? 'selected' : ''; ?>><?php echo e($p['nom'] . ' — ' . $p['ville']); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo fieldError($errors, 'id_pv'); ?>
        </div>
        <div class="form-row">
            <div class="field<?php echo hasError($errors, 'prix'); ?>">
                <label for="prix">Prix (TND)</label>
                <input id="prix" name="prix" type="text" inputmode="decimal" maxlength="12" value="<?php echo e($form['prix']); ?>" placeholder="12.500" required>
                <?php echo fieldError($errors, 'prix'); ?>
            </div>
            <div class="field<?php echo hasError($errors, 'stock'); ?>">
                <label for="stock">Stock</label>
                <input id="stock" name="stock" type="text" inputmode="numeric" maxlength="9" pattern="[0-9]+" data-error-pattern="Entier positif ou nul." value="<?php echo e($form['stock']); ?>" required>
                <?php echo fieldError($errors, 'stock'); ?>
            </div>
        </div>
        <p class="hint">Si le couple alimentation / point de vente existe déjà, son prix et son stock sont remplacés.</p>
        <div class="form-actions">
            <?php if ($isEdit): ?><a class="btn btn-ghost" href="index.php?page=stocks">Annuler</a><?php endif; ?>
            <button class="btn btn-primary" type="submit">Enregistrer</button>
        </div>
    </form>
</div>
