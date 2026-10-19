/*
 * Presbyterian Homes - Aline attribution.
 *
 * Remembers how the visitor arrived so the Aline add-on can send UTMs and work out the
 * Market Source when a form is submitted, on this page or any later one. A visit with
 * campaign parameters replaces whatever was stored; a plain visit from another site is
 * only stored when nothing is stored yet, so an organic return visit doesn't wipe out the
 * campaign that brought the visitor in.
 */
(function () {
    var config = window.preshomesAline || {};
    var name = config.cookie || 'pha_attr';
    var days = config.days || 90;
    var params = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_id', 'utm_term', 'utm_content',
        'gclid', 'gbraid', 'wbraid', 'fbclid', 'msclkid'];

    function read() {
        var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        if (!match) return null;
        try { return JSON.parse(decodeURIComponent(match[1])); } catch (e) { return null; }
    }

    function write(data) {
        data.ts = Math.floor(Date.now() / 1000);
        document.cookie = name + '=' + encodeURIComponent(JSON.stringify(data)) +
            '; path=/; max-age=' + (days * 86400) + '; SameSite=Lax' +
            (location.protocol === 'https:' ? '; Secure' : '');
    }

    function clip(value, max) {
        return String(value).slice(0, max);
    }

    var query = new URLSearchParams(location.search);
    var touch = {};
    var hasCampaign = false;

    params.forEach(function (key) {
        var value = query.get(key);
        if (value) {
            touch[key] = clip(value, 200);
            hasCampaign = true;
        }
    });

    var referrer = '';
    try {
        if (document.referrer && new URL(document.referrer).hostname !== location.hostname) {
            referrer = clip(document.referrer, 300);
        }
    } catch (e) {}

    if (!hasCampaign && (!referrer || read())) return;

    if (referrer) touch.referrer = referrer;
    touch.landing = clip(location.origin + location.pathname, 300);
    write(touch);
})();
