<?php
$chatRole = (string) ($role ?? '');
$chatUserId = $user !== null ? (int) $user->getId() : 0;
?>
<div id="vie-chatbot" class="vcb" data-csrf="<?php echo e($csrfToken); ?>" data-role="<?php echo e($chatRole); ?>" data-user="<?php echo $chatUserId; ?>">
    <button class="vcb-fab" type="button" aria-expanded="false" aria-controls="vcb-panel" aria-label="Ouvrir l'assistant VIE">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 11h.01M12 11h.01M15.5 11h.01" stroke-width="2.6"/></svg>
    </button>
    <section id="vcb-panel" class="vcb-panel" role="dialog" aria-label="Assistant VIE" hidden>
        <header class="vcb-head">
            <div class="vcb-title"><strong>Assistant VIE</strong><small>Français · العربية · English</small></div>
            <button class="vcb-icon" type="button" data-vcb="reset" title="Nouvelle conversation" aria-label="Nouvelle conversation">↺</button>
            <button class="vcb-icon" type="button" data-vcb="close" title="Fermer" aria-label="Fermer">×</button>
        </header>
        <div class="vcb-messages" role="log" aria-live="polite"></div>
        <div class="vcb-chips"></div>
        <form class="vcb-form" autocomplete="off">
            <textarea rows="1" maxlength="800" dir="auto" placeholder="Posez votre question…" aria-label="Votre message"></textarea>
            <button type="submit" class="vcb-send" aria-label="Envoyer">➤</button>
        </form>
        <p class="vcb-note">Informations générales : ne remplace pas votre médecin. Urgence : <strong>190</strong>. Ne partagez ni nom complet, ni téléphone, ni numéro d'identité.</p>
    </section>
</div>
<script src="assets/js/chatbot.js"></script>
