<?php
$isEdit = $mode === 'edit';
$action = $isEdit ? 'index.php?page=events-edit&id=' . (int) $event['id'] : 'index.php?page=events-create';
?>
<div class="page-head">
    <div>
        <h1><?php echo $isEdit ? 'Modifier l\'événement' : 'Nouvel événement'; ?></h1>
        <p><?php echo $isEdit ? 'Mettez à jour « ' . e($event['titre']) . ' ».' : 'Un événement publié apparaît aussitôt dans les espaces patient, proche et médecin.'; ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=events">Retour à la liste</a>
    </div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<form class="card form form-wide" method="post" action="<?php echo e($action); ?>" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

    <h2>Informations</h2>
    <div class="field<?php echo hasError($errors, 'titre'); ?>">
        <label for="titre">Titre</label>
        <input id="titre" name="titre" type="text" minlength="3" maxlength="150" value="<?php echo e($form['titre']); ?>" required>
        <?php echo fieldError($errors, 'titre'); ?>
    </div>
    <div class="form-row">
        <div class="field<?php echo hasError($errors, 'type'); ?>">
            <label for="type">Type</label>
            <select id="type" name="type" required>
                <?php foreach ($types as $key => $label): ?>
                    <option value="<?php echo e($key); ?>" <?php echo $form['type'] === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo fieldError($errors, 'type'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'event_date'); ?>">
            <label for="event_date">Date et heure</label>
            <input id="event_date" name="event_date" type="datetime-local" <?php echo $isEdit ? '' : 'min="' . e(date('Y-m-d\TH:i')) . '"'; ?> data-error-min="La date doit être dans le futur." value="<?php echo e($form['event_date']); ?>" required>
            <?php echo fieldError($errors, 'event_date'); ?>
        </div>
    </div>
    <div class="field<?php echo hasError($errors, 'description'); ?>">
        <label for="description">Description</label>
        <textarea id="description" name="description" minlength="10" maxlength="2000" required><?php echo e($form['description']); ?></textarea>
        <?php echo fieldError($errors, 'description'); ?>
    </div>

    <div class="form-section">
        <h2>Lieu et collecte</h2>
        <div class="form-row">
            <div class="field<?php echo hasError($errors, 'lieu'); ?>">
                <label for="lieu">Lieu</label>
                <input id="lieu" name="lieu" type="text" minlength="2" maxlength="150" placeholder="Ex. Palais des congrès, Tunis ou En ligne" value="<?php echo e($form['lieu']); ?>" required>
                <?php echo fieldError($errors, 'lieu'); ?>
            </div>
            <div class="field<?php echo hasError($errors, 'centre_id'); ?>">
                <label for="centre_id">Centre de soins <span class="optional">(facultatif)</span></label>
                <select id="centre_id" name="centre_id">
                    <option value="">Aucun</option>
                    <?php foreach ($centres as $centre): ?>
                        <option value="<?php echo (int) $centre['id']; ?>" <?php echo $form['centre_id'] === (string) $centre['id'] ? 'selected' : ''; ?>><?php echo e($centre['nom'] . ' — ' . $centre['ville']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php echo fieldError($errors, 'centre_id'); ?>
            </div>
        </div>
        <div class="form-row">
            <div class="field<?php echo hasError($errors, 'goal_amount'); ?>">
                <label for="goal_amount">Objectif de collecte (TND) <span class="optional">(facultatif)</span></label>
                <input id="goal_amount" name="goal_amount" type="text" inputmode="decimal" maxlength="10" pattern="[0-9]{1,7}([.,][0-9]{1,2})?" data-error-pattern="Montant invalide (ex. 5000 ou 5000,50)." value="<?php echo e($form['goal_amount']); ?>">
                <?php echo fieldError($errors, 'goal_amount'); ?>
            </div>
            <div class="field<?php echo hasError($errors, 'capacite'); ?>">
                <label for="capacite">Nombre de places <span class="optional">(facultatif)</span></label>
                <input id="capacite" name="capacite" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{1,6}" data-error-pattern="Nombre entier de places (ex. 80)." value="<?php echo e($form['capacite']); ?>">
                <p class="hint">Vide = places illimitées. Les inscriptions se ferment quand c'est complet.</p>
                <?php echo fieldError($errors, 'capacite'); ?>
            </div>
        </div>
        <div class="form-row">
            <div class="field<?php echo hasError($errors, 'status'); ?>">
                <label for="status">Statut</label>
                <select id="status" name="status" required>
                    <?php foreach (\App\Core\FundingValidator::EVENT_STATUSES as $s): ?>
                        <option value="<?php echo e($s); ?>" <?php echo $form['status'] === $s ? 'selected' : ''; ?>><?php echo e(eventStatusLabel($s)); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="hint">Seuls les événements « Publié » sont visibles des utilisateurs.</p>
                <?php echo fieldError($errors, 'status'); ?>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?page=events">Annuler</a>
        <button class="btn btn-primary" type="submit"><?php echo $isEdit ? 'Enregistrer les modifications' : 'Créer l\'événement'; ?></button>
    </div>
</form>
