/* Walk-In Member Search & Instant Total Preview */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('walkin-form');
    if (!form || !window.LaundryKu) return;

    const searchInput = document.getElementById('walkin-member-search');
    const resultsWrap = document.getElementById('walkin-member-results');
    const memberIdInput = document.getElementById('walkin-member-id');
    const nameInput = document.getElementById('walkin-cust-name');
    const phoneInput = document.getElementById('walkin-cust-phone');

    let timer = null;
    searchInput?.addEventListener('input', () => {
        clearTimeout(timer);
        const q = searchInput.value.trim();
        if (q.length < 2) {
            if (resultsWrap) resultsWrap.innerHTML = '';
            return;
        }
        timer = setTimeout(async () => {
            try {
                const res = await fetch(`${form.dataset.searchUrl}?q=${encodeURIComponent(q)}`);
                const data = await res.json();
                if (!resultsWrap) return;
                resultsWrap.innerHTML = '';
                (data.members || []).forEach((m) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'neu-btn neu-btn-ghost neu-btn-sm';
                    btn.textContent = `${m.name} (${m.phone}) · ${m.level}`;
                    btn.addEventListener('click', () => {
                        if (memberIdInput) memberIdInput.value = m.id;
                        if (nameInput) nameInput.value = m.name;
                        if (phoneInput) phoneInput.value = m.phone || '';
                        resultsWrap.innerHTML = '';
                    });
                    resultsWrap.appendChild(btn);
                });
            } catch {
                // ignore
            }
        }, 200);
    });

    const svcEl = document.getElementById('walkin-service');
    const wtEl = document.getElementById('walkin-weight');
    const discEl = document.getElementById('walkin-manual-disc');

    const updateSummary = () => {
        const retMethod = form.querySelector('[name="return_method"]:checked')?.value || 'self_pickup';
        const deliveryBox = document.getElementById('walkin-delivery-fields');
        if (deliveryBox) deliveryBox.classList.toggle('is-hidden', retMethod !== 'delivery_courier');

        const opt = svcEl?.options[svcEl.selectedIndex];
        const price = Number(opt?.dataset.price || 0);
        const min = Number(opt?.dataset.min || 1);
        const unit = opt?.dataset.unit || 'kg';
        const rawQty = Math.max(min, Number(wtEl?.value || min));
        const qty = unit === 'kg' ? Math.ceil(rawQty * 2) / 2 : Math.ceil(rawQty);
        const sub = qty * price;

        let addonTotal = 0;
        form.querySelectorAll('[name="addon_ids[]"]:checked').forEach((chk) => {
            const p = Number(chk.dataset.price || 0);
            addonTotal += chk.dataset.type === 'per_kg' ? p * qty : p;
        });

        const manualDisc = Math.max(0, Number(discEl?.value || 0));
        const total = Math.max(0, sub + addonTotal - manualDisc);

        document.getElementById('wi-sum-label').textContent = `${qty} ${unit} x ${window.LaundryKu.formatRupiah(price)}`;
        document.getElementById('wi-sum-sub').textContent = window.LaundryKu.formatRupiah(sub);
        document.getElementById('wi-sum-addon').textContent = window.LaundryKu.formatRupiah(addonTotal);
        document.getElementById('wi-sum-disc').textContent = '-' + window.LaundryKu.formatRupiah(manualDisc);
        document.getElementById('wi-sum-total').textContent = window.LaundryKu.formatRupiah(total);
    };

    form.addEventListener('change', updateSummary);
    form.addEventListener('input', updateSummary);
    updateSummary();
});
