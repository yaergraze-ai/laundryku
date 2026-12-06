/* Live Server-Side Price Calculator on Public Layanan Page */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('public-calculator-form');
    if (!form || !window.LaundryKu) return;

    const endpoint = form.dataset.endpoint;
    const serviceEl = form.querySelector('[name="service_id"]');
    const outletEl = form.querySelector('[name="outlet_id"]');
    const qtyEl = form.querySelector('[name="qty"]');
    const addonEls = () => Array.from(form.querySelectorAll('[name="addon_ids[]"]:checked')).map((c) => Number(c.value));

    const outQty = document.getElementById('calc-out-qty');
    const outSvc = document.getElementById('calc-out-service');
    const outAddons = document.getElementById('calc-out-addons');
    const outTotal = document.getElementById('calc-out-total');
    const outNote = document.getElementById('calc-out-note');

    let timer = null;
    const recalculate = async () => {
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
    document.querySelectorAll('[data-pick-service]').forEach((card) => {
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
