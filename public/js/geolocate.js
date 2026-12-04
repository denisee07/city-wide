/* =========================================================================
   "Use current location" on the registration form.

   The purok dropdown asked people to pick a number from a list they may not
   know. A single position reading is friendlier and is something the browser
   can prove: from it we select the nearest barangay, and the raw point is
   stored so the officer at the counter can confirm the purok when the resident
   verifies.

   The barangay centres ride along on the <option> elements as data-lat and
   data-lng, so the whole thing works offline - no geocoding API, no key.
   ========================================================================= */
(function () {
    'use strict';

    var EARTH_RADIUS = 6371000;       // metres
    var MAX_SELECT = 25000;           // beyond this the reading is not our city

    function toRad(deg) {
        return deg * Math.PI / 180;
    }

    /* Great-circle distance in metres between two lat/lng pairs. */
    function distance(aLat, aLng, bLat, bLng) {
        var dLat = toRad(bLat - aLat);
        var dLng = toRad(bLng - aLng);
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(toRad(aLat)) * Math.cos(toRad(bLat)) *
                Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * EARTH_RADIUS * Math.asin(Math.sqrt(h));
    }

    function pretty(metres) {
        if (metres < 950) return Math.round(metres / 10) * 10 + ' m';
        return (metres / 1000).toFixed(1) + ' km';
    }

    function toast(message, kind) {
        if (typeof window.toast === 'function') window.toast(message, kind || 'info');
    }

    function boot(root) {
        var byId = function (key) {
            var id = root.getAttribute(key);
            return id ? document.getElementById(id) : null;
        };

        var start = root.querySelector('[data-geolocate-start]');
        var select = byId('data-barangay');
        var latIn = byId('data-latitude');
        var lngIn = byId('data-longitude');
        var status = byId('data-status');

        if (!start || !select) return;

        var idleLabel = start.innerHTML;

        function say(text) {
            if (status) status.textContent = text;
        }

        function reset() {
            start.disabled = false;
            start.innerHTML = idleLabel;
        }

        if (!('geolocation' in navigator)) {
            start.disabled = true;
            say('This browser cannot read your location. Choose your barangay above.');
            return;
        }

        start.addEventListener('click', function () {
            start.disabled = true;
            start.textContent = 'Locating...';
            say('Waiting for your browser to allow location access...');

            navigator.geolocation.getCurrentPosition(function (position) {
                var lat = position.coords.latitude;
                var lng = position.coords.longitude;

                if (latIn) latIn.value = lat.toFixed(6);
                if (lngIn) lngIn.value = lng.toFixed(6);

                var nearest = null;
                var nearestAt = Infinity;

                Array.prototype.forEach.call(select.options, function (option) {
                    var oLat = parseFloat(option.getAttribute('data-lat'));
                    var oLng = parseFloat(option.getAttribute('data-lng'));
                    if (isNaN(oLat) || isNaN(oLng)) return;

                    var metres = distance(lat, lng, oLat, oLng);
                    if (metres < nearestAt) {
                        nearestAt = metres;
                        nearest = option;
                    }
                });

                if (nearestAt > MAX_SELECT) {
                    reset();
                    say('You appear to be outside Santa Rosa (' + pretty(nearestAt) + ' from the nearest barangay). Choose your barangay above.');
                    toast('Location is outside Santa Rosa. Pick your barangay instead.', 'error');
                    return;
                }

                if (nearest) {
                    select.value = nearest.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    reset();
                    say('Location captured \u2014 nearest barangay: ' + nearest.textContent.trim() + ' (' + pretty(nearestAt) + ' away).');
                    toast('Location captured. Check the barangay above.', 'success');
                } else {
                    reset();
                    say('Location captured, but no barangay could be matched. Choose one above.');
                }
            }, function (error) {
                reset();

                var message = 'Could not read your location. Choose your barangay above.';
                if (error && error.code === 1) {
                    message = 'Location permission was blocked. Allow it in the address bar, or choose your barangay above.';
                } else if (error && error.code === 2) {
                    message = 'Your location is unavailable right now. Choose your barangay above.';
                } else if (error && error.code === 3) {
                    message = 'Location took too long to find. Try again, or choose your barangay above.';
                }

                say(message);
                toast(message, 'error');
            }, {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 60000
            });
        });
    }

    function bootAll() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-geolocate]'), boot);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAll);
    } else {
        bootAll();
    }
})();
