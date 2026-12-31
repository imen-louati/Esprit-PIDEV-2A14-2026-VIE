<div class="page-head">
    <div>
        <h1>Paiement sécurisé</h1>
        <p>Page de paiement de démonstration (passerelle simulée, sans compte ni argent réel).</p>
    </div>
</div>

<div class="alert alert-warning" role="alert"><span>Mode démo : aucune donnée bancaire n'est envoyée ni enregistrée. Choisissez simplement le résultat à tester.</span></div>

<section class="card form-wide">
    <div class="card-head"><h2>Don à VIE</h2><span class="badge b-amber">En attente</span></div>
    <div class="stat-big"><?php echo e(formatMoney($paiement['amount_millimes'] / 1000)); ?></div>
    <p class="muted">Commande <?php echo e($paiement['order_id']); ?></p>

    <form method="post" action="index.php?page=payment-simulate" class="form" style="margin-top:18px" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="ref" value="<?php echo e($ref); ?>">

        <h2>Moyen de paiement</h2>
        <div class="field">
            <label for="sim-method">Moyen</label>
            <select id="sim-method" disabled>
                <option>Carte bancaire</option>
                <option>e-DINAR</option>
                <option>Wallet</option>
            </select>
        </div>
        <div class="form-row">
            <div class="field">
                <label for="sim-card">Numéro de carte (démo)</label>
                <input id="sim-card" type="text" value="4242 4242 4242 4242" disabled>
            </div>
            <div class="field">
                <label for="sim-exp">Expiration / CVC (démo)</label>
                <input id="sim-exp" type="text" value="12/30 · 123" disabled>
            </div>
        </div>

        <h2>Résultat à simuler</h2>
        <div class="field">
            <label><input type="radio" name="outcome" value="success" checked> Paiement accepté</label>
            <label><input type="radio" name="outcome" value="fail"> Paiement refusé (carte refusée)</label>
        </div>

        <div class="form-actions">
            <button class="btn btn-ghost" type="submit" name="outcome" value="cancel">Annuler</button>
            <button class="btn btn-primary" type="submit"><svg class="ic"><use href="#i-lock"/></svg>Payer <?php echo e(formatMoney($paiement['amount_millimes'] / 1000)); ?></button>
        </div>
    </form>
</section>
