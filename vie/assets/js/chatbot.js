(function () {
    var root = document.getElementById('vie-chatbot');
    if (!root) { return; }

    var csrf = root.getAttribute('data-csrf');
    var role = root.getAttribute('data-role');
    var uid = root.getAttribute('data-user');
    var fab = root.querySelector('.vcb-fab');
    var panel = root.querySelector('.vcb-panel');
    var list = root.querySelector('.vcb-messages');
    var chips = root.querySelector('.vcb-chips');
    var form = root.querySelector('.vcb-form');
    var input = form.querySelector('textarea');
    var sendBtn = form.querySelector('.vcb-send');
    var KEY = 'vie_chat_v1_' + uid;
    var busy = false;
    var transcript = [];

    var GREETING = {
        patient: "Bonjour, je suis l'assistant VIE. Je peux répondre à vos questions sur les traitements, les effets secondaires, le bien-être et l'utilisation de la plateforme. En quoi puis-je vous aider ?",
        proche: "Bonjour, je suis l'assistant VIE. Je peux vous aider à accompagner votre proche, à prendre soin de vous et à utiliser la plateforme. Que souhaitez-vous savoir ?",
        medecin: "Bonjour docteur, je suis l'assistant VIE. Je peux vous aider à utiliser la plateforme et à reformuler des informations pour vos patients. Que puis-je faire pour vous ?"
    };
    var CHIPS = {
        patient: ['Comment gérer la fatigue ?', 'Que faire en cas de nausées ?', 'Comment partager mon suivi avec un proche ?', 'Où télécharger mon reçu de don ?'],
        proche: ['Comment aider mon proche malade ?', 'Prendre soin de moi en tant qu\'aidant', 'Que peut voir un proche sur VIE ?'],
        medecin: ['Comment valider un rendez-vous ?', 'Bonnes pratiques pour annoncer un diagnostic', 'Quelles sont les limites de l\'assistant ?']
    };

    function esc(s) {
        return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function inline(s) {
        return esc(s).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/(^|[\s(])_([^_\n]+)_(?=[\s).,;:!?]|$)/g, '$1<em>$2</em>');
    }
    // Mini-Markdown sûr (le texte est échappé avant toute mise en forme).
    function format(text) {
        var html = '', listType = null;
        function close() { if (listType) { html += '</' + listType + '>'; listType = null; } }
        text.split(/\r?\n/).forEach(function (line) {
            var ul = line.match(/^\s*[-*•]\s+(.*)/), ol = line.match(/^\s*\d+[.)]\s+(.*)/);
            if (ul || ol) {
                var t = ul ? 'ul' : 'ol';
                if (listType !== t) { close(); html += '<' + t + '>'; listType = t; }
                html += '<li>' + inline((ul || ol)[1]) + '</li>';
            } else if (/^\s*---+\s*$/.test(line)) {
                close(); html += '<hr>';
            } else if (line.trim() === '') {
                close();
            } else {
                close(); html += '<p>' + inline(line) + '</p>';
            }
        });
        close();
        return html;
    }

    function save() {
        try { sessionStorage.setItem(KEY, JSON.stringify(transcript.slice(-30))); } catch (e) { /* stockage indisponible */ }
    }
    function addMessage(who, text, meta, persist) {
        var el = document.createElement('div');
        el.className = 'vcb-msg vcb-' + who;
        var body = document.createElement('div');
        body.className = 'vcb-bubble';
        body.setAttribute('dir', 'auto');
        if (who === 'bot') { body.innerHTML = format(text); } else { body.textContent = text; }
        el.appendChild(body);
        if (meta) {
            var m = document.createElement('div');
            m.className = 'vcb-meta';
            m.textContent = meta;
            el.appendChild(m);
        }
        list.appendChild(el);
        list.scrollTop = list.scrollHeight;
        if (persist !== false) { transcript.push({ who: who, text: text, meta: meta || '' }); save(); }
        return el;
    }
    function typing(on) {
        var t = list.querySelector('.vcb-typing');
        if (on && !t) {
            t = document.createElement('div');
            t.className = 'vcb-msg vcb-bot vcb-typing';
            t.innerHTML = '<div class="vcb-bubble"><i></i><i></i><i></i></div>';
            list.appendChild(t);
            list.scrollTop = list.scrollHeight;
        } else if (!on && t) { t.remove(); }
    }
    function setBusy(b) { busy = b; sendBtn.disabled = b; input.disabled = b; if (!b) { input.focus(); } }

    function renderChips() {
        chips.innerHTML = '';
        (CHIPS[role] || CHIPS.patient).forEach(function (c) {
            var b = document.createElement('button');
            b.type = 'button'; b.textContent = c;
            b.addEventListener('click', function () { send(c); });
            chips.appendChild(b);
        });
    }

    function metaFor(d) {
        var parts = [];
        if (d.mode === 'offline') { parts.push('Mode hors-ligne'); }
        else if (d.mode === 'ai') { parts.push('IA'); }
        if (d.sources && d.sources.length) { parts.push('Sources : ' + d.sources.join(' · ')); }
        return parts.join(' · ');
    }

    function send(text) {
        text = (text || '').trim();
        if (!text || busy) { return; }
        chips.hidden = true;
        addMessage('user', text);
        input.value = ''; autosize();
        setBusy(true); typing(true);

        var ctl = new AbortController();
        var timer = setTimeout(function () { ctl.abort(); }, 60000);
        fetch('index.php?page=chatbot-ask', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ message: text }),
            credentials: 'same-origin',
            signal: ctl.signal
        }).then(function (r) {
            return r.json().catch(function () { return { error: 'bad', message: 'Réponse inattendue du serveur.' }; }).then(function (d) { return { status: r.status, data: d }; });
        }).then(function (res) {
            typing(false);
            var d = res.data;
            if (res.status === 200 && d.reply) {
                addMessage('bot', d.reply, metaFor(d));
                if (d.emergency) { list.lastChild.classList.add('vcb-alert'); }
            } else {
                addMessage('bot', d.message || 'Une erreur est survenue. Réessayez.', '', false);
            }
        }).catch(function () {
            typing(false);
            addMessage('bot', 'Connexion impossible ou délai dépassé. Réessayez dans un instant.', '', false);
        }).then(function () { clearTimeout(timer); setBusy(false); });
    }

    function reset() {
        transcript = []; save(); list.innerHTML = '';
        fetch('index.php?page=chatbot-reset', { method: 'POST', headers: { 'X-CSRF-Token': csrf }, credentials: 'same-origin' }).catch(function () {});
        addMessage('bot', GREETING[role] || GREETING.patient, '', false);
        chips.hidden = false;
    }

    function toggle(open) {
        panel.hidden = !open;
        fab.setAttribute('aria-expanded', open ? 'true' : 'false');
        root.classList.toggle('is-open', open);
        if (open) { list.scrollTop = list.scrollHeight; input.focus(); }
    }
    function autosize() { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 110) + 'px'; }

    fab.addEventListener('click', function () { toggle(panel.hidden); });
    root.querySelector('[data-vcb="close"]').addEventListener('click', function () { toggle(false); fab.focus(); });
    root.querySelector('[data-vcb="reset"]').addEventListener('click', reset);
    panel.addEventListener('keydown', function (e) { if (e.key === 'Escape') { toggle(false); fab.focus(); } });
    form.addEventListener('submit', function (e) { e.preventDefault(); send(input.value); });
    input.addEventListener('input', autosize);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(input.value); }
    });

    // Restauration de la conversation (par onglet) ou message d'accueil.
    try { transcript = JSON.parse(sessionStorage.getItem(KEY) || '[]') || []; } catch (e) { transcript = []; }
    if (transcript.length) {
        var saved = transcript; transcript = [];
        saved.forEach(function (m) { addMessage(m.who, m.text, m.meta, false); });
        transcript = saved;
        chips.hidden = true;
    } else {
        addMessage('bot', GREETING[role] || GREETING.patient, '', false);
    }
    renderChips();
})();
