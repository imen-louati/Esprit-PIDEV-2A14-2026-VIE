<div class="page-head no-print">
    <div>
        <h1>Reçu de don</h1>
        <p>Justificatif de votre don à VIE.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=community">Retour</a>
        <button class="btn btn-primary" type="button" data-action="print"><svg class="ic"><use href="#i-doc"/></svg>Imprimer / enregistrer en PDF</button>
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
        <div><dt>Règlement</dt><dd><?php echo $paiement !== null ? 'En ligne (' . e($paiement['provider']) . ') · réf. ' . e($paiement['payment_ref']) : 'Confirmé par l\'équipe VIE'; ?></dd></div>
    </dl>
    <p class="muted receipt-note">Ce document atteste de la réception du don. Il ne constitue pas un reçu fiscal.</p>
</section>
