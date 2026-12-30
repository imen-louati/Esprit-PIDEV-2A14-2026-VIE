<div class="page-head">
    <div>
        <h1>Finaliser mon don</h1>
        <p>Vérifiez le récapitulatif puis passez au paiement sécurisé.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=community">Payer plus tard</a>
    </div>
</div>

<?php if ($provider === 'simulation'): ?>
    <div class="alert alert-warning" role="alert"><span>Mode démo : vous allez passer par une page de paiement simulée, sans compte ni argent réel.</span></div>
<?php endif; ?>

<section class="card form-wide">
    <div class="card-head"><h2>Récapitulatif</h2><span class="badge b-amber">En attente de paiement</span></div>
    <dl class="kv kv-wide">
        <div><dt>Montant</dt><dd><strong class="stat-big"><?php echo e(formatMoney($don['montant'])); ?></strong></dd></div>
        <div><dt>Destination</dt><dd><?php echo e($don['event_titre'] !== null ? $don['event_titre'] : 'Actions générales de VIE'); ?></dd></div>
        <div><dt>Message</dt><dd><?php echo e($don['message'] !== null && $don['message'] !== '' ? $don['message'] : '—'); ?></dd></div>
        <div><dt>Moyens acceptés</dt><dd><?php echo $provider === 'stripe' ? 'Carte bancaire (Stripe)' : ($provider === 'konnect' ? 'Carte bancaire, e-DINAR, wallet Konnect' : 'Simulation'); ?></dd></div>
    </dl>
    <p class="muted" style="margin-top:16px">Vous serez redirigé vers la page de paiement de la passerelle. Vos données bancaires ne transitent jamais par VIE.</p>
    <div class="form-actions">
        <a class="btn btn-primary" href="index.php?page=donate-pay&amp;id=<?php echo (int) $don['id']; ?>&amp;t=<?php echo e($payToken); ?>"><svg class="ic"><use href="#i-lock"/></svg>Payer <?php echo e(formatMoney($don['montant'])); ?></a>
    </div>
</section>
