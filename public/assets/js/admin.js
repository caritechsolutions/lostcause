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

        function fill(list, options) {
            list.textContent = '';
            options.forEach(function (option) {
                var element = document.createElement('option');
                element.value = option.value;
                if (option.label !== option.value) {
                    element.label = option.label;
                    element.textContent = option.label;
                }
                list.appendChild(element);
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
                fill(section.querySelector('datalist[id^="models-"]'), data.options);
                report(data.options.length + ' models loaded. Click the Model box to choose one.', true);
            });
        });

        var voices = section.querySelector('[data-load-voices]');
        if (voices) {
            voices.addEventListener('click', function () {
                call('/admin/ai/options?kind=voices').then(function (data) {
                    if (!data.ok) {
                        report(data.error, false);
                        return;
                    }
                    fill(document.getElementById('voices'), data.options);
                    report(data.options.length + ' voices loaded. Click a Voice box to choose one.', true);
                });
            });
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

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });
})();
