// Small behaviours shared by the visitor pages: exhibit tabs, the narration
// player and the map's pin card.
(function () {
    'use strict';

    // ---- exhibit tabs: show one panel at a time ----
    document.querySelectorAll('[data-tabs]').forEach(function (set) {
        var tabs = set.querySelectorAll('[role="tab"]');
        function show(tab) {
            tabs.forEach(function (other) {
                var selected = other === tab;
                other.setAttribute('aria-selected', selected ? 'true' : 'false');
                document.getElementById(other.getAttribute('aria-controls')).hidden = !selected;
            });
        }
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () { show(tab); });
        });
        if (tabs.length) {
            show(tabs[0]);
        }
    });

    // ---- narration player ----
    document.querySelectorAll('[data-player]').forEach(function (player) {
        var audio = player.querySelector('audio');
        var button = player.querySelector('[data-toggle]');
        var progress = player.querySelector('[data-progress]');
        var time = player.querySelector('[data-time]');
        var iconPlay = player.querySelector('[data-icon-play]');
        var iconPause = player.querySelector('[data-icon-pause]');

        function clock(seconds) {
            seconds = Math.max(0, Math.floor(seconds || 0));
            return Math.floor(seconds / 60) + ':' + ('0' + (seconds % 60)).slice(-2);
        }
        function refresh() {
            var playing = !audio.paused && !audio.ended;
            iconPlay.hidden = playing;
            iconPause.hidden = !playing;
            button.setAttribute('aria-label', playing ? button.dataset.pause : button.dataset.play);
            var total = isFinite(audio.duration) ? audio.duration : 0;
            progress.value = total ? audio.currentTime / total : 0;
            time.textContent = clock(audio.currentTime) + (total ? ' / ' + clock(total) : '');
        }
        button.addEventListener('click', function () {
            if (audio.paused) {
                // Only one thing should be speaking at a time.
                document.querySelectorAll('video, audio').forEach(function (other) {
                    if (other !== audio) {
                        other.pause();
                    }
                });
                audio.play().catch(function () {});
            } else {
                audio.pause();
            }
        });
        ['play', 'pause', 'ended', 'timeupdate', 'loadedmetadata'].forEach(function (name) {
            audio.addEventListener(name, refresh);
        });
        refresh();
    });

    // ---- map: tapping a pin shows what it is before opening it ----
    var card = document.getElementById('pin-card');
    if (card) {
        var open = document.getElementById('pin-open');
        document.querySelectorAll('.pin').forEach(function (pin) {
            pin.addEventListener('click', function (event) {
                event.preventDefault();
                document.querySelectorAll('.pin-active').forEach(function (other) { other.classList.remove('pin-active'); });
                pin.classList.add('pin-active');
                document.getElementById('pin-title').textContent = pin.dataset.title;
                document.getElementById('pin-where').textContent = pin.dataset.where;
                if (open) {
                    open.href = '/e/' + pin.dataset.code;
                }
                card.hidden = false;
            });
        });
    }
})();
