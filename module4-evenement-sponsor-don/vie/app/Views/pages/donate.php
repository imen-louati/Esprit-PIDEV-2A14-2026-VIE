<div class="page-head">
    <div>
        <h1>Faire un don</h1>
        <p>Soutenez un événement ou les actions générales de VIE.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=community">Retour</a>
    </div>
</div>

<?php if ($onlineEnabled): ?>
    <div class="notice notice-readonly">
        <div class="notice-icon"><svg class="ic"><use href="#i-shield"/></svg></div>
        <div>
            <strong>Paiement sécurisé par la passerelle</strong>
            <span>Vos données bancaires sont saisies sur la page de la passerelle de paiement, jamais sur VIE. Vous pouvez aussi choisir de payer plus tard.</span>
        </div>
    </div>
<?php else: ?>
    <div class="notice notice-readonly">
        <div class="notice-icon"><svg class="ic"><use href="#i-shield"/></svg></div>
        <div>
            <strong>Aucun paiement n'est demandé ici</strong>
            <span>Votre don est enregistré comme intention. L'équipe VIE vous contacte pour le règlement, puis le confirme dans votre espace.</span>
        </div>
    </div>
<?php endif; ?>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error mt" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<form class="card form form-wide mt" method="post" action="index.php?page=donate" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

    <div class="field<?php echo hasError($errors, 'evenement_id'); ?>">
        <label for="evenement_id">Je soutiens</label>
        <select id="evenement_id" name="evenement_id">
            <option value="">Les actions générales de VIE</option>
            <?php foreach ($events as $ev): ?>
                <option value="<?php echo (int) $ev['id']; ?>" <?php echo $form['evenement_id'] === (string) $ev['id'] ? 'selected' : ''; ?>><?php echo e($ev['titre'] . ' — ' . formatDate($ev['event_date'])); ?></option>
            <?php endforeach; ?>
        </select>
        <?php echo fieldError($errors, 'evenement_id'); ?>
    </div>
    <div class="field<?php echo hasError($errors, 'montant'); ?>">
        <label for="montant">Montant (TND)</label>
        <input id="montant" name="montant" type="text" inputmode="decimal" maxlength="10" pattern="[0-9]{1,7}([.,][0-9]{1,2})?" data-error-pattern="Montant invalide (ex. 50 ou 50,5)." placeholder="Ex. 50" value="<?php echo e($form['montant']); ?>" required>
        <p class="hint">Minimum 1 TND.</p>
        <?php echo fieldError($errors, 'montant'); ?>
    </div>
    <div class="field<?php echo hasError($errors, 'message'); ?>">
        <label for="message">Message <span class="optional">(facultatif)</span></label>
        <textarea id="message" name="message" maxlength="500"><?php echo e($form['message']); ?></textarea>
        <?php echo fieldError($errors, 'message'); ?>
    </div>

    <?php if ($onlineEnabled): ?>
        <div class="field">
            <label>Mode de règlement</label>
            <div class="radio-stack">
                <label class="check-row"><input type="radio" name="mode" value="online" <?php echo $form['mode'] === 'online' ? 'checked' : ''; ?>><span>Payer maintenant en ligne <small class="muted">(carte bancaire, e-DINAR, wallet)</small></span></label>
                <label class="check-row"><input type="radio" name="mode" value="later" <?php echo $form['mode'] === 'later' ? 'checked' : ''; ?>><span>Payer plus tard <small class="muted">(l'équipe VIE me contacte)</small></span></label>
            </div>
        </div>
    <?php endif; ?>

    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?page=community">Annuler</a>
        <button class="btn btn-primary" type="submit"><svg class="ic"><use href="#i-gift"/></svg><?php echo $onlineEnabled ? 'Continuer' : 'Enregistrer mon don'; ?></button>
    </div>
</form>
