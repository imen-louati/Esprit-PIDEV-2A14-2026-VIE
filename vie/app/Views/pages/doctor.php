<?php
$fullName = $user->getFullName();
?>
<div class="banner">
    <div>
        <h1>Bonjour, <?php echo e($fullName); ?></h1>
        <p><?php echo e($user->getSpeciality()); ?> · <?php echo e($user->getCity()); ?></p>
        <div class="banner-visits">
            <span>Rendez-vous aujourd'hui :</span>
            <strong><?php echo count($todayList); ?></strong>
        </div>
    </div>
    <div class="banner-stats">
        <div><small>À confirmer</small><b><?php echo (int) $pendingCount; ?></b></div>
        <div><small>Patients actifs</small><b><?php echo (int) $stats['patients']; ?></b></div>
        <div><small>Nouveaux (7 j)</small><b><?php echo (int) $stats['newPatients']; ?></b></div>
        <div><small>Médecins</small><b><?php echo (int) $stats['doctors']; ?></b></div>
    </div>
</div>

<div class="grid main-side mt">
    <div class="stack">
        <section class="card">
            <div class="card-head">
                <div><h2>Patients du jour</h2><p><?php echo e(formatDate(date('Y-m-d'))); ?></p></div>
                <a class="link" href="index.php?page=appointments">Tous les rendez-vous</a>
            </div>
            <?php if ($todayList === []): ?>
                <div class="empty-inline">Aucun rendez-vous aujourd'hui.</div>
            <?php else: ?>
                <?php foreach ($todayList as $a): ?>
                    <?php $n = $a['first_name'] . ' ' . $a['last_name']; ?>
                    <div class="patient-row">
                        <span class="time"><?php echo e(substr($a['starts_at'], 11, 5)); ?></span>
                        <div class="person"><span class="avatar av-pink"><?php echo e(initials($n)); ?></span><div><strong><?php echo e($n); ?></strong><small><?php echo e(modeLabel($a['mode'])); ?></small></div></div>
                        <span class="badge <?php echo e(appointmentStatusBadge($a['status'])); ?>"><?php echo e(appointmentStatusLabel($a['status'])); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head">
                <div><h2>Mon profil professionnel</h2><p>Informations vérifiées par l'administration</p></div>
                <a class="link" href="index.php?page=profile">Modifier</a>
            </div>
            <dl class="kv kv-wide">
                <div><dt>Nom</dt><dd><?php echo e($fullName); ?></dd></div>
                <div><dt>Spécialité</dt><dd><?php echo e($user->getSpeciality()); ?></dd></div>
                <div><dt>N° de licence</dt><dd><?php echo e($user->getLicenseNumber()); ?></dd></div>
                <div><dt>Ville</dt><dd><?php echo e($user->getCity()); ?></dd></div>
                <div><dt>E-mail</dt><dd><?php echo e($user->getEmail()); ?></dd></div>
                <div><dt>Téléphone</dt><dd><?php echo e($user->getPhone() !== '' ? $user->getPhone() : '—'); ?></dd></div>
            </dl>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="calendar-head">
                <h3><?php echo e($calendar['label']); ?></h3>
            </div>
            <div class="calendar" role="grid" aria-label="Calendrier du mois">
                <?php foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $dow): ?>
                    <span class="dow"><?php echo e($dow); ?></span>
                <?php endforeach; ?>
                <?php foreach ($calendar['cells'] as $cell): ?>
                    <span class="<?php echo e($cell['class']); ?>"><?php echo (int) $cell['day']; ?></span>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Prochains rendez-vous</h2></div>
            <?php if ($nextList === []): ?>
                <div class="empty-inline">Aucun rendez-vous planifié.</div>
            <?php else: ?>
                <div class="mini-list">
                    <?php foreach ($nextList as $a): ?>
                        <?php $n = $a['first_name'] . ' ' . $a['last_name']; ?>
                        <div class="mini">
                            <span class="avatar av-pink"><?php echo e(initials($n)); ?></span>
                            <div class="grow"><strong><?php echo e($n); ?></strong><small><?php echo e(formatDate($a['starts_at'], true)); ?></small></div>
                            <span class="badge <?php echo e(appointmentStatusBadge($a['status'])); ?>"><?php echo e(appointmentStatusLabel($a['status'])); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../partials/funding-widget.php'; ?>
