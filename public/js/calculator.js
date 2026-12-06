/* Live Server-Side Price Calculator on Public Layanan Page with Strict Service Gate */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('public-calculator-form');
    if (!form || !window.LaundryKu) return;

    const endpoint = form.dataset.endpoint;
    const serviceEl = form.querySelector('[name="service_id"]');
    const outletEl = form.querySelector('[name="outlet_id"]');
    const qtyEl = form.querySelector('[name="qty"]');
    const orderBtn = document.getElementById('calc-order-btn');
    const serviceCards = Array.from(document.querySelectorAll('[data-pick-service]'));
    const addonEls = () => Array.from(form.querySelectorAll('[name="addon_ids[]"]:checked')).map((c) => Number(c.value));

    const outQty = document.getElementById('calc-out-qty');
    const outSvc = document.getElementById('calc-out-service');
    const outAddons = document.getElementById('calc-out-addons');
    const outTotal = document.getElementById('calc-out-total');
    const outNote = document.getElementById('calc-out-note');

    const syncOrderGate = () => {
        const svcId = (serviceEl?.value || '').trim();
        const hasService = svcId !== '' && Number(svcId) > 0;

        serviceCards.forEach((card) => {
            card.classList.toggle('is-selected', hasService && card.dataset.pickService === svcId);
        });

        if (orderBtn) {
            orderBtn.classList.toggle('is-disabled', !hasService);
            orderBtn.setAttribute('aria-disabled', hasService ? 'false' : 'true');
            const baseUrl = orderBtn.dataset.baseUrl || orderBtn.getAttribute('href') || '#';
            if (hasService) {
                const url = new URL(baseUrl, window.location.origin);
                url.searchParams.set('service_id', svcId);
                orderBtn.setAttribute('href', url.toString());
            } else {
                orderBtn.setAttribute('href', baseUrl);
            }
        }

        return hasService;
    };

    orderBtn?.addEventListener('click', (e) => {
        if (!syncOrderGate()) {
            e.preventDefault();
            if (outNote) outNote.textContent = 'Pilih salah satu layanan di daftar terlebih dahulu sebelum memesan.';
            serviceEl?.focus();
        }
    });

    let timer = null;
    const recalculate = async () => {
        const hasService = syncOrderGate();
        if (!hasService) {
            if (outQty) outQty.textContent = '-';
            if (outSvc) outSvc.textContent = '-';
            if (outAddons) outAddons.textContent = 'Rp0';
            if (outTotal) outTotal.textContent = '-';
            if (outNote) outNote.textContent = 'Pilih salah satu layanan di daftar untuk menghitung estimasi dan melanjutkan pemesanan.';
            return;
        }

        try {
            const res = await window.LaundryKu.postJson(endpoint, {
                outlet_id: Number(outletEl?.value || 1),
                service_id: Number(serviceEl?.value || 0),
                qty: Number(qtyEl?.value || 3),
                addon_ids: addonEls(),
            });
            if (outQty) outQty.textContent = `${res.billable_qty} ${res.unit}`;
            if (outSvc) outSvc.textContent = window.LaundryKu.formatRupiah(res.subtotal_services);
            if (outAddons) outAddons.textContent = window.LaundryKu.formatRupiah(res.subtotal_addons);
            if (outTotal) outTotal.textContent = window.LaundryKu.formatRupiah(res.total_amount);
            if (outNote) outNote.textContent = res.note || '';
        } catch (err) {
            if (outNote) outNote.textContent = err.message;
        }
    };

    const debounced = () => {
        clearTimeout(timer);
        timer = setTimeout(recalculate, 180);
    };

    form.addEventListener('change', debounced);
    form.addEventListener('input', debounced);

    // Click service card to pre-select in calculator
    serviceCards.forEach((card) => {
        card.addEventListener('click', () => {
            if (serviceEl) {
                serviceEl.value = card.dataset.pickService;
                recalculate();
                form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    recalculate();
});
