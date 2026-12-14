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

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });
})();
