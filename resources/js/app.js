import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Chart = Chart;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

/** Small JSON helper used by every live screen. */
window.api = async (url, method = 'GET', body = null) => {
    const res = await fetch(url, {
        method,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body ? JSON.stringify(body) : null,
        credentials: 'same-origin',
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const msg = data.message || (data.errors && Object.values(data.errors)[0]?.[0]) || 'Something went wrong';
        throw new Error(msg);
    }
    return data;
};

window.money = (n) => {
    const cur = document.querySelector('meta[name="currency"]')?.content || 'Rs';
    return cur + ' ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
};

/** Minutes:seconds since an ISO timestamp. */
window.elapsed = (iso, now = Date.now()) => {
    const s = Math.max(0, Math.floor((now - new Date(iso).getTime()) / 1000));
    const m = Math.floor(s / 60);
    return `${m}:${String(s % 60).padStart(2, '0')}`;
};

/** Short "ding" using WebAudio (no sound file needed). */
window.ding = () => {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        [880, 1320].forEach((f, i) => {
            const o = ctx.createOscillator();
            const g = ctx.createGain();
            o.frequency.value = f;
            o.connect(g);
            g.connect(ctx.destination);
            const t = ctx.currentTime + i * 0.18;
            g.gain.setValueAtTime(0.25, t);
            g.gain.exponentialRampToValueAtTime(0.001, t + 0.3);
            o.start(t);
            o.stop(t + 0.3);
        });
    } catch (e) { /* audio blocked until user interacts */ }
};

const loadScript = (src) => new Promise((resolve, reject) => {
    if (document.querySelector(`script[src="${src}"]`)) return resolve();
    const s = document.createElement('script');
    s.src = src;
    s.onload = resolve;
    s.onerror = () => reject(new Error('Could not load the payment page. Check your internet.'));
    document.head.appendChild(s);
});

/**
 * Open Razorpay Checkout for the table's bill.
 * createUrl: POST endpoint that creates the Razorpay order.
 * onPaid(result) runs after the server verified the payment; onClose() if the customer closes the popup.
 * Throws if the payment could not be started.
 */
window.payWithRazorpay = async (createUrl, { onPaid, onClose } = {}) => {
    await loadScript('https://checkout.razorpay.com/v1/checkout.js');
    const o = await window.api(createUrl, 'POST');
    let paid = false;

    const rzp = new window.Razorpay({
        key: o.key,
        order_id: o.order_id,
        amount: o.amount,
        currency: o.currency,
        name: o.name,
        description: o.description,
        theme: { color: '#1f6f43' },
        handler: async (resp) => {
            paid = true;
            try {
                const r = await window.api(o.verify_url, 'POST', resp);
                Alpine.store('toast').show(r.message);
                onPaid && onPaid(r);
            } catch (e) {
                Alpine.store('toast').show(e.message, 'error');
                onClose && onClose();
            }
        },
        modal: { ondismiss: () => { if (!paid) onClose && onClose(); } },
    });
    rzp.on('payment.failed', (r) => Alpine.store('toast').show(r.error?.description || 'Payment failed. Try again.', 'error'));
    rzp.open();
};

/** Global toast store: $store.toast.show('Saved') */
document.addEventListener('alpine:init', () => {
    Alpine.store('toast', {
        msg: '',
        type: 'success',
        visible: false,
        timer: null,
        show(msg, type = 'success') {
            this.msg = msg;
            this.type = type;
            this.visible = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => (this.visible = false), 3200);
        },
    });

    Alpine.store('confirm', {
        open: false,
        title: 'Are you sure?',
        text: '',
        confirmText: 'Confirm',
        cancelText: 'Cancel',
        danger: false,
        _resolve: null,
        ask({ title = 'Are you sure?', text = '', confirmText = 'Confirm', cancelText = 'Cancel', danger = false } = {}) {
            this.title = title;
            this.text = text;
            this.confirmText = confirmText;
            this.cancelText = cancelText;
            this.danger = danger;
            this.open = true;
            return new Promise((resolve) => {
                this._resolve = resolve;
            });
        },
        answer(val) {
            this.open = false;
            if (this._resolve) {
                this._resolve(val);
                this._resolve = null;
            }
        },
    });

    /** Cart persisted per table in localStorage. */
    Alpine.store('cart', {
        key: null,
        lines: [],
        init() {},
        load(tableCode) {
            this.key = 'cart:' + tableCode;
            try { this.lines = JSON.parse(localStorage.getItem(this.key)) || []; } catch { this.lines = []; }
        },
        save() { localStorage.setItem(this.key, JSON.stringify(this.lines)); },
        qty(id) { return this.lines.find((l) => l.id === id)?.qty || 0; },
        add(item, qty = 1) {
            const line = this.lines.find((l) => l.id === item.id && (l.variant || null) === (item.variant || null) && !!l.jain === !!item.jain);
            if (line) {
                line.qty += qty;
                if (item.image) line.image = item.image;
            } else {
                this.lines.push({
                    id: item.id,
                    name: item.name,
                    price: item.price,
                    image: item.image || null,
                    variant: item.variant || null,
                    jain: !!item.jain,
                    qty,
                    notes: '',
                });
            }
            this.save();
        },
        dec(id) {
            const line = this.lines.find((l) => l.id === id);
            if (!line) return;
            line.qty--;
            if (line.qty <= 0) this.lines = this.lines.filter((l) => l !== line);
            this.save();
        },
        clear() { this.lines = []; this.save(); },
        get count() { return this.lines.reduce((s, l) => s + l.qty, 0); },
        get subtotal() { return this.lines.reduce((s, l) => s + l.qty * l.price, 0); },
    });

    const dict = {
        en: {
            Home: 'Home', Menu: 'Menu', Orders: 'Orders', Checkout: 'Checkout',
            'Book Slot': 'Book Slot', History: 'History', Reviews: 'Reviews', Profile: 'Profile', 'Log out': 'Log out',
            'Table Tab': 'Table Tab', Track: 'Track', 'Search dishes…': 'Search dishes…', ADD: 'ADD', Cart: 'Cart', 'Not available': 'Not available',
            'View Cart →': 'View Cart →', 'Your Cart': 'Your Cart', Subtotal: 'Subtotal', Tax: 'Tax', 'Order Total': 'Order Total',
            'Place Order': 'Place Order', 'Sending to kitchen…': 'Sending to kitchen…', 'Add to Cart': 'Add to Cart', 'Pure Veg': 'Pure Veg',
            'Select Portion': 'Select Portion', 'Jain Preparation': 'Jain Preparation', 'No onion, no garlic': 'No onion, no garlic',
            'No dishes found.': 'No dishes found.', 'Any instructions for the kitchen?': 'Any instructions for the kitchen?',
            'Checkout & Bill': 'Checkout & Bill', 'Order more': '+ Order more', Discount: 'Discount', 'Promo / Coupon code': 'Promo / Coupon code',
            Apply: 'Apply', Remove: 'Remove', Total: 'Total', 'Download Bill PDF': 'Download Bill PDF',
            'How would you like to pay?': 'How would you like to pay?', 'Online Payment': 'Online Payment',
            'Cash at Table': 'Cash at Table', 'Pay at Counter': 'Pay at Counter',
            'Book Table Slot →': 'Book Table Slot →', 'Takeaway / Parcel →': 'Takeaway / Parcel →', 'Open Menu →': 'Open Menu →',
            'Table QR Codes': 'Table QR Codes',
            Starters: 'Starters', Mains: 'Mains', Drinks: 'Drinks', Beverages: 'Beverages', Desserts: 'Desserts', Breads: 'Breads', Rice: 'Rice',
        },
        gu: {
            Home: 'હોમ', Menu: 'મેનુ', Orders: 'ઓર્ડર', Checkout: 'બિલ',
            'Book Slot': 'સ્લોટ બુક', History: 'હિસ્ટ્રી', Reviews: 'રિવ્યુ', Profile: 'પ્રોફાઇલ', 'Log out': 'લૉગ આઉટ',
            'Table Tab': 'ટેબલ બિલ', Track: 'ટ્રેક', 'Search dishes…': 'વાનગી શોધો…', ADD: 'ઉમેરો', Cart: 'કાર્ટ', 'Not available': 'ઉપલબ્ધ નથી',
            'View Cart →': 'કાર્ટ જુઓ →', 'Your Cart': 'તમારું કાર્ટ', Subtotal: 'સબટોટલ', Tax: 'ટેક્સ', 'Order Total': 'કુલ રકમ',
            'Place Order': 'ઓર્ડર કરો', 'Sending to kitchen…': 'રસોડામાં મોકલાઈ રહ્યું છે…', 'Add to Cart': 'કાર્ટમાં ઉમેરો', 'Pure Veg': 'શુદ્ધ શાકાહારી',
            'Select Portion': 'પોર્શન પસંદ કરો', 'Jain Preparation': 'જૈન બનાવટ', 'No onion, no garlic': 'ડુંગળી-લસણ વગર',
            'No dishes found.': 'કોઈ વાનગી મળી નથી.', 'Any instructions for the kitchen?': 'રસોડા માટે કોઈ ખાસ સૂચના?',
            'Checkout & Bill': 'ચેકઆઉટ અને બિલ', 'Order more': '+ વધુ ઓર્ડર કરો', Discount: 'ડિસ્કાઉન્ટ', 'Promo / Coupon code': 'પ્રોમો / કૂપન કોડ',
            Apply: 'લાગુ કરો', Remove: 'દૂર કરો', Total: 'કુલ', 'Download Bill PDF': 'બિલ PDF ડાઉનલોડ કરો',
            'How would you like to pay?': 'તમે કેવી રીતે ચૂકવણી કરશો?', 'Online Payment': 'ઓનલાઈન પેમેન્ટ',
            'Cash at Table': 'ટેબલ પર રોકડ', 'Pay at Counter': 'કાઉન્ટર પર ચૂકવો',
            'Book Table Slot →': 'ટેબલ સ્લોટ બુક કરો →', 'Takeaway / Parcel →': 'ટેકઅવે / પાર્સલ →', 'Open Menu →': 'મેનુ ખોલો →',
            'Table QR Codes': 'ટેબલ QR કોડ્સ',
            Starters: 'સ્ટાર્ટર્સ', Mains: 'મેઇન કોર્સ', Drinks: 'પીણાં', Beverages: 'પીણાં', Desserts: 'મીઠાઈ', Breads: 'રોટલી / નાન', Rice: 'ભાત / બિરયાની',
        },
        hi: {
            Home: 'होम', Menu: 'मेनू', Orders: 'ऑर्डर', Checkout: 'बिल',
            'Book Slot': 'स्लॉट बुक', History: 'हिस्ट्री', Reviews: 'रिव्यू', Profile: 'प्रोफ़ाइल', 'Log out': 'लॉग आउट',
            'Table Tab': 'टेबल बिल', Track: 'ट्रैक', 'Search dishes…': 'डिश खोजें…', ADD: 'जोड़ें', Cart: 'कार्ट', 'Not available': 'उपलब्ध नहीं',
            'View Cart →': 'कार्ट देखें →', 'Your Cart': 'आपका कार्ट', Subtotal: 'सबटोटल', Tax: 'टैक्स', 'Order Total': 'कुल राशि',
            'Place Order': 'ऑर्डर करें', 'Sending to kitchen…': 'किचन में भेजा जा रहा है…', 'Add to Cart': 'कार्ट में जोड़ें', 'Pure Veg': 'शुद्ध शाकाहारी',
            'Select Portion': 'पोर्शन चुनें', 'Jain Preparation': 'जैन तैयारी', 'No onion, no garlic': 'बिना प्याज़-लहसुन',
            'No dishes found.': 'कोई डिश नहीं मिली।', 'Any instructions for the kitchen?': 'किचन के लिए कोई निर्देश?',
            'Checkout & Bill': 'चेकआउट और बिल', 'Order more': '+ और ऑर्डर करें', Discount: 'छूट', 'Promo / Coupon code': 'प्रोमो / कूपन कोड',
            Apply: 'लागू करें', Remove: 'हटाएं', Total: 'कुल', 'Download Bill PDF': 'बिल PDF डाउनलोड करें',
            'How would you like to pay?': 'आप भुगतान कैसे करना चाहेंगे?', 'Online Payment': 'ऑनलाइन पेमेंट',
            'Cash at Table': 'टेबल पर नकद', 'Pay at Counter': 'काउंटर पर भुगतान',
            'Book Table Slot →': 'टेबल स्लॉट बुक करें →', 'Takeaway / Parcel →': 'टेकअवे / पार्सल →', 'Open Menu →': 'मेनू खोलें →',
            'Table QR Codes': 'टेबल QR कोड',
            Starters: 'स्टार्टर्स', Mains: 'मेन कोर्स', Drinks: 'पेय', Beverages: 'पेय', Desserts: 'मिठाई', Breads: 'रोटी / नान', Rice: 'चावल / बिरयानी',
        },
    };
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
        t(key) {
            return dict[this.current]?.[key] || key;
        },
    });
});

window.Alpine = Alpine;

window.swalConfirm = (opts) => Alpine.store('confirm').ask(opts);
window.confirmForm = async (form, opts) => {
    if (!form) return;
    if (await window.swalConfirm(opts)) {
        form.submit();
    }
};

/**
 * Reusable table sorting (ASC/DESC) + column visibility persisted in localStorage.
 * Usage: x-data="smartTable('orders', [{key:'order',label:'Order'}, ...])"
 */
window.smartTable = (storageKey, columns = []) => ({
    cols: columns,
    hidden: [],
    sortCol: null,
    sortDir: 'asc',
    colMenu: false,
    init() {
        try {
            const saved = JSON.parse(localStorage.getItem('tbl_cols:' + storageKey));
            if (Array.isArray(saved)) this.hidden = saved;
        } catch {}
    },
    isVisible(key) {
        return !this.hidden.includes(key);
    },
    toggleCol(key) {
        if (this.hidden.includes(key)) {
            this.hidden = this.hidden.filter((k) => k !== key);
        } else {
            const visibleCount = this.cols.filter((c) => !this.hidden.includes(c.key)).length;
            if (visibleCount <= 1) return; // keep at least 1 column visible
            this.hidden.push(key);
        }
        localStorage.setItem('tbl_cols:' + storageKey, JSON.stringify(this.hidden));
    },
    resetCols() {
        this.hidden = [];
        localStorage.removeItem('tbl_cols:' + storageKey);
    },
    sortBy(colKey, colIndex) {
        if (this.sortCol === colKey) {
            this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            this.sortCol = colKey;
            this.sortDir = 'asc';
        }
        const tbody = this.$refs.tbody;
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr[data-row]'));
        if (!rows.length) return;
        const dir = this.sortDir === 'asc' ? 1 : -1;

        const parseVal = (cell) => {
            if (!cell) return '';
            const raw = (cell.dataset.sort ?? cell.textContent ?? '').trim();
            // Currency or plain number (e.g. "Rs 1,365.00", "#241", "42")
            const cleaned = raw.replace(/^(Rs\.?|₹|#)\s*/i, '').replace(/,/g, '');
            if (cleaned !== '' && !isNaN(cleaned) && isFinite(cleaned)) {
                return parseFloat(cleaned);
            }
            return raw.toLowerCase();
        };

        rows.sort((a, b) => {
            const va = parseVal(a.children[colIndex]);
            const vb = parseVal(b.children[colIndex]);
            if (typeof va === 'number' && typeof vb === 'number') {
                return (va - vb) * dir;
            }
            return String(va).localeCompare(String(vb), undefined, { numeric: true }) * dir;
        });
        rows.forEach((r) => tbody.appendChild(r));
    },
});

Alpine.start();
