import './bootstrap';

window.bestariManuscriptInspector = function (chunksScriptId, activeSection) {
    return {
        chunks: {},
        activeSection,
        searchQuery: '',
        activeQuote: '',
        init() {
            const el = document.getElementById(chunksScriptId);
            if (!el) {
                this.chunks = {};
                return;
            }
            try {
                this.chunks = JSON.parse(el.textContent || '{}');
            } catch (e) {
                this.chunks = {};
            }
        },
        escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },
        escapeRegExp(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        },
        renderedText() {
            const raw = (this.chunks[this.activeSection]?.text) || '';
            if (!raw) return '';
            let html = this.escapeHtml(raw);
            const term = (this.activeQuote || this.searchQuery || '').trim();
            if (term.length >= 3) {
                const escapedTerm = this.escapeHtml(term);
                const pattern = this.escapeRegExp(escapedTerm).replace(/\s+/g, '\\s+');
                try {
                    const regex = new RegExp('(' + pattern + ')', 'gi');
                    html = html.replace(regex, '<mark class="bestari-highlight" data-active-mark="true">$1</mark>');
                } catch (e) {}
            }
            return html.replace(/\n\n/g, '<br><br>').replace(/\n/g, '<br>');
        },
        applyQuote(section, quote) {
            if (section && this.chunks[section]) {
                this.activeSection = section;
            }
            this.activeQuote = quote || '';
            this.searchQuery = '';
            this.$nextTick(() => {
                const container = this.$refs.manuscriptBody;
                const mark = container ? container.querySelector('[data-active-mark]') : null;
                if (mark) {
                    mark.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },
    };
};

window.bestariSnapCheckout = function (snapJsUrl, clientKey, wire) {
    return {
        loadSnapScript() {
            if (typeof window.snap !== 'undefined') {
                return Promise.resolve();
            }
            if (window.__bestariSnapPromise) {
                return window.__bestariSnapPromise;
            }
            window.__bestariSnapPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = snapJsUrl;
                script.setAttribute('data-client-key', clientKey);
                script.async = true;
                script.onload = () => resolve();
                script.onerror = () => reject(new Error('Gagal memuat Midtrans Snap.js'));
                document.head.appendChild(script);
            });
            return window.__bestariSnapPromise;
        },
        openSnap(snapToken, orderId) {
            this.loadSnapScript()
                .then(() => {
                    if (typeof window.snap !== 'undefined') {
                        window.snap.pay(snapToken, {
                            onSuccess: () => wire.recordSnapOutcome('success', orderId),
                            onPending: () => wire.recordSnapOutcome('pending', orderId),
                            onError: () => wire.recordSnapOutcome('error', orderId),
                            onClose: () => wire.recordSnapOutcome('closed', orderId),
                        });
                    } else {
                        wire.recordSnapOutcome('pending', orderId);
                    }
                })
                .catch(() => wire.recordSnapOutcome('error', orderId));
        },
    };
};
