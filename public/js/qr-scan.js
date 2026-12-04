/* =========================================================================
   Camera QR reader for the scan screens
   Typing a 24-character RES- code is the slowest part of admitting someone
   at the ayuda table or the event gate. This turns the phone or webcam into
   a reader when the browser can do it, and stays out of the way when it
   cannot: the manual field is always still there.

   BarcodeDetector is Chromium-only today (Chrome, Edge, Android), which is
   why the capability check happens on click rather than on load - a person
   on Safari should see the button, press it, and get one clear sentence
   instead of a dead control that never explains itself.
   ========================================================================= */
(function () {
    'use strict';

    var INTERVAL = 260;

    function say(message, type) {
        if (typeof window.toast === 'function') window.toast(message, type || 'info');
    }

    function boot(root) {
        /* The field is normally found by id, but a page may only give it a
           name, so fall back to the form it sits in and then the document. */
        var target = root.getAttribute('data-input') || 'code';
        var input = document.getElementById(target);
        if (!input) {
            var form = root.closest('form');
            var scope = form || document;
            input = scope.querySelector('[name="' + target + '"]');
        }
        var start = root.querySelector('[data-qr-start]');
        var panel = root.querySelector('[data-qr-panel]');
        var video = root.querySelector('[data-qr-video]');
        var status = root.querySelector('[data-qr-status]');
        var stop = root.querySelector('[data-qr-stop]');
        if (!input || !start || !panel || !video) return;

        var stream = null;
        var timer = null;
        var detector = null;

        function halt() {
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
            if (stream) {
                stream.getTracks().forEach(function (track) { track.stop(); });
                stream = null;
            }
            video.srcObject = null;
            detector = null;
            panel.hidden = true;
            start.hidden = false;
        }

        function fail(message) {
            halt();
            if (status) status.textContent = message;
            say(message, 'error');
        }

        /* One code is enough. Fill the field, let the rest of the page react
           to it, then either submit (scan screens) or leave the cursor in the
           field (lookup, where the person may want to correct a character). */
        function accept(value) {
            halt();
            input.value = value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            say('Scanned ' + value, 'success');

            if (root.getAttribute('data-submit') === '1' && input.form) {
                if (input.form.requestSubmit) input.form.requestSubmit();
                else input.form.submit();
            } else {
                input.focus();
            }
        }

        function tick() {
            if (!stream || !detector) return;

            detector.detect(video).then(function (codes) {
                if (!stream) return;
                var found = codes && codes.length ? String(codes[0].rawValue || '').trim() : '';
                if (found) {
                    accept(found);
                    return;
                }
                timer = setTimeout(tick, INTERVAL);
            }).catch(function () {
                /* A frame the detector cannot read (motion blur, too dark) is
                   not an error; keep looking at the next one. */
                if (stream) timer = setTimeout(tick, INTERVAL);
            });
        }

        start.addEventListener('click', function () {
            if (typeof window.BarcodeDetector !== 'function') {
                say('This browser cannot scan QR codes. Type the code instead, or open this page in Chrome or Edge.', 'info');
                input.focus();
                return;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                say('The camera needs a secure (https) connection. Type the code instead.', 'error');
                return;
            }

            navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false
            }).then(function (media) {
                stream = media;
                try {
                    detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                } catch (e) {
                    detector = new window.BarcodeDetector();
                }
                video.srcObject = media;
                panel.hidden = false;
                start.hidden = true;
                if (status) status.textContent = 'Point the camera at the QR code.';
                var playing = video.play();
                if (playing && playing.catch) playing.catch(function () {});
                tick();
            }).catch(function (error) {
                var name = error && error.name;
                if (name === 'NotAllowedError' || name === 'SecurityError') {
                    fail('Camera permission was blocked. Allow it in the address bar, or type the code.');
                } else if (name === 'NotFoundError' || name === 'OverconstrainedError') {
                    fail('No camera was found on this device. Type the code instead.');
                } else if (name === 'NotReadableError') {
                    fail('Another app is using the camera. Close it and try again.');
                } else {
                    fail('The camera could not be started. Type the code instead.');
                }
            });
        });

        if (stop) stop.addEventListener('click', function () {
            halt();
            start.focus({ preventScroll: true });
        });

        /* Leaving the tab or navigating away must not keep the light on. */
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) halt();
        });
        window.addEventListener('pagehide', halt);
    }

    function bootAll() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-qr-scanner]'), boot);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAll);
    } else {
        bootAll();
    }
})();
