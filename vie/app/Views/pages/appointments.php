<?php
$role = $user->getRole();
$errors = $errors ?? [];
$action = function (int $id, string $do, string $label, string $class, string $confirm = '') use ($csrfToken): string {
    return '<form method="post" action="index.php?page=appointments-status"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
        . '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="do" value="' . e($do) . '">'
        . '<button class="btn btn-sm ' . e($class) . '" type="submit">' . e($label) . '</button></form>';
};
?>
<div class="page-head">
    <div>
        <h1>Rendez-vous</h1>
        <p>
            <?php if ($role === 'patient'): ?>Demandez une consultation et suivez vos rendez-vous.
            <?php elseif ($role === 'medecin'): ?>Confirmez, refusez ou clôturez les consultations de vos patients.
            <?php else: ?>Rendez-vous du patient que vous accompagnez.<?php endif; ?>
        </p>
    </div>
</div>

<?php if (!empty($google)): ?>
    <section class="card google-card">
        <div class="card-head">
            <div>
                <h2>Google Agenda</h2>
                <p>Vos rendez-vous confirmés sont ajoutés à votre agenda avec un titre générique : aucun motif ni nom n'est envoyé à Google.</p>
            </div>
            <?php if ($google['enabled'] && $google['connected']): ?>
                <span class="badge b-green">Connecté</span>
            <?php elseif ($google['enabled']): ?>
                <span class="badge b-gray">Non connecté</span>
            <?php endif; ?>
        </div>
        <?php if (!$google['enabled']): ?>
            <div class="empty-inline">La synchronisation Google Agenda n'est pas configurée sur ce serveur. Vous pouvez quand même ajouter un rendez-vous confirmé à votre agenda avec le fichier .ics.</div>
        <?php elseif (!$google['connected']): ?>
            <div class="google-actions">
                <a class="btn btn-primary" href="index.php?page=google-connect">Connecter Google Agenda</a>
                <span class="hint">Si vous étiez connecté, la connexion a peut-être expiré : reconnectez-vous.</span>
            </div>
        <?php else: ?>
            <div class="google-actions">
                <form method="post" action="index.php?page=google-resync">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <button class="btn btn-blue" type="submit">Resynchroniser</button>
                </form>
                <form method="post" action="index.php?page=google-disconnect" data-confirm="Déconnecter Google Agenda ? Les événements déjà créés resteront dans votre agenda.">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <button class="btn btn-ghost" type="submit">Déconnecter</button>
                </form>
                <span class="hint">Connecté depuis le <?php echo e(formatDate($google['since'])); ?></span>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($role === 'proche' && $state !== 'ok'): ?>
    <section class="empty-state card">
        <div class="empty-icon"><svg class="ic"><use href="#i-lock"/></svg></div>
        <?php if ($state === 'none'): ?>
            <h1>Aucun patient lié</h1><p>Votre compte n'est lié à aucun patient.</p>
        <?php elseif ($state === 'revoked'): ?>
            <h1>Accès révoqué</h1><p>Le patient a révoqué votre accès. Demandez-lui de le rétablir.</p>
        <?php elseif ($state === 'expired'): ?>
            <h1>Accès expiré</h1><p>Votre accès a expiré. Demandez au patient de le prolonger.</p>
        <?php else: ?>
            <h1>Non partagé</h1><p>Le patient ne partage pas ses rendez-vous avec vous.</p>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php if ($role === 'proche'): ?>
        <div class="notice notice-readonly">
            <div class="notice-icon"><svg class="ic"><use href="#i-lock"/></svg></div>
            <div><strong>Rendez-vous de <?php echo e($patient->getFullName()); ?></strong><span>Lecture seule. Seuls les rendez-vous confirmés sont visibles.</span></div>
            <span class="badge b-violet">Lecture seule</span>
        </div>
    <?php endif; ?>

    <div class="grid <?php echo $role === 'patient' ? 'main-side' : ''; ?>">
        <div class="stack">
            <?php foreach ([['Rendez-vous à venir', $upcoming, 'Aucun rendez-vous à venir.'], ['Historique', $history, 'Aucun rendez-vous passé.']] as [$heading, $list, $emptyText]): ?>
                <section class="card">
                    <div class="card-head"><h2><?php echo e($heading); ?></h2><span class="badge b-blue"><?php echo count($list); ?></span></div>
                    <?php if ($list === []): ?>
                        <div class="empty-inline"><?php echo e($emptyText); ?></div>
                    <?php else: ?>
                        <div class="access-list">
                            <?php foreach ($list as $a): ?>
                                <?php
                                $who = $role === 'medecin' ? $a['p_first'] . ' ' . $a['p_last'] : 'Dr ' . $a['d_first'] . ' ' . $a['d_last'];
                                $sub = formatDate($a['starts_at'], true) . ' · ' . modeLabel($a['mode']) . ($role !== 'medecin' ? ' · ' . $a['d_speciality'] : '');
                                ?>
                                <article class="access-item">
                                    <div class="mini">
                                        <span class="avatar <?php echo $role === 'medecin' ? 'av-pink' : 'av-violet'; ?>"><?php echo e(initials($who)); ?></span>
                                        <div class="grow"><strong><?php echo e($who); ?></strong><small><?php echo e($sub); ?></small></div>
                                        <span class="badge <?php echo e(appointmentStatusBadge($a['status'])); ?>"><?php echo e(appointmentStatusLabel($a['status'])); ?></span>
                                    </div>
                                    <?php if ($role !== 'proche'): ?>
                                        <p class="muted">Motif : <?php echo e($a['reason']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($role !== 'proche' && $a['status'] === 'confirmed'): ?>
                                        <div class="appt-extras">
                                            <?php if (!empty($a['meeting_url']) && strpos($a['meeting_url'], 'https://meet.jit.si/') === 0): ?>
                                                <a class="btn btn-sm btn-blue" href="<?php echo e($a['meeting_url']); ?>" target="_blank" rel="noopener noreferrer"><svg class="ic"><use href="#i-video"/></svg>Rejoindre la visio</a>
                                            <?php endif; ?>
                                            <a class="btn btn-sm btn-ghost" href="index.php?page=appointments-ics&amp;id=<?php echo (int) $a['id']; ?>"><svg class="ic"><use href="#i-calendar"/></svg>Ajouter à mon agenda (.ics)</a>
                                            <?php if (!empty($google) && $google['connected']): ?>
                                                <?php if ($a['sync_status'] === 'synced'): ?>
                                                    <span class="badge b-green">Dans Google Agenda</span>
                                                <?php elseif ($a['sync_status'] === 'error'): ?>
                                                    <span class="badge b-red" title="<?php echo e((string) $a['last_error']); ?>">Erreur de synchronisation</span>
                                                <?php else: ?>
                                                    <span class="badge b-amber">À synchroniser</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="row-actions">
                                        <?php if ($role === 'patient' && in_array($a['status'], ['pending', 'confirmed'], true)): ?>
                                            <?php echo $action((int) $a['id'], 'cancel', 'Annuler', 'btn-danger', 'Annuler ce rendez-vous ?'); ?>
                                        <?php elseif ($role === 'medecin'): ?>
                                            <?php if ($a['status'] === 'pending'): ?>
                                                <?php echo $action((int) $a['id'], 'confirm', 'Confirmer', 'btn-ok'); ?>
                                                <?php echo $action((int) $a['id'], 'decline', 'Refuser', 'btn-danger', 'Refuser cette demande ?'); ?>
                                            <?php elseif ($a['status'] === 'confirmed'): ?>
                                                <?php if ($a['starts_at'] <= $now): ?>
                                                    <?php echo $action((int) $a['id'], 'done', 'Marquer terminé', 'btn-blue'); ?>
                                                <?php endif; ?>
                                                <?php echo $action((int) $a['id'], 'cancel', 'Annuler', 'btn-danger', 'Annuler ce rendez-vous ?'); ?>
                                            <?php endif; ?>
                                            <?php if (in_array($a['status'], ['confirmed', 'done'], true)): ?>
                                                <a class="btn btn-sm btn-soft" href="index.php?page=diagnostics-create&amp;patient_id=<?php echo (int) $a['patient_id']; ?>">Diagnostic</a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>

        <?php if ($role === 'patient'): ?>
            <div class="stack">
                <section class="card">
                    <div class="card-head"><h2>Demander un rendez-vous</h2></div>
                    <?php if (isset($errors['_form'])): ?>
                        <div class="alert alert-error" role="alert"><?php echo e($errors['_form']); ?></div>
                    <?php endif; ?>
                    <?php if ($doctors === []): ?>
                        <div class="empty-inline">Aucun médecin n'est disponible pour le moment.</div>
                    <?php else: ?>
                        <form class="form" method="post" action="index.php?page=appointments-create" data-validate novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <div class="field<?php echo hasError($errors, 'doctor_id'); ?>">
                                <label for="doctor_id">Médecin</label>
                                <select id="doctor_id" name="doctor_id" required>
                                    <option value="">Choisir</option>
                                    <?php foreach ($doctors as $d): ?>
                                        <option value="<?php echo (int) $d['id']; ?>" <?php echo (string) $old['doctor_id'] === (string) $d['id'] ? 'selected' : ''; ?>>
                                            Dr <?php echo e($d['first_name'] . ' ' . $d['last_name']); ?> — <?php echo e($d['speciality'] . ' (' . $d['city'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php echo fieldError($errors, 'doctor_id'); ?>
                            </div>
                            <div class="field<?php echo hasError($errors, 'starts_at'); ?>">
                                <label for="starts_at">Date et heure</label>
                                <input id="starts_at" name="starts_at" type="datetime-local" min="<?php echo e(date('Y-m-d\TH:i')); ?>" value="<?php echo e($old['starts_at']); ?>" required>
                                <?php echo fieldError($errors, 'starts_at'); ?>
                                <p class="hint">Consultations de 30 minutes, entre 8 h et 18 h.</p>
                            </div>
                            <div class="field<?php echo hasError($errors, 'mode'); ?>">
                                <label for="mode">Type de consultation</label>
                                <select id="mode" name="mode" required>
                                    <option value="presentiel" <?php echo $old['mode'] === 'presentiel' ? 'selected' : ''; ?>>En cabinet</option>
                                    <option value="teleconsultation" <?php echo $old['mode'] === 'teleconsultation' ? 'selected' : ''; ?>>Téléconsultation</option>
                                </select>
                                <?php echo fieldError($errors, 'mode'); ?>
                            </div>
                            <div class="field<?php echo hasError($errors, 'reason'); ?>">
                                <label for="reason">Motif</label>
                                <input id="reason" name="reason" type="text" minlength="5" maxlength="255" placeholder="Ex. contrôle après traitement" value="<?php echo e($old['reason']); ?>" required>
                                <?php echo fieldError($errors, 'reason'); ?>
                            </div>
                            <button class="btn btn-primary" type="submit">Envoyer la demande</button>
                        </form>
                    <?php endif; ?>
                </section>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
