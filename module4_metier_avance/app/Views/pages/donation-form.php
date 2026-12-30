<div class="page-head">
    <div>
        <h1>Enregistrer un don</h1>
        <p>Pour un don de sponsor ou un don reçu hors plateforme. Indiquez un sponsor ou l'e-mail d'un utilisateur.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=donations">Retour à la liste</a>
    </div>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
<?php endif; ?>

<form class="card form form-wide" method="post" action="index.php?page=donations-create" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

    <h2>Donateur</h2>
    <div class="form-row">
        <div class="field<?php echo hasError($errors, 'sponsor_id'); ?>">
            <label for="sponsor_id">Sponsor</label>
            <select id="sponsor_id" name="sponsor_id">
                <option value="">Aucun</option>
                <?php foreach ($sponsors as $sponsor): ?>
                    <option value="<?php echo (int) $sponsor['id']; ?>" <?php echo $form['sponsor_id'] === (string) $sponsor['id'] ? 'selected' : ''; ?>><?php echo e($sponsor['nom']); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo fieldError($errors, 'sponsor_id'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'donor_email'); ?>">
            <label for="donor_email">E-mail d'un utilisateur <span class="optional">(facultatif)</span></label>
            <input id="donor_email" name="donor_email" type="email" maxlength="255" autocomplete="off" value="<?php echo e($form['donor_email']); ?>">
            <?php echo fieldError($errors, 'donor_email'); ?>
        </div>
    </div>

    <div class="form-section">
        <h2>Don</h2>
        <div class="form-row">
            <div class="field<?php echo hasError($errors, 'evenement_id'); ?>">
                <label for="evenement_id">Événement <span class="optional">(vide = soutien général)</span></label>
                <select id="evenement_id" name="evenement_id">
                    <option value="">Soutien général</option>
                    <?php foreach ($events as $ev): ?>
                        <option value="<?php echo (int) $ev['id']; ?>" <?php echo $form['evenement_id'] === (string) $ev['id'] ? 'selected' : ''; ?>><?php echo e($ev['titre'] . ' — ' . formatDate($ev['event_date'])); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php echo fieldError($errors, 'evenement_id'); ?>
            </div>
            <div class="field<?php echo hasError($errors, 'montant'); ?>">
                <label for="montant">Montant (TND)</label>
                <input id="montant" name="montant" type="text" inputmode="decimal" maxlength="10" pattern="[0-9]{1,7}([.,][0-9]{1,2})?" data-error-pattern="Montant invalide (ex. 50 ou 50,5)." value="<?php echo e($form['montant']); ?>" required>
                <?php echo fieldError($errors, 'montant'); ?>
            </div>
        </div>
        <div class="field<?php echo hasError($errors, 'status'); ?>">
            <label for="status">Statut</label>
            <select id="status" name="status" required>
                <?php foreach (\App\Core\FundingValidator::DONATION_STATUSES as $s): ?>
                    <option value="<?php echo e($s); ?>" <?php echo $form['status'] === $s ? 'selected' : ''; ?>><?php echo e(donationStatusLabel($s)); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="hint">Seuls les dons « Confirmé » comptent dans les totaux et les objectifs.</p>
            <?php echo fieldError($errors, 'status'); ?>
        </div>
        <div class="field<?php echo hasError($errors, 'message'); ?>">
            <label for="message">Note <span class="optional">(facultatif)</span></label>
            <textarea id="message" name="message" maxlength="500"><?php echo e($form['message']); ?></textarea>
            <?php echo fieldError($errors, 'message'); ?>
        </div>
    </div>

    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?page=donations">Annuler</a>
        <button class="btn btn-primary" type="submit">Enregistrer le don</button>
    </div>
</form>
