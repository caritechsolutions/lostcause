// "Ask the guide". Sends a typed, suggested or spoken question to the
// server, shows the answer as text, and plays it aloud when the museum has
// a voice set up.
(function () {
    'use strict';

    var box = document.getElementById('guide');
    if (!box) {
        return;
    }
    var form = document.getElementById('guide-form');
    var input = document.getElementById('guide-question');
    var send = form.querySelector('.ask-send');
    var log = document.getElementById('guide-log');
    var status = document.getElementById('guide-status');
    var player = document.getElementById('guide-audio');
    var mic = document.getElementById('guide-mic');
    var text = box.dataset;
    var busy = false;
    var recorder = null;
    var MAX_RECORDING_MS = 20000;

    function say(message) {
        status.textContent = message || '';
        status.hidden = !message;
    }

    function line(className, who, content) {
        var p = document.createElement('p');
        p.className = className;
        var label = document.createElement('span');
        label.className = 'who';
        label.textContent = who;
        p.appendChild(label);
        p.appendChild(document.createTextNode(content));
        return p;
    }

    // Phones only let a page play sound in response to a tap. Starting a
    // silent clip during the tap keeps this player allowed to speak the
    // answer when it arrives a few seconds later.
    function unlockAudio() {
        try {
            player.src = '/assets/silence.mp3';
            var attempt = player.play();
            if (attempt && attempt.catch) {
                attempt.catch(function () {});
            }
        } catch (error) { /* the visible player still works by hand */ }
    }

    function setBusy(state) {
        busy = state;
        send.disabled = state;
        input.disabled = state;
        if (mic) {
            mic.disabled = state;
        }
        box.querySelectorAll('[data-suggest]').forEach(function (button) { button.disabled = state; });
    }

    function ask(data) {
        if (busy) {
            return;
        }
        setBusy(true);
        say(text.thinking);
        data.append('token', text.token);

        fetch(text.askUrl, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (response) {
                return response.json().catch(function () { return { ok: false }; });
            })
            .then(function (result) {
                if (!result.ok) {
                    say(result.error || text.error);
                    return;
                }
                say('');
                var item = document.createElement('li');
                item.appendChild(line('guide-q', text.you, result.question));
                item.appendChild(line('guide-a', text.answer, result.answer));
                log.appendChild(item);
                input.value = '';
                if (result.audio) {
                    player.hidden = false;
                    player.src = '/guide/audio/' + result.id;
                    var attempt = player.play();
                    if (attempt && attempt.catch) {
                        attempt.catch(function () {});
                    }
                }
                item.scrollIntoView({ block: 'nearest' });
            })
            .catch(function () { say(text.error); })
            .then(function () { setBusy(false); });
    }

    function askText(question) {
        question = question.trim();
        if (!question) {
            input.focus();
            return;
        }
        unlockAudio();
        var data = new FormData();
        data.append('question', question);
        ask(data);
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        askText(input.value);
    });

    box.querySelectorAll('[data-suggest]').forEach(function (button) {
        button.addEventListener('click', function () { askText(button.textContent); });
    });

    // ---- spoken questions ----
    if (!mic || !navigator.mediaDevices || !window.MediaRecorder) {
        return;
    }
    mic.hidden = false;

    function stopRecording() {
        if (recorder && recorder.state !== 'inactive') {
            recorder.stop();
        }
    }

    mic.addEventListener('click', function () {
        if (recorder) {
            stopRecording();
            return;
        }
        unlockAudio();
        navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
            var chunks = [];
            recorder = new MediaRecorder(stream);
            var timer = window.setTimeout(stopRecording, MAX_RECORDING_MS);

            recorder.addEventListener('dataavailable', function (event) {
                if (event.data.size) {
                    chunks.push(event.data);
                }
            });
            recorder.addEventListener('stop', function () {
                window.clearTimeout(timer);
                stream.getTracks().forEach(function (track) { track.stop(); });
                var type = recorder.mimeType || 'audio/webm';
                recorder = null;
                mic.classList.remove('recording');
                mic.setAttribute('aria-label', mic.dataset.start);
                var data = new FormData();
                data.append('audio', new Blob(chunks, { type: type }), 'question');
                ask(data);
            });

            recorder.start();
            mic.classList.add('recording');
            mic.setAttribute('aria-label', mic.dataset.stop);
            say(text.listening);
        }).catch(function () {
            recorder = null;
            say(text.micDenied);
            input.focus();
        });
    });
})();
