// One shopping list.
//
// Writing something down takes a word or a tap. The barcode, price, aisle and
// the rest are filled in later, from the item's drawer, and remembered by the
// server so the same word brings them back next time.
//
// All copy comes from the Blade side in `config.text`.
window.shoppingListApp = function (config) {
    const bigSteps = { g: 50, ml: 50, kg: 0.5, l: 0.5 };
    const digits = /^\d{8,14}$/;

    return {
        list: config.list,
        items: config.items,
        memory: config.memory,
        aisles: config.aisles,
        units: config.units,
        text: config.text,
        barcodeSkips: config.barcodeSkips, // names not to ask a barcode for

        entry: '',
        pendingBarcode: null, // scanned, unknown, waiting for a name
        busy: 0,
        suggestions: [],
        suggestionIndex: -1,
        suggestTimer: null,

        tab: 'popular',
        panelOpen: false,
        searchOpen: false,
        search: '',
        showOlder: false,

        editing: null,
        form: {},
        saving: false,
        manualBarcode: '',
        missingOpen: false,
        scanTarget: null, // the item a scan belongs to; null adds to the list
        linking: false,

        toast: null,
        toastTimer: null,
        quantityTimers: {},
        changes: 0, // how many edits were made here, to spot a stale refresh
        inFlight: 0,
        refreshing: false,

        init() {
            this.onBarcode = (e) => this.handleBarcode(e.detail.code);
            window.addEventListener('barcode-detected', this.onBarcode);

            // From the "+": the cursor is already where one writes.
            this.onHash = () => { if (location.hash === '#add') this.$nextTick(() => this.$refs.entry.focus()); };
            window.addEventListener('hashchange', this.onHash);
            this.onHash();

            // Someone else may be filling or ticking the same list.
            this.onReturn = () => { if (!document.hidden) this.refresh(); };
            document.addEventListener('visibilitychange', this.onReturn);
            if (config.together) this.refreshTimer = setInterval(this.onReturn, 8000);
        },
        destroy() {
            document.removeEventListener('visibilitychange', this.onReturn);
            clearInterval(this.refreshTimer);
            window.removeEventListener('hashchange', this.onHash);
            window.removeEventListener('barcode-detected', this.onBarcode);
        },

        // ── Server ─────────────────────────────────────────────────────────
        async request(method, path = '', body = undefined) {
            if (method === 'GET') return this.send(method, path);
            this.changes++;
            this.inFlight++;
            try {
                return await this.send(method, path, body);
            } finally {
                this.changes++;
                this.inFlight--;
            }
        },
        async send(method, path, body = undefined) {
            const res = await fetch(`/api/shopping-lists/${this.list.id}${path}`, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: body === undefined ? undefined : JSON.stringify(body),
            });
            const data = res.status === 204 ? null : await res.json().catch(() => null);
            if (!res.ok) throw Object.assign(new Error(data?.message || ''), { status: res.status });
            return data;
        },

        /** Pick up what others did, unless something here is still on its way. */
        async refresh() {
            if (this.refreshing || this.inFlight || Object.keys(this.quantityTimers).length) return;
            this.refreshing = true;
            const before = this.changes;
            try {
                const { items, is_shared, barcode_skips } = await this.request('GET');
                if (before !== this.changes) return;

                const had = new Map(this.items.map((i) => [i.id, i]));
                items.forEach((i) => {
                    const old = had.get(i.id);
                    i.fresh = !i.checked && (!old || old.checked);
                });
                this.items = items;
                this.barcodeSkips = barcode_skips;
                this.list.is_shared = is_shared;
                setTimeout(() => this.items.forEach((i) => { i.fresh = false; }), 2500);
            } catch (e) {
                // Deleted, or no longer shared with us.
                if ([403, 404].includes(e.status)) {
                    this.destroy();
                    this.flash(this.text.gone, true);
                    setTimeout(() => { window.location = config.home; }, 1800);
                }
            } finally {
                this.refreshing = false;
            }
        },

        /** Put the server's version of an item in place of ours. */
        store(item) {
            const i = this.items.findIndex((x) => x.id === item.id);
            if (i === -1) this.items.push(item);
            else this.items[i] = item;
            return this.items[i === -1 ? this.items.length - 1 : i];
        },

        /** `undo` puts a button on the message, and leaves it up for longer. */
        flash(msg, isError = false, undo = null) {
            clearTimeout(this.toastTimer);
            this.toast = { msg, isError, undo };
            this.toastTimer = setTimeout(() => { this.toast = null; }, undo ? 7000 : 2800);
        },

        // ── What is on the list ────────────────────────────────────────────
        plain(value) {
            return value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
        },
        get visible() {
            const q = this.plain(this.search.trim());
            return q ? this.items.filter((i) => this.plain(i.name).includes(q)) : this.items;
        },
        /** Still to buy, by aisle, in the order the shop is walked. */
        get groups() {
            const pending = this.visible.filter((i) => !i.checked);
            return this.aisles
                .map((aisle) => ({ ...aisle, items: pending.filter((i) => i.aisle === aisle.key) }))
                .filter((group) => group.items.length);
        },
        get inCart() { return this.visible.filter((i) => i.checked && i.in_round); },
        get older() { return this.visible.filter((i) => i.checked && !i.in_round); },
        get pendingCount() { return this.items.filter((i) => !i.checked).length; },
        get cartCount() { return this.items.filter((i) => i.checked && i.in_round).length; },
        /** How far along this trip is; ticks from earlier trips don't count. */
        get progress() {
            const all = this.pendingCount + this.cartCount;
            return all ? this.cartCount / all : 0;
        },
        get estimate() {
            return this.items
                .filter((i) => (!i.checked || i.in_round) && i.price !== null)
                .reduce((sum, i) => sum + i.price * i.quantity, 0);
        },
        /** Loose fruit and vegetables have no barcode worth asking for. */
        lacksBarcode(item) {
            return !item.has_barcode && item.aisle !== 'produce' && !this.barcodeSkips.includes(item.key);
        },
        get missing() {
            return this.items.filter((i) => this.lacksBarcode(i) && (!i.checked || i.in_round));
        },

        money(value) {
            return `${window.formatAmount(value)}\u00a0${config.currency}`;
        },
        amount(item) { return `${(+item.quantity).toLocaleString(document.documentElement.lang)} ${this.units[item.unit] || item.unit}`; },
        /** Whose doing a line is, when it was someone else's. */
        who(item) {
            const id = item.checked ? item.checked_by : item.added_by;
            return id && id !== config.me ? config.people[id] || '' : '';
        },
        subline(item) {
            return [
                this.who(item),
                item.price !== null ? this.money(item.price * item.quantity) : null,
                item.note,
                item.product?.brand,
            ].filter(Boolean).join(' · ');
        },
        grade(item) {
            const g = (item?.product?.nutri_score || '').toLowerCase();
            return ['a', 'b', 'c', 'd', 'e'].includes(g) ? g : null;
        },
        gradeClass(item) {
            return {
                a: 'bg-[#038141] text-white',
                b: 'bg-[#85bb2f] text-slate-900',
                c: 'bg-[#fecb02] text-slate-900',
                d: 'bg-[#ee8100] text-slate-900',
                e: 'bg-[#e63e11] text-white',
            }[this.grade(item)] || '';
        },

        // ── Adding ─────────────────────────────────────────────────────────
        async add() {
            const picked = this.suggestions[this.suggestionIndex];
            if (picked) return this.addSuggestion(picked);

            const text = this.entry.trim();
            if (!text) return;

            // A USB scanner, or someone reading the digits off the box.
            if (digits.test(text) && !this.pendingBarcode) {
                this.clearEntry();
                return this.addBarcode(text);
            }

            const barcode = this.pendingBarcode;
            this.clearEntry();
            if (!await this.quick({ text, ...(barcode ? { barcode } : {}) })) {
                // Give the words back rather than lose them.
                this.entry = this.entry || text;
                this.pendingBarcode = barcode;
            }
        },
        addSuggestion(p) {
            const quantity = parseFloat((this.entry.match(/^\s*(\d+(?:[.,]\d+)?)/)?.[1] || '').replace(',', '.'));
            this.clearEntry();
            return this.quick({
                product_id: p.id, text: p.name,
                ...(quantity >= 0.1 ? { quantity } : {}),
            });
        },
        clearEntry() {
            this.entry = '';
            this.pendingBarcode = null;
            this.dismissSuggestions();
            this.$refs.entry?.focus();
        },

        async quick(payload) {
            this.busy++;
            try {
                const { items } = await this.request('POST', '/quick', payload);
                items.forEach(({ item }) => { this.store(item).fresh = true; });
                setTimeout(() => items.forEach(({ item }) => {
                    const mine = this.items.find((i) => i.id === item.id);
                    if (mine) mine.fresh = false;
                }), 1600);

                const added = items.filter((r) => r.status !== 'there').length;
                if (!added) this.flash(this.text.alreadyThere);
                else if (added > 1) this.flash(this.text.addedMany.replace(':count', added));
                return true;
            } catch (e) {
                if (e.status === 404 && payload.barcode) {
                    this.pendingBarcode = payload.barcode;
                    this.$nextTick(() => this.$refs.entry?.focus());
                    this.flash(e.message);
                } else {
                    this.flash(this.text.failed, true);
                }
                return false;
            } finally {
                this.busy--;
            }
        },
        addBarcode(barcode) { return this.quick({ barcode }); },

        suggest() {
            clearTimeout(this.suggestTimer);
            this.suggestionIndex = -1;
            const term = this.entry.trim().replace(/^\d+([.,]\d+)?\s*[x×]?\s+/i, '');
            // Several things at once are being typed; there is no one match.
            if (term.length < 2 || /[,;]/.test(term) || digits.test(term) || this.pendingBarcode) {
                this.suggestions = [];
                return;
            }
            const asked = this.entry;
            this.suggestTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`/api/products/suggest?q=${encodeURIComponent(term)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const found = res.ok ? await res.json() : [];
                    // Typed on, or already added, while this was on its way.
                    if (asked === this.entry) this.suggestions = found;
                } catch { this.suggestions = []; }
            }, 150);
        },
        moveSuggestion(step) {
            const n = this.suggestions.length;
            if (n) this.suggestionIndex = ((this.suggestionIndex + 1 + step + n + 1) % (n + 1)) - 1;
        },
        dismissSuggestions() {
            clearTimeout(this.suggestTimer);
            this.suggestions = [];
            this.suggestionIndex = -1;
        },

        // ── Picking from memory ────────────────────────────────────────────
        /** What is running out leads; it is not repeated underneath. */
        get choices() {
            const due = this.tab === 'popular' ? this.memory.due : [];
            const seen = new Set(due.map((c) => c.key));
            return [
                { key: 'due', title: this.text.due, items: due },
                { key: this.tab, title: '', items: this.memory[this.tab].filter((c) => !seen.has(c.key)) },
            ].filter((section) => section.items.length);
        },
        /** For phones: what is running out, then what is bought most. */
        get chips() {
            const seen = new Set();
            return [...this.memory.due, ...this.memory.popular]
                .filter((c) => !seen.has(c.key) && seen.add(c.key))
                .filter((c) => !this.pendingFor(c))
                .slice(0, 14);
        },
        pendingFor(choice) {
            return this.items.find((i) => !i.checked
                && ((choice.product_id && i.product_id === choice.product_id) || i.key === choice.key));
        },
        choose(choice) {
            if (this.pendingFor(choice)) return;
            return this.quick({
                text: choice.name, ...(choice.product_id ? { product_id: choice.product_id } : {}),
            });
        },

        // ── Changing ───────────────────────────────────────────────────────
        async toggle(item) {
            const before = { checked: item.checked, in_round: item.in_round };
            item.checked = !item.checked;
            item.in_round = item.checked;
            if (item.checked && navigator.vibrate) navigator.vibrate(12);
            try {
                const saved = await this.request('PATCH', `/items/${item.id}/toggle`, { checked: item.checked });
                const mine = this.items.find((i) => i.id === item.id);
                // Tapped again meanwhile: the later answer is the one to keep.
                if (mine && mine.checked === saved.checked) this.store(saved);
            } catch {
                Object.assign(item, before);
                this.flash(this.text.failed, true);
            }
        },
        step(item, direction) {
            const by = bigSteps[item.unit] || 1;
            const next = Math.round((+item.quantity + direction * by) * 100) / 100;
            if (next < 0.1) return;
            item.quantity = next;
            this.changes++;
            // One request for a burst of taps. Until it leaves, a refresh would
            // bring the old number back.
            this.cancelStep(item.id);
            this.quantityTimers[item.id] = setTimeout(() => {
                delete this.quantityTimers[item.id];
                this.request('PUT', `/items/${item.id}`, { quantity: item.quantity })
                    .catch(() => this.flash(this.text.failed, true));
            }, 350);
        },
        cancelStep(id) {
            clearTimeout(this.quantityTimers[id]);
            delete this.quantityTimers[id];
        },
        async remove(item) {
            const i = this.items.indexOf(item);
            this.items = this.items.filter((x) => x.id !== item.id);
            if (this.editing?.id === item.id) this.editing = null;
            try {
                await this.request('DELETE', `/items/${item.id}`);
            } catch {
                this.items.splice(i, 0, item);
                this.flash(this.text.failed, true);
            }
        },
        async toggleShared() {
            const is_shared = !this.list.is_shared;
            try {
                await this.request('PUT', '', { is_shared });
                this.list.is_shared = is_shared;
                this.flash(is_shared ? this.text.sharedOn : this.text.sharedOff);
            } catch { this.flash(this.text.failed, true); }
        },
        async clearBought() {
            if (!(await window.askConfirm(this.text.clearConfirm))) return;
            try {
                await this.request('DELETE', '/checked');
                this.items = this.items.filter((i) => !i.checked);
            } catch { this.flash(this.text.failed, true); }
        },

        // ── The drawer ─────────────────────────────────────────────────────
        edit(item) {
            this.editing = item;
            this.manualBarcode = '';
            this.form = {
                name: item.name, quantity: +item.quantity, unit: item.unit,
                price: item.price === null ? '' : +item.price,
                note: item.note || '', aisle: item.aisle,
            };
        },
        async save() {
            const id = this.editing.id;
            this.saving = true;
            this.cancelStep(id);
            try {
                this.store(await this.request('PUT', `/items/${id}`, {
                    ...this.form,
                    price: this.form.price === '' ? null : this.form.price,
                }));
                this.editing = null;
            } catch (e) {
                this.flash(e.status === 422 && e.message ? e.message : this.text.failed, true);
            }
            this.saving = false;
        },

        // ── Barcodes ───────────────────────────────────────────────────────
        get hasCamera() { return !!navigator.mediaDevices?.getUserMedia; },
        scan(item = null) {
            this.scanTarget = item?.id ?? null;
            window.dispatchEvent(new CustomEvent('open-barcode-scanner'));
        },
        handleBarcode(code) {
            const item = this.items.find((i) => i.id === this.scanTarget);
            this.scanTarget = null;
            return item ? this.link(item, code) : this.addBarcode(code);
        },
        async link(item, code) {
            const barcode = String(code).trim();
            if (!barcode || this.linking) return;
            this.linking = true;
            try {
                const { item: saved, known } = await this.request('PUT', `/items/${item.id}/barcode`, { barcode });
                this.afterLink(saved);
                this.flash(known ? this.text.barcodeSaved : this.text.barcodeSavedUnknown);
            } catch (e) {
                this.flash(e.status === 422 && e.message ? e.message : this.text.failed, true);
            }
            this.linking = false;
        },
        /** Not worth a barcode: don't ask for these again, on any list. */
        async skipBarcodes(items, skip = true) {
            const before = this.barcodeSkips;
            const keys = items.map((i) => i.key);
            this.barcodeSkips = skip ? [...before, ...keys] : before.filter((k) => !keys.includes(k));
            if (!this.missing.length) this.missingOpen = false;
            this.toast = null;
            try {
                const { barcode_skips } = await this.request('PUT', '/barcode-skips', { items: items.map((i) => i.id), skip });
                this.barcodeSkips = barcode_skips;
                if (skip) this.flash(this.text.barcodeSkipped, false, () => this.skipBarcodes(items, false));
            } catch {
                this.barcodeSkips = before;
                this.flash(this.text.failed, true);
            }
        },
        async unlink(item) {
            this.linking = true;
            try {
                this.afterLink((await this.request('DELETE', `/items/${item.id}/barcode`)).item);
            } catch { this.flash(this.text.failed, true); }
            this.linking = false;
        },
        /** Show the new product; what is half-typed in the drawer stays. */
        afterLink(saved) {
            const mine = this.store(saved);
            this.manualBarcode = '';
            if (this.editing?.id === saved.id) {
                if (this.form.aisle === this.editing.aisle) this.form.aisle = saved.aisle;
                this.editing = mine;
            }
        },
    };
};
