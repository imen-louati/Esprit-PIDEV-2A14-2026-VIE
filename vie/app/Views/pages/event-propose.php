<div class="page-head">
    <div>
        <h1>Proposer un événement</h1>
        <p>Votre proposition est examinée par l'équipe VIE avant d'être publiée pour tous.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=community">Retour</a>
    </div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<form class="card form form-wide" method="post" action="index.php?page=event-propose" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

    <div class="field<?php echo hasError($errors, 'titre'); ?>">
        <label for="titre">Titre</label>
        <input id="titre" name="titre" type="text" minlength="3" maxlength="150" placeholder="Ex. Marche rose de Tunis" value="<?php echo e($form['titre']); ?>" required>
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
            <label for="event_date">Date et heure souhaitées</label>
            <input id="event_date" name="event_date" type="datetime-local" min="<?php echo e(date('Y-m-d\TH:i')); ?>" data-error-min="La date doit être dans le futur." value="<?php echo e($form['event_date']); ?>" required>
            <?php echo fieldError($errors, 'event_date'); ?>
        </div>
    </div>
    <div class="field<?php echo hasError($errors, 'lieu'); ?>">
        <label for="lieu">Lieu</label>
        <input id="lieu" name="lieu" type="text" minlength="2" maxlength="150" placeholder="Ex. Parc du Belvédère, Tunis ou En ligne" value="<?php echo e($form['lieu']); ?>" required>
        <?php echo fieldError($errors, 'lieu'); ?>
    </div>
    <div class="field<?php echo hasError($errors, 'description'); ?>">
        <label for="description">Description</label>
        <textarea id="description" name="description" minlength="10" maxlength="2000" placeholder="Objectif, public visé, déroulement…" required><?php echo e($form['description']); ?></textarea>
        <?php echo fieldError($errors, 'description'); ?>
    </div>

    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?page=community">Annuler</a>
        <button class="btn btn-primary" type="submit">Envoyer la proposition</button>
    </div>
</form>
