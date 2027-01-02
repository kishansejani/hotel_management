<style>
    .goog-te-banner-frame.skiptranslate,
    iframe.goog-te-banner-frame,
    .skiptranslate > iframe,
    #goog-gt-tt,
    .goog-te-balloon-frame {
        display: none !important;
    }
    body {
        top: 0 !important;
        position: static !important;
    }
    font[style] {
        background-color: transparent !important;
        box-shadow: none !important;
    }
</style>
<div id="google_translate_element" class="hidden notranslate"></div>
<script>
    (function () {
        const clearGoogTrans = () => {
            const hosts = ['', location.hostname, '.' + location.hostname];
            const parts = location.hostname.split('.');
            if (parts.length >= 2) hosts.push('.' + parts.slice(-2).join('.'));
            hosts.forEach((d) => {
                const dom = d ? `; domain=${d}` : '';
                document.cookie = `googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/${dom};`;
            });
        };
        if ((localStorage.getItem('cust_lang') || 'en') === 'en') {
            clearGoogTrans();
        }
        window.__clearGoogTrans = clearGoogTrans;
    })();

    document.addEventListener('alpine:init', () => {
        if (!window.Alpine || Alpine.store('lang')) return;
        Alpine.store('lang', {
            current: localStorage.getItem('cust_lang') || 'en',
            set(code) {
                const next = ['en', 'gu', 'hi'].includes(code) ? code : 'en';
                const prev = this.current;
                this.current = next;
                localStorage.setItem('cust_lang', next);
                if (next === 'en') {
                    const hosts = ['', location.hostname, '.' + location.hostname];
                    const parts = location.hostname.split('.');
                    if (parts.length >= 2) hosts.push('.' + parts.slice(-2).join('.'));
                    hosts.forEach((d) => {
                        const dom = d ? `; domain=${d}` : '';
                        document.cookie = `googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/${dom};`;
                    });
                    const combo = document.querySelector('.goog-te-combo');
                    if (combo) { combo.value = 'en'; combo.dispatchEvent(new Event('change')); }
                    if (prev !== 'en') location.reload();
                    return;
                }
                document.cookie = 'googtrans=/en/' + next + '; path=/;';
                const combo = document.querySelector('.goog-te-combo');
                if (combo) {
                    combo.value = next;
                    combo.dispatchEvent(new Event('change'));
                }
            },
            t(key) { return key; },
        });
    });

    window.googleTranslateElementInit = function () {
        new google.translate.TranslateElement({
            pageLanguage: 'en',
            includedLanguages: 'en,gu,hi',
            autoDisplay: false
        }, 'google_translate_element');

        const lang = localStorage.getItem('cust_lang') || 'en';
        if (lang !== 'en') {
            setTimeout(() => {
                const combo = document.querySelector('.goog-te-combo');
                if (combo && combo.value !== lang) {
                    combo.value = lang;
                    combo.dispatchEvent(new Event('change'));
                }
            }, 350);
        }
    };

    (function () {
        const cleanNode = (node) => {
            if (node.nodeType === 3) {
                const v = node.nodeValue;
                if (v && /[\u0A80-\u0AFF\u0900-\u097F]/.test(v) && /\([A-Za-z]/.test(v)) {
                    const cleaned = v.replace(/\s*\([A-Za-z][A-Za-z0-9\s.,\-&'\/]*\)?/g, '').trimEnd();
                    if (cleaned && cleaned !== v) node.nodeValue = cleaned;
                }
            } else if (node.nodeType === 1 && !node.classList?.contains('notranslate')) {
                node.childNodes.forEach(cleanNode);
            }
        };

        const obs = new MutationObserver((mutations) => {
            if ((localStorage.getItem('cust_lang') || 'en') === 'en') return;
            for (const m of mutations) {
                if (m.type === 'characterData') cleanNode(m.target);
                else m.addedNodes.forEach(cleanNode);
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            obs.observe(document.body, { childList: true, subtree: true, characterData: true });
        });
    })();
</script>
<script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async></script>
