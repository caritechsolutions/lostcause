// Admin behaviour: QR rendering, delete confirmations, print button.
(function () {
    'use strict';

    // Draw each QR code onto its canvas. Error correction "M" keeps the
    // code readable with a little glare or wear on the print.
    document.querySelectorAll('canvas[data-qr]').forEach(function (canvas) {
        var qr = qrcode(0, 'M');
        qr.addData(canvas.dataset.qr);
        qr.make();

        var count = qr.getModuleCount();
        var quiet = 4; // blank modules required around a QR code
        var cell = Math.floor(canvas.width / (count + quiet * 2));
        var offset = Math.floor((canvas.width - cell * count) / 2);
        var ctx = canvas.getContext('2d');

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#000000';
        for (var row = 0; row < count; row++) {
            for (var col = 0; col < count; col++) {
                if (qr.isDark(row, col)) {
                    ctx.fillRect(offset + col * cell, offset + row * cell, cell, cell);
                }
            }
        }
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Stop an oversized upload before it is sent, so the admin gets a clear
    // message instead of waiting for the server to reject it.
    document.querySelectorAll('input[type="file"][data-max-bytes]').forEach(function (input) {
        var form = input.form;
        var warning = form.querySelector('[data-too-large]');
        var tooLarge = function () {
            var file = input.files[0];
            return !!file && file.size > Number(input.dataset.maxBytes);
        };
        input.addEventListener('change', function () { warning.hidden = !tooLarge(); });
        form.addEventListener('submit', function (event) {
            if (tooLarge()) {
                event.preventDefault();
                warning.hidden = false;
            }
        });
    });

    // Forms that take a while (narration) show that they are working.
    document.querySelectorAll('form[data-busy]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button');
            button.textContent = form.dataset.busy;
            window.setTimeout(function () { button.disabled = true; }, 0);
        });
    });

    // ---- Admin > AI: load model and voice lists, run connection tests ----
    var page = document.querySelector('main[data-csrf]');
    document.querySelectorAll('section[data-job]').forEach(function (section) {
        var job = section.dataset.job;
        var result = section.querySelector('[data-result]');
        var provider = section.querySelector('[data-provider]');

        function report(message, ok) {
            result.textContent = message;
            result.className = ok === undefined ? 'muted' : (ok ? 'flash flash-ok' : 'flash flash-error');
        }

        function call(url, options) {
            report('Working…');
            return fetch(url, options)
                .then(function (response) { return response.json(); })
                .catch(function () { return { ok: false, error: 'The server did not answer. Try again.' }; });
        }

        // Puts a dropdown under a text box. Choosing from it fills the box,
        // and it can be reopened and changed as often as needed. The box
        // stays editable for values that are not in the list.
        function picker(input, options) {
            var select = input.parentElement.querySelector('select.picker');
            if (!select) {
                select = document.createElement('select');
                select.className = 'picker';
                input.insertAdjacentElement('afterend', select);
                select.addEventListener('change', function () { input.value = select.value; });
                input.addEventListener('input', function () { sync(input, select); });
            }
            select.textContent = '';
            var blank = document.createElement('option');
            blank.value = '';
            blank.textContent = input.dataset.emptyLabel || 'Choose from the list';
            select.appendChild(blank);
            options.forEach(function (option) {
                var element = document.createElement('option');
                element.value = option.value;
                element.textContent = option.label;
                select.appendChild(element);
            });
            sync(input, select);
        }

        function sync(input, select) {
            var known = Array.prototype.some.call(select.options, function (option) { return option.value === input.value; });
            select.value = known ? input.value : '';
        }

        function loadVoices(quiet) {
            var request = quiet
                ? fetch('/admin/ai/options?kind=voices').then(function (response) { return response.json(); }).catch(function () { return { ok: false }; })
                : call('/admin/ai/options?kind=voices');
            request.then(function (data) {
                if (!data.ok) {
                    if (!quiet) {
                        report(data.error, false);
                    }
                    return;
                }
                section.querySelectorAll('[data-voice]').forEach(function (input) { picker(input, data.options); });
                if (!quiet) {
                    report(data.options.length + ' voices loaded. Choose one from the list under each Voice box, then save.', true);
                }
            });
        }

        section.querySelector('[data-load-models]').addEventListener('click', function () {
            if (!provider.value) {
                report('Choose a provider first.', false);
                return;
            }
            call('/admin/ai/options?kind=models&job=' + job + '&provider=' + encodeURIComponent(provider.value)).then(function (data) {
                if (!data.ok) {
                    report(data.error, false);
                    return;
                }
                picker(section.querySelector('[data-model]'), data.options);
                report(data.options.length + ' models loaded. Choose one from the list under the Model box, then save.', true);
            });
        });

        var voices = section.querySelector('[data-load-voices]');
        if (voices) {
            voices.addEventListener('click', function () { loadVoices(false); });
            // Show saved voices by name as soon as the page opens.
            if (section.dataset.savedProvider === 'elevenlabs') {
                loadVoices(true);
            }
        }

        section.querySelector('[data-test]').addEventListener('click', function () {
            var body = new FormData();
            body.append('_csrf', page.dataset.csrf);
            body.append('job', job);
            call('/admin/ai/test', { method: 'POST', body: body }).then(function (data) {
                report(data.ok ? data.message : data.error, !!data.ok);
                if (data.ok && data.audio) {
                    var bytes = Uint8Array.from(atob(data.audio), function (c) { return c.charCodeAt(0); });
                    var player = document.getElementById('ai-test-audio');
                    player.src = URL.createObjectURL(new Blob([bytes], { type: 'audio/mpeg' }));
                    player.hidden = false;
                    player.controls = true;
                    player.play().catch(function () {});
                }
            });
        });
    });

    // ---- Admin > Map: place a pin for the chosen exhibit by clicking the plan ----
    var editor = document.getElementById('map-editor');
    if (editor) {
        var plan = editor.querySelector('svg.floorplan');
        var width = Number(plan.dataset.width);
        var height = Number(plan.dataset.height);

        function setPin(id, x, y) {
            var placed = x !== null;
            editor.querySelector('input[name="x[' + id + ']"]').value = placed ? x.toFixed(2) : '';
            editor.querySelector('input[name="y[' + id + ']"]').value = placed ? y.toFixed(2) : '';
            var pin = plan.querySelector('[data-pin="' + id + '"]');
            if (placed) {
                pin.querySelectorAll('circle').forEach(function (c) { c.setAttribute('cx', width * x / 100); c.setAttribute('cy', height * y / 100); });
                pin.querySelectorAll('text').forEach(function (t) { t.setAttribute('x', width * x / 100); t.setAttribute('y', height * y / 100); });
                pin.removeAttribute('hidden');
            } else {
                pin.setAttribute('hidden', '');
            }
            editor.querySelector('[data-state="' + id + '"]').textContent = placed ? 'On the map (not saved yet)' : 'Not placed (not saved yet)';
            editor.querySelector('[data-unpin="' + id + '"]').hidden = !placed;
        }

        plan.addEventListener('click', function (event) {
            var picked = editor.querySelector('input[name="pick"]:checked');
            if (!picked) {
                return;
            }
            var box = plan.getBoundingClientRect();
            var x = Math.min(100, Math.max(0, (event.clientX - box.left) / box.width * 100));
            var y = Math.min(100, Math.max(0, (event.clientY - box.top) / box.height * 100));
            setPin(picked.value, x, y);
        });

        editor.querySelectorAll('[data-unpin]').forEach(function (button) {
            button.addEventListener('click', function () { setPin(button.dataset.unpin, null, null); });
        });
    }

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });
})();
