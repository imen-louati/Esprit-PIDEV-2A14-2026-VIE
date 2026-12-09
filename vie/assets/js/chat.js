(function () {
    var root = document.getElementById('chat');
    if (!root) {
        return;
    }

    var cid = parseInt(root.getAttribute('data-conversation'), 10);
    var me = parseInt(root.getAttribute('data-me'), 10);
    var meName = root.getAttribute('data-me-name') || '';
    var csrf = root.getAttribute('data-csrf');
    var canSend = root.getAttribute('data-can-send') === '1';
    var lastId = parseInt(root.getAttribute('data-last-id'), 10) || 0;

    var list = document.getElementById('chat-messages');
    var form = document.getElementById('chat-form');
    var input = form ? form.querySelector('textarea') : null;
    var sendBtn = form ? form.querySelector('button[type="submit"]') : null;
    var statusEl = document.getElementById('chat-status');
    var typingEl = document.getElementById('chat-typing');
    var errorEl = document.getElementById('chat-error');

    var realtime = false;
    var pollTimer = null;
    var typingTimer = null;
    var lastTypingSent = 0;
    var sending = false;
    var channel = null;

    function setStatus(text, live) {
        if (!statusEl) { return; }
        statusEl.textContent = text;
        statusEl.classList.toggle('is-live', !!live);
    }

    function showError(message) {
        if (!errorEl) { return; }
        errorEl.textContent = message;
        errorEl.hidden = message === '';
    }

    function nearBottom() {
        return list.scrollHeight - list.scrollTop - list.clientHeight < 80;
    }

    function scrollBottom() {
        list.scrollTop = list.scrollHeight;
    }

    function hasMessage(id) {
        return !!list.querySelector('[data-id="' + id + '"]');
    }

    function flagRead(el) {
        if (el.getAttribute('data-read') === '1') { return; }
        el.setAttribute('data-read', '1');
        var meta = el.querySelector('.msg-meta');
        if (meta) { meta.textContent = meta.textContent + ' · Lu'; }
    }

    function markReads(upTo) {
        list.querySelectorAll('.msg.mine').forEach(function (el) {
            if (parseInt(el.getAttribute('data-id'), 10) <= upTo) { flagRead(el); }
        });
    }

    function addMessage(m) {
        if (hasMessage(m.id)) { return; }
        var wrap = document.createElement('div');
        wrap.className = 'msg' + (m.mine ? ' mine' : '');
        wrap.setAttribute('data-id', m.id);
        wrap.setAttribute('data-mine', m.mine ? '1' : '0');

        var body = document.createElement('p');
        body.className = 'msg-body';
        body.textContent = m.body;

        var meta = document.createElement('span');
        meta.className = 'msg-meta';
        meta.textContent = m.time;

        wrap.appendChild(body);
        wrap.appendChild(meta);
        list.appendChild(wrap);

        if (m.mine && m.read) { flagRead(wrap); }
        if (m.id > lastId) { lastId = m.id; }
    }

    function request(url, options) {
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = Object.assign({ 'X-Requested-With': 'XMLHttpRequest' }, options.headers || {});
        return fetch(url, options).then(function (r) {
            return r.json().then(function (d) { return { status: r.status, data: d }; });
        });
    }

    function lockForm(reason) {
        if (!form) { return; }
        canSend = false;
        form.hidden = true;
        showError(reason || 'Cette conversation est désormais en lecture seule.');
    }

    function fetchNew() {
        return request('index.php?page=messages-fetch&conversation_id=' + cid + '&after=' + lastId)
            .then(function (res) {
                if (!res.data || res.data.ok === false) {
                    if (res.status === 403) { lockForm((res.data && res.data.error) || ''); }
                    return;
                }
                var stick = nearBottom();
                res.data.messages.forEach(addMessage);
                if (res.data.my_read_id) { markReads(res.data.my_read_id); }
                if (res.data.messages.length && stick) { scrollBottom(); }
                if (res.data.can_send === false && canSend) { lockForm(res.data.reason); }
            })
            .catch(function () { /* session expirée ou réseau coupé : on réessaiera */ });
    }

    function schedule() {
        clearTimeout(pollTimer);
        pollTimer = setTimeout(function () {
            fetchNew().then(schedule, schedule);
        }, realtime ? 30000 : 4000);
    }

    function submitMessage() {
        var text = input.value.trim();
        if (!text || sending) { return; }
        sending = true;
        sendBtn.disabled = true;
        showError('');

        var fd = new FormData(form);
        fd.set('body', text);

        request('index.php?page=messages-send', { method: 'POST', body: fd })
            .then(function (res) {
                if (res.data && res.data.ok) {
                    addMessage(res.data.message);
                    input.value = '';
                    scrollBottom();
                } else {
                    showError((res.data && res.data.error) || 'Envoi impossible.');
                }
            })
            .catch(function () { showError('Connexion perdue. Réessayez.'); })
            .then(function () {
                sending = false;
                sendBtn.disabled = false;
                input.focus();
            });
    }

    function showTyping(name) {
        if (!typingEl) { return; }
        typingEl.textContent = name + ' écrit…';
        typingEl.hidden = false;
        clearTimeout(typingTimer);
        typingTimer = setTimeout(function () { typingEl.hidden = true; }, 3000);
    }

    function onTyping() {
        if (!channel || !realtime) { return; }
        var now = Date.now();
        if (now - lastTypingSent < 2000) { return; }
        lastTypingSent = now;
        try { channel.trigger('client-typing', { user_id: me, name: meName }); } catch (e) { /* ignoré */ }
    }

    if (form && input) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            submitMessage();
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                submitMessage();
            }
        });
        input.addEventListener('input', onTyping);
    }

    var key = root.getAttribute('data-pusher-key');
    if (key && window.Pusher) {
        try {
            var pusher = new Pusher(key, {
                cluster: root.getAttribute('data-pusher-cluster'),
                channelAuthorization: {
                    endpoint: 'index.php?page=messages-auth',
                    transport: 'ajax',
                    headers: { 'X-CSRF-Token': csrf }
                }
            });
            channel = pusher.subscribe('private-conv-' + cid);

            channel.bind('pusher:subscription_succeeded', function () {
                realtime = true;
                setStatus('Temps réel actif', true);
                schedule();
                fetchNew();
            });
            channel.bind('pusher:subscription_error', function () {
                realtime = false;
                setStatus('Actualisation automatique', false);
                schedule();
            });
            channel.bind('new-message', function () { fetchNew(); });
            channel.bind('messages-read', function (d) {
                if (d && d.reader_id !== me) { markReads(d.up_to); }
            });
            channel.bind('client-typing', function (d) {
                if (d && d.user_id !== me) { showTyping(d.name || 'Votre correspondant'); }
            });
            pusher.connection.bind('state_change', function (s) {
                if (s.current !== 'connected') {
                    realtime = false;
                    setStatus('Actualisation automatique', false);
                    schedule();
                }
            });
        } catch (e) {
            realtime = false;
        }
    }

    scrollBottom();
    schedule();
    fetchNew();
})();
