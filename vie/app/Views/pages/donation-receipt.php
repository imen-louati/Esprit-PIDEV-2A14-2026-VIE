<?php if (!empty($justPaid)): ?>
    <div class="alert alert-success no-print" role="status"><span>Paiement confirmé, merci pour votre générosité ! Téléchargez votre reçu officiel au format PDF ci-dessous.</span></div>
<?php endif; ?>
<div class="page-head no-print">
    <div>
        <h1>Reçu de don</h1>
        <p>Justificatif de votre don à VIE.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=community">Retour</a>
        <a class="btn btn-primary" href="index.php?page=donation-receipt-pdf&amp;id=<?php echo (int) $don['id']; ?>"><svg class="ic"><use href="#i-doc"/></svg>Télécharger le reçu (PDF)</a>
        <button class="btn btn-ghost" type="button" data-action="print">Imprimer</button>
    </div>
</div>

<section class="card receipt form-wide">
    <div class="receipt-head">
        <img src="assets/img/logo-vie.png" alt="VIE" width="64">
        <div>
            <h2>Reçu de don n° <?php echo e($receiptNumber); ?></h2>
            <p class="muted">Émis le <?php echo e(formatDate($don['confirmed_at'] !== null ? $don['confirmed_at'] : $don['created_at'])); ?></p>
        </div>
    </div>
    <dl class="kv kv-wide">
        <div><dt>Donateur</dt><dd><?php echo e($user->getFullName()); ?></dd></div>
        <div><dt>E-mail</dt><dd><?php echo e($user->getEmail()); ?></dd></div>
        <div><dt>Montant</dt><dd><strong><?php echo e(formatMoney($don['montant'])); ?></strong></dd></div>
        <div><dt>Destination</dt><dd><?php echo e($don['event_titre'] !== null ? $don['event_titre'] : 'Actions générales de VIE'); ?></dd></div>
        <div><dt>Code d'authenticité</dt><dd><?php echo e(donationReceiptCode($don)); ?></dd></div>
        <div><dt>Règlement</dt><dd><?php echo $paiement !== null ? 'En ligne (' . e($paiement['provider']) . ') · réf. ' . e($paiement['payment_ref']) : 'Confirmé par l\'équipe VIE'; ?></dd></div>
    </dl>
    <p class="muted receipt-note">Ce document atteste de la réception du don. Il ne constitue pas un reçu fiscal.</p>
</section>
