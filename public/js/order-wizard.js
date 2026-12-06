/* 4-Step Member Order Wizard with Live Server-Side Price & Slot Loading */
document.addEventListener('DOMContentLoaded', () => {
    const wizard = document.getElementById('member-order-wizard');
    if (!wizard || !window.LaundryKu) return;

    const previewUrl = wizard.dataset.previewUrl;
    const slotsUrl = wizard.dataset.slotsUrl;
    let currentStep = 1;

    const panels = [1, 2, 3, 4].map((n) => document.getElementById(`wizard-step-${n}`));
    const pills = Array.from(wizard.querySelectorAll('.neu-step-pill'));

    let isSwitchingOutlet = false;

    const showStep = (step) => {
        currentStep = step;
        panels.forEach((p, idx) => {
            if (p) p.classList.toggle('is-hidden', idx + 1 !== step);
        });
        pills.forEach((pill, idx) => {
            const n = idx + 1;
            pill.classList.toggle('is-active', n === step);
            pill.classList.toggle('is-done', n < step);
        });
        refreshPreview();
        window.dispatchEvent(new Event('resize'));
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    pills.forEach((pill, idx) => {
        pill.addEventListener('click', () => showStep(idx + 1));
    });

    wizard.querySelectorAll('[data-wizard-next]').forEach((btn) => {
        btn.addEventListener('click', () => showStep(Math.min(4, currentStep + 1)));
    });
    wizard.querySelectorAll('[data-wizard-prev]').forEach((btn) => {
        btn.addEventListener('click', () => showStep(Math.max(1, currentStep - 1)));
    });

    // Saved address selector auto-fills pickup coordinates and address fields
    const addressSelect = document.getElementById('wizard-saved-address');
    const addrText = document.getElementById('wizard-pickup-address');
    const addrNote = document.getElementById('wizard-pickup-note');
    const addrLat = document.getElementById('wizard-pickup-lat');
    const addrLng = document.getElementById('wizard-pickup-lng');

    if (addressSelect) {
        addressSelect.addEventListener('change', () => {
            const opt = addressSelect.options[addressSelect.selectedIndex];
            if (!opt || !opt.value) return;
            if (addrText) addrText.value = opt.dataset.address || '';
            if (addrNote) addrNote.value = opt.dataset.note || '';
            if (addrLat) addrLat.value = opt.dataset.lat || '';
            if (addrLng) addrLng.value = opt.dataset.lng || '';
            refreshPreview();
        });
    }

    document.addEventListener('laundryku:pin-updated', () => {
        if (!isSwitchingOutlet) refreshPreview();
    });

    // Reload wizard when outlet changes so services, addons, slots, and map stay synced
    const outletSelect = document.getElementById('wiz-outlet');
    outletSelect?.addEventListener('change', (e) => {
        isSwitchingOutlet = true;
        const url = new URL(window.location.href);
        url.searchParams.set('outlet_id', e.target.value);
        window.location.href = url.toString();
    });

    // Toggle pickup / return address & slot sections
    const syncMethodVisibility = () => {
        const pickupVal = wizard.querySelector('[name="pickup_method"]:checked')?.value || 'pickup_courier';
        const returnVal = wizard.querySelector('[name="return_method"]:checked')?.value || 'delivery_courier';
        const pickupSlotSec = document.getElementById('wizard-pickup-slot-section');
        const addrMapSec = document.getElementById('wizard-address-map-section');
        const selfDropMsg = document.getElementById('wizard-self-dropoff-msg');
        const deliveryDetail = document.getElementById('wizard-delivery-details');
        const needsCourierAddr = pickupVal === 'pickup_courier' || returnVal === 'delivery_courier';

        if (pickupSlotSec) pickupSlotSec.classList.toggle('is-hidden', pickupVal !== 'pickup_courier');
        if (addrMapSec) addrMapSec.classList.toggle('is-hidden', !needsCourierAddr);
        if (selfDropMsg) selfDropMsg.classList.toggle('is-hidden', needsCourierAddr);
        if (deliveryDetail) deliveryDetail.classList.toggle('is-hidden', returnVal !== 'delivery_courier');
    };

    // Load slots dynamically when outlet or date changes
    const loadSlots = async (type, dateVal, selectEl) => {
        const outletId = wizard.querySelector('[name="outlet_id"]')?.value || 1;
        if (!selectEl || !dateVal || !slotsUrl) return;
        try {
            const res = await fetch(`${slotsUrl}?outlet_id=${outletId}&type=${type}&date=${encodeURIComponent(dateVal)}`);
            const data = await res.json();
            selectEl.innerHTML = '';
            if (!data.slots || data.slots.length === 0) {
                selectEl.innerHTML = '<option value="">Tidak ada slot tersedia di tanggal ini</option>';
                return;
            }
            data.slots.forEach((s) => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.disabled = !s.available;
                opt.textContent = `${s.time_range} (Sisa ${s.remaining}/${s.quota})`;
                selectEl.appendChild(opt);
            });
        } catch {
            // Keep existing options
        }
    };

    const pickupDate = document.getElementById('wizard-pickup-date');
    const pickupSlot = document.getElementById('wizard-pickup-slot');
    const deliveryDate = document.getElementById('wizard-delivery-date');
    const deliverySlot = document.getElementById('wizard-delivery-slot');

    pickupDate?.addEventListener('change', () => loadSlots('pickup', pickupDate.value, pickupSlot));
    deliveryDate?.addEventListener('change', () => loadSlots('delivery', deliveryDate.value, deliverySlot));

    const refreshPreview = async () => {
        if (isSwitchingOutlet) return;
        syncMethodVisibility();
        const payload = {
            outlet_id: Number(wizard.querySelector('[name="outlet_id"]')?.value || 1),
            service_id: Number(wizard.querySelector('[name="service_id"]:checked')?.value || 0),
            estimated_qty: Number(wizard.querySelector('[name="estimated_qty"]')?.value || 3),
            addon_ids: Array.from(wizard.querySelectorAll('[name="addon_ids[]"]:checked')).map((c) => Number(c.value)),
            pickup_method: wizard.querySelector('[name="pickup_method"]:checked')?.value || 'pickup_courier',
            return_method: wizard.querySelector('[name="return_method"]:checked')?.value || 'delivery_courier',
            pickup_lat: addrLat?.value ? Number(addrLat.value) : null,
            pickup_lng: addrLng?.value ? Number(addrLng.value) : null,
            voucher_code: wizard.querySelector('[name="voucher_code"]')?.value || '',
            points_to_redeem: Number(wizard.querySelector('[name="points_to_redeem"]')?.value || 0),
        };

        try {
            const d = await window.LaundryKu.postJson(previewUrl, payload);
            const setText = (id, text) => {
                const el = document.getElementById(id);
                if (el) el.textContent = text;
            };
            setText('sum-service-label', `${d.service_name} (${d.billable_qty} ${d.unit})`);
            setText('sum-service-sub', window.LaundryKu.formatRupiah(d.subtotal_services));
            setText('sum-addons', window.LaundryKu.formatRupiah(d.subtotal_addons));
            setText('sum-shipping', window.LaundryKu.formatRupiah((d.pickup_fee || 0) + (d.delivery_fee || 0)));
            setText('sum-member-disc', '-' + window.LaundryKu.formatRupiah(d.member_discount_amount));
            setText('sum-auto-promo', '-' + window.LaundryKu.formatRupiah(d.auto_promo_amount));
            setText('sum-voucher', '-' + window.LaundryKu.formatRupiah(d.voucher_discount_amount));
            setText('sum-points', '-' + window.LaundryKu.formatRupiah(d.points_discount_amount));
            setText('sum-total', window.LaundryKu.formatRupiah(d.total_amount));

            const voucherMsg = document.getElementById('wizard-voucher-msg');
            if (voucherMsg) {
                voucherMsg.textContent = d.voucher_error || (d.voucher_discount_amount > 0 ? 'Voucher berhasil diterapkan!' : '');
                voucherMsg.className = d.voucher_error ? 'neu-error' : 'neu-hint text-sage';
            }

            const dpNotice = document.getElementById('wizard-dp-notice');
            if (dpNotice) dpNotice.classList.toggle('is-hidden', !d.dp_required);
        } catch {
            // Silent until user finishes inputs
        }
    };

    wizard.addEventListener('change', (e) => {
        if (e.target && e.target.id === 'wiz-outlet') return;
        refreshPreview();
    });
    wizard.querySelector('[name="estimated_qty"]')?.addEventListener('input', refreshPreview);
    wizard.querySelector('[name="points_to_redeem"]')?.addEventListener('input', refreshPreview);
    document.getElementById('wizard-apply-voucher')?.addEventListener('click', refreshPreview);

    refreshPreview();
});
