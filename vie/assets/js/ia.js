/* Module 6 : lecture vocale des blogs.
   Mode « cloud » : lecteur <audio> alimenté par index.php?page=blog-audio (Google Text-to-Speech, fichier MP3 en cache).
   Mode « browser » (clé absente ou service en panne) : voix du navigateur (Web Speech API), phrase par phrase.
   Fichier externe obligatoire : la Content-Security-Policy interdit les scripts inline. */
(function () {
    'use strict';

    document.querySelectorAll('.ia-audio').forEach(function (box) {
        var btn = box.querySelector('[data-ia-play]');
        var rate = box.querySelector('[data-ia-rate]');
        var status = box.querySelector('.ia-status');
        var mode = box.getAttribute('data-mode');
        var audio = null;
        var speaking = false;

        function setStatus(text) { status.textContent = text || ''; }
        function setPlaying(on) { btn.textContent = on ? '⏸ Pause' : '🔊 Écouter'; btn.setAttribute('aria-pressed', on ? 'true' : 'false'); }
        function speed() { return parseFloat(rate.value) || 1; }

        function readingText() {
            var title = document.getElementById('blog-reading-title');
            var body = document.getElementById('blog-reading-text');
            return ((title ? title.textContent : '') + '.\n' + (body ? body.textContent : '')).trim();
        }

        // ---------- Voix du navigateur ----------
        function playBrowser() {
            if (!('speechSynthesis' in window)) {
                setStatus('La lecture vocale n\'est pas disponible sur ce navigateur.');
                return;
            }
            var synth = window.speechSynthesis;
            if (speaking && synth.speaking && !synth.paused) { synth.pause(); setPlaying(false); return; }
            if (speaking && synth.paused) { synth.resume(); setPlaying(true); return; }

            var sentences = readingText().split(/(?<=[.!?؟\n])\s+/).filter(function (s) { return s.trim() !== ''; });
            if (sentences.length === 0) { return; }
            synth.cancel();
            speaking = true;
            sentences.forEach(function (sentence, i) {
                var u = new SpeechSynthesisUtterance(sentence);
                u.lang = box.getAttribute('data-voice') || 'fr-FR';
                u.rate = speed();
                if (i === sentences.length - 1) {
                    u.onend = function () { speaking = false; setPlaying(false); setStatus(''); };
                }
                u.onerror = function () { speaking = false; setPlaying(false); };
                synth.speak(u);
            });
            setPlaying(true);
            setStatus('Voix de votre navigateur.');
        }

        // ---------- Google Text-to-Speech (MP3) ----------
        function playCloud() {
            if (audio === null) {
                audio = new Audio();
                audio.preload = 'none';
                audio.src = box.getAttribute('data-src');
                audio.playbackRate = speed();
                audio.addEventListener('loadstart', function () { setStatus('Préparation de l\'audio…'); });
                audio.addEventListener('playing', function () { setStatus(''); setPlaying(true); });
                audio.addEventListener('pause', function () { setPlaying(false); });
                audio.addEventListener('ended', function () { setPlaying(false); });
                audio.addEventListener('error', function () {
                    // Service indisponible : on bascule sur la voix du navigateur
                    audio = null;
                    mode = 'browser';
                    setPlaying(false);
                    setStatus('Voix en ligne indisponible, utilisation de la voix du navigateur.');
                    playBrowser();
                });
            }
            if (audio.paused) {
                var p = audio.play();
                if (p && typeof p.catch === 'function') { p.catch(function () { /* l'événement error gère l'échec */ }); }
            } else {
                audio.pause();
            }
        }

        btn.addEventListener('click', function () {
            if (mode === 'cloud') { playCloud(); } else { playBrowser(); }
        });

        rate.addEventListener('change', function () {
            if (audio !== null) { audio.playbackRate = speed(); }
            if (mode === 'browser' && speaking) {
                // La vitesse d'une voix navigateur ne change qu'au prochain démarrage
                window.speechSynthesis.cancel();
                speaking = false;
                setPlaying(false);
                setStatus('Vitesse modifiée : cliquez sur Écouter pour relancer.');
            }
        });

        window.addEventListener('beforeunload', function () {
            if ('speechSynthesis' in window) { window.speechSynthesis.cancel(); }
        });
    });
})();
