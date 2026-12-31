<div class="banner banner-community">
    <div>
        <h1>Événements et solidarité</h1>
        <p>Participez, proposez un événement ou soutenez les actions de VIE.</p>
        <div class="banner-visits">
            <span>Total collecté</span>
            <strong class="banner-code"><?php echo e(formatMoney($totalCollected)); ?></strong>
        </div>
    </div>
    <div class="banner-cta">
        <a class="btn btn-ghost" href="index.php?page=event-propose"><svg class="ic"><use href="#i-calendar"/></svg>Proposer un événement</a>
        <a class="btn btn-primary" href="index.php?page=donate"><svg class="ic"><use href="#i-gift"/></svg>Faire un don</a>
    </div>
</div>

<div class="grid main-side mt">
    <div class="stack">
        <section class="card">
            <div class="card-head"><div><h2>Événements à venir</h2><p>Publiés par l'équipe VIE</p></div><span class="badge b-pink"><?php echo count($upcoming); ?></span></div>
            <form class="filters filters-2" method="get" action="index.php" role="search">
                <input type="hidden" name="page" value="community">
                <div class="field">
                    <label for="f-q">Recherche</label>
                    <input id="f-q" type="search" name="q" maxlength="100" placeholder="Titre, lieu ou mot-clé" value="<?php echo e($filters['q']); ?>">
                </div>
                <div class="field">
                    <label for="f-type">Type</label>
                    <select id="f-type" name="type">
                        <option value="">Tous</option>
                        <?php foreach (\App\Core\FundingValidator::EVENT_TYPES as $key => $label): ?>
                            <option value="<?php echo e($key); ?>" <?php echo $filters['type'] === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filters-actions">
                    <button class="btn btn-blue" type="submit">Filtrer</button>
                    <a class="btn btn-ghost" href="index.php?page=community">Réinitialiser</a>
                </div>
            </form>
            <?php if ($upcoming === []): ?>
                <div class="empty-inline"><?php echo ($filters['q'] !== '' || $filters['type'] !== '') ? 'Aucun événement ne correspond à votre recherche.' : 'Aucun événement à venir. Vous pouvez en proposer un.'; ?></div>
            <?php else: ?>
                <div class="evt-list">
                    <?php foreach ($upcoming as $ev): ?>
                        <?php require __DIR__ . '/../partials/event-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($past !== []): ?>
            <section class="card">
                <div class="card-head"><h2>Événements récents</h2></div>
                <div class="evt-list">
                    <?php $showDonate = false; foreach ($past as $ev): ?>
                        <?php require __DIR__ . '/../partials/event-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head"><div><h2>Mes inscriptions</h2><p>Événements à venir</p></div><span class="badge b-pink"><?php echo count($myRegistrations); ?></span></div>
            <?php if ($myRegistrations === []): ?>
                <div class="empty-inline">Vous n'êtes inscrit à aucun événement.</div>
            <?php else: ?>
                <div class="mini-list">
                    <?php foreach ($myRegistrations as $reg): ?>
                        <div class="mini">
                            <div class="grow"><strong><a href="index.php?page=event-view&amp;id=<?php echo (int) $reg['id']; ?>"><?php echo e($reg['titre']); ?></a></strong><small><?php echo e(formatDateTime($reg['event_date'])); ?> · <?php echo e($reg['lieu']); ?></small></div>
                            <a class="btn btn-sm btn-soft" href="index.php?page=event-ics&amp;id=<?php echo (int) $reg['id']; ?>">Agenda</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><h2>Mes propositions</h2><a class="link" href="index.php?page=event-propose">Nouvelle</a></div>
            <?php if ($myEvents === []): ?>
                <div class="empty-inline">Vous n'avez proposé aucun événement.</div>
            <?php else: ?>
                <div class="mini-list">
                    <?php foreach ($myEvents as $mine): ?>
                        <div class="mini">
                            <div class="grow"><strong><?php echo e($mine['titre']); ?></strong><small><?php echo e(formatDateTime($mine['event_date'])); ?></small></div>
                            <span class="badge <?php echo e(eventStatusBadge($mine['status'])); ?>"><?php echo e(eventStatusLabel($mine['status'])); ?></span>
                            <?php if ($mine['status'] === 'pending'): ?>
                                <form method="post" action="index.php?page=event-withdraw" data-confirm="Retirer cette proposition ?">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $mine['id']; ?>">
                                    <button class="btn btn-sm btn-danger" type="submit" aria-label="Retirer la proposition"><svg class="ic"><use href="#i-x"/></svg></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><div><h2>Mes dons</h2><p>Confirmés : <?php echo e(formatMoney($myTotal)); ?></p></div><a class="link" href="index.php?page=donate">Donner</a></div>
            <?php if ($myDonations === []): ?>
                <div class="empty-inline">Vous n'avez fait aucun don.</div>
            <?php else: ?>
                <div class="mini-list">
                    <?php foreach ($myDonations as $don): ?>
                        <div class="mini">
                            <div class="grow"><strong><?php echo e(formatMoney($don['montant'])); ?></strong><small><?php echo e($don['event_titre'] !== null ? $don['event_titre'] : 'Soutien général'); ?> · <?php echo e(formatDate($don['created_at'])); ?></small></div>
                            <span class="badge <?php echo e(donationStatusBadge($don['status'])); ?>"><?php echo e(donationStatusLabel($don['status'])); ?></span>
                            <?php if ($don['status'] === 'pending' && $onlineEnabled): ?>
                                <a class="btn btn-sm btn-primary" href="index.php?page=donate-checkout&amp;id=<?php echo (int) $don['id']; ?>">Payer</a>
                            <?php elseif ($don['status'] === 'confirmed'): ?>
                                <a class="btn btn-sm btn-soft" href="index.php?page=donation-receipt&amp;id=<?php echo (int) $don['id']; ?>">Reçu</a>
                                <a class="btn btn-sm btn-ghost" href="index.php?page=donation-receipt-pdf&amp;id=<?php echo (int) $don['id']; ?>" title="Télécharger le reçu PDF">PDF</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><h2>Nos partenaires</h2></div>
            <?php if ($sponsors === []): ?>
                <div class="empty-inline">Aucun sponsor pour le moment.</div>
            <?php else: ?>
                <div class="mini-list">
                    <?php foreach ($sponsors as $sp): ?>
                        <div class="mini">
                            <span class="avatar av-violet"><?php echo e(initials($sp['nom'])); ?></span>
                            <div class="grow">
                                <strong><?php echo e($sp['nom']); ?></strong>
                                <?php if ($sp['description'] !== null): ?><small><?php echo e(mb_strimwidth($sp['description'], 0, 70, '…')); ?></small><?php endif; ?>
                            </div>
                            <?php if ($sp['website'] !== null): ?><a class="link" href="<?php echo e($sp['website']); ?>" target="_blank" rel="noopener noreferrer">Site</a><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
