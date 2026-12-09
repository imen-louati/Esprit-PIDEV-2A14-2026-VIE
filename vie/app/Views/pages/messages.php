<?php
$pusherOn = !empty($pusherCfg['enabled']) && is_file(__DIR__ . '/../../../assets/js/pusher.min.js');
$uid = $user->getId();
$role = $user->getRole();
?>
<div class="page-head">
    <div>
        <h1>Messagerie</h1>
        <p>
            <?php if ($role === 'medecin'): ?>Échangez avec vos patients et, avec l'accord du patient, avec leurs proches.
            <?php elseif ($role === 'patient'): ?>Échangez avec les médecins qui vous suivent.
            <?php else: ?>Échangez avec le médecin du patient que vous accompagnez.<?php endif; ?>
        </p>
    </div>
</div>

<?php if ($gate !== null): ?>
    <section class="empty-state card">
        <div class="empty-icon"><svg class="ic"><use href="#i-lock"/></svg></div>
        <h1>Messagerie indisponible</h1>
        <p><?php echo e($gate); ?></p>
    </section>
<?php else: ?>
<div class="chat-layout">
    <aside class="card chat-side">
        <div class="card-head"><h2>Conversations</h2><span class="badge b-blue"><?php echo count($conversations); ?></span></div>

        <?php if ($conversations === []): ?>
            <div class="empty-inline">Aucune conversation pour le moment.</div>
        <?php else: ?>
            <ul class="conv-list">
                <?php foreach ($conversations as $c): ?>
                    <?php $isActive = $active !== null && (int) $active['id'] === (int) $c['id']; ?>
                    <li>
                        <a class="conv-item<?php echo $isActive ? ' is-active' : ''; ?>" href="index.php?page=messages&amp;c=<?php echo (int) $c['id']; ?>">
                            <span class="avatar <?php echo $role === 'medecin' ? ($c['kind'] === 'proche' ? 'av-blue' : 'av-pink') : 'av-violet'; ?>"><?php echo e(initials($c['title'])); ?></span>
                            <span class="conv-text">
                                <strong><?php echo e($c['title']); ?></strong>
                                <small><?php echo e($c['locked'] ? 'Accès suspendu' : ($c['last_body'] !== null ? mb_strimwidth($c['last_body'], 0, 40, '…') : $c['subtitle'])); ?></small>
                            </span>
                            <?php if ((int) $c['unread'] > 0): ?><b class="conv-unread"><?php echo (int) $c['unread']; ?></b><?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form class="chat-new" method="post" action="index.php?page=messages-start">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <div class="field">
                <label for="target_id">Nouvelle conversation</label>
                <?php if ($targets === []): ?>
                    <p class="hint">
                        <?php if ($role === 'medecin'): ?>Aucun patient disponible : confirmez d'abord un rendez-vous. Pour écrire à un proche, le patient doit activer « Messagerie » dans ses autorisations.
                        <?php else: ?>Aucun médecin disponible : un rendez-vous confirmé avec un médecin est nécessaire.<?php endif; ?>
                    </p>
                <?php else: ?>
                    <select id="target_id" name="target_id" required>
                        <option value="">Choisir un destinataire</option>
                        <?php foreach ($targets as $t): ?>
                            <option value="<?php echo (int) $t['id']; ?>"><?php echo e($t['label'] . ' — ' . $t['sub']); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <?php if ($targets !== []): ?><button class="btn btn-sm btn-blue" type="submit">Ouvrir la conversation</button><?php endif; ?>
        </form>
    </aside>

    <section class="card chat-main">
        <?php if ($active === null): ?>
            <div class="empty-inline chat-placeholder">Sélectionnez une conversation ou démarrez-en une nouvelle.</div>
        <?php else: ?>
            <div class="chat-head">
                <span class="avatar <?php echo $role === 'medecin' ? ($active['kind'] === 'proche' ? 'av-blue' : 'av-pink') : 'av-violet'; ?>"><?php echo e(initials($active['title'])); ?></span>
                <div class="chat-head-text"><strong><?php echo e($active['title']); ?></strong><small><?php echo e($active['subtitle']); ?></small></div>
                <span id="chat-status" class="chat-status">Actualisation automatique</span>
            </div>

            <div id="chat" class="chat"
                 data-conversation="<?php echo (int) $active['id']; ?>"
                 data-me="<?php echo (int) $uid; ?>"
                 data-me-name="<?php echo e($user->getFullName()); ?>"
                 data-csrf="<?php echo e($csrfToken); ?>"
                 data-can-send="<?php echo $access['send'] ? '1' : '0'; ?>"
                 data-last-id="<?php echo (int) $lastId; ?>"
                 <?php if ($pusherOn): ?>data-pusher-key="<?php echo e($pusherCfg['key']); ?>" data-pusher-cluster="<?php echo e($pusherCfg['cluster']); ?>"<?php endif; ?>>

                <div id="chat-messages" class="chat-messages" aria-live="polite">
                    <?php foreach ($messages as $m): ?>
                        <div class="msg<?php echo $m['mine'] ? ' mine' : ''; ?>" data-id="<?php echo (int) $m['id']; ?>" data-mine="<?php echo $m['mine'] ? '1' : '0'; ?>"<?php echo ($m['mine'] && $m['read']) ? ' data-read="1"' : ''; ?>>
                            <p class="msg-body"><?php echo e($m['body']); ?></p>
                            <span class="msg-meta"><?php echo e($m['time']); ?><?php echo ($m['mine'] && $m['read']) ? ' · Lu' : ''; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p id="chat-typing" class="chat-typing" hidden></p>
                <p id="chat-error" class="chat-error" role="alert" hidden></p>

                <?php if ($access['send']): ?>
                    <form id="chat-form" class="chat-form" method="post" action="index.php?page=messages-send">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="conversation_id" value="<?php echo (int) $active['id']; ?>">
                        <textarea name="body" rows="2" maxlength="2000" placeholder="Écrivez votre message… (Entrée pour envoyer, Maj+Entrée pour un retour à la ligne)" required></textarea>
                        <button class="btn btn-primary" type="submit">Envoyer</button>
                    </form>
                <?php else: ?>
                    <div id="chat-readonly" class="notice notice-readonly">
                        <div class="notice-icon"><svg class="ic"><use href="#i-lock"/></svg></div>
                        <div><strong>Lecture seule</strong><span><?php echo e($access['reason']); ?></span></div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php endif; ?>
