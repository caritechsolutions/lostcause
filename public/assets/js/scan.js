// In-page QR scanner. Reads camera frames, decodes them with jsQR, and opens
// the exhibit a code points to. Only exhibit codes for this site are
// followed; any other QR code is ignored with a message.
(function () {
    'use strict';

    var video = document.getElementById('scan-video');
    var status = document.getElementById('scan-status');
    var viewfinder = video.parentElement;
    var canvas = document.createElement('canvas');
    var context = canvas.getContext('2d', { willReadFrequently: true });
    var MAX_SIDE = 640;      // decode a downscaled frame: fast on phones, still sharp enough
    var INTERVAL_MS = 150;
    var stream = null;
    var done = false;

    // Accepts an exhibit link (".../e/ABC123") or a bare code ("ABC123").
    function exhibitCode(text) {
        var value = String(text).trim();
        var match = value.match(/\/e\/([A-Za-z0-9]{4,16})\/?(?:[?#].*)?$/) || value.match(/^([A-Za-z0-9]{4,16})$/);
        return match ? match[1].toUpperCase() : null;
    }

    function stop() {
        if (stream) {
            stream.getTracks().forEach(function (track) { track.stop(); });
            stream = null;
        }
    }

    function tick() {
        if (done) {
            return;
        }
        if (video.readyState >= 2 && video.videoWidth) {
            var scale = Math.min(1, MAX_SIDE / Math.max(video.videoWidth, video.videoHeight));
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            var frame = context.getImageData(0, 0, canvas.width, canvas.height);
            var result = jsQR(frame.data, frame.width, frame.height, { inversionAttempts: 'dontInvert' });
            if (result && result.data) {
                var code = exhibitCode(result.data);
                if (code) {
                    done = true;
                    stop();
                    window.location.assign('/e/' + code);
                    return;
                }
                status.textContent = status.dataset.unknown;
            }
        }
        window.setTimeout(tick, INTERVAL_MS);
    }

    function denied() {
        viewfinder.hidden = true;
        status.textContent = status.dataset.denied;
        var input = document.getElementById('code-input');
        if (input) {
            input.focus();
        }
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        denied();
        return;
    }

    navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
        .then(function (mediaStream) {
            stream = mediaStream;
            video.srcObject = mediaStream;
            return video.play();
        })
        .then(function () {
            status.textContent = status.dataset.hint;
            tick();
        })
        .catch(denied);

    // Release the camera when the visitor leaves the page.
    window.addEventListener('pagehide', stop);
})();
