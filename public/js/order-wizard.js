/* 4-Step Member Order Wizard with Strict Step Validation, Shopee Address Cards & Server-Side Price Preview */
document.addEventListener('DOMContentLoaded', () => {
    const wizard = document.getElementById('member-order-wizard');
    if (!wizard || !window.LaundryKu) return;

    const previewUrl = wizard.dataset.previewUrl;
    const slotsUrl = wizard.dataset.slotsUrl;
    let currentStep = 1;
    let isSwitchingOutlet = false;
    let shippingWithinRadius = true;

    const panels = [1, 2, 3, 4].map((n) => document.getElementById(`wizard-step-${n}`));
    const pills = Array.from(wizard.querySelectorAll('.neu-step-pill'));
    const step1NextBtn = panels[0]?.querySelector('[data-wizard-next]');
    const step2NextBtn = panels[1]?.querySelector('[data-wizard-next]');
    const submitBtn = wizard.querySelector('[data-wizard-submit]');
    const step1Hint = document.getElementById('wizard-step1-hint');
    const step2Hint = document.getElementById('wizard-step2-hint');

    const addrCards = Array.from(document.querySelectorAll('[data-addr-card]'));
    const addrText = document.getElementById('wizard-pickup-address');
    const addrNote = document.getElementById('wizard-pickup-note');
    const addrLat = document.getElementById('wizard-pickup-lat');
    const addrLng = document.getElementById('wizard-pickup-lng');
    const wizardMapEl = document.getElementById('wizard-map-picker');
    const applyWizardPinBtn = document.querySelector('[data-apply-wizard-pin]');
    const pickupSlot = document.getElementById('wizard-pickup-slot');
    const pickupDate = document.getElementById('wizard-pickup-date');
    const deliveryDate = document.getElementById('wizard-delivery-date');
    const deliverySlot = document.getElementById('wizard-delivery-slot');

    let latestPinAddress = '';

    const setDisabledState = (el, isDisabled) => {
        if (!el) return;
        el.disabled = isDisabled;
        el.classList.toggle('is-disabled', isDisabled);
        el.setAttribute('aria-disabled', isDisabled ? 'true' : 'false');
    };

    const getStep1Check = () => {
        const svcId = Number(wizard.querySelector('[name="service_id"]:checked')?.value || 0);
        const qty = Number(wizard.querySelector('[name="estimated_qty"]')?.value || 0);
        if (!svcId) {
            return { ok: false, reason: 'Pilih salah satu layanan terlebih dahulu untuk melanjutkan.' };
        }
        if (!Number.isFinite(qty) || qty < 0.5) {
            return { ok: false, reason: 'Masukkan perkiraan berat / jumlah minimal 0.5.' };
        }
        return { ok: true, reason: '' };
    };

    const getStep2Check = () => {
        const pickupVal = wizard.querySelector('[name="pickup_method"]:checked')?.value || 'pickup_courier';
        const returnVal = wizard.querySelector('[name="return_method"]:checked')?.value || 'delivery_courier';
        const needsCourierAddr = pickupVal === 'pickup_courier' || returnVal === 'delivery_courier';

        if (!needsCourierAddr) {
            return { ok: true, reason: '' };
        }
        if (pickupVal === 'pickup_courier' && (!pickupSlot?.value || pickupSlot.value === '')) {
            return { ok: false, reason: 'Pilih slot waktu penjemputan yang masih tersedia.' };
        }
        if (!addrText || addrText.value.trim().length < 5) {
            return { ok: false, reason: 'Isi atau pilih alamat penjemputan minimal 5 karakter.' };
        }
        const latNum = Number(addrLat?.value);
        const lngNum = Number(addrLng?.value);
        if (!Number.isFinite(latNum) || !Number.isFinite(lngNum)) {
            return { ok: false, reason: 'Tentukan pinpoint lokasi penjemputan pada peta.' };
        }
        if (!shippingWithinRadius) {
            return { ok: false, reason: 'Lokasi pin berada di luar jangkauan radius layanan outlet.' };
        }
        return { ok: true, reason: '' };
    };

    const canAccessStep = (targetStep) => {
        if (targetStep <= 1) return true;
        if (!getStep1Check().ok) return false;
        if (targetStep === 2) return true;
        return getStep2Check().ok;
    };

    const syncWizardGates = () => {
        const s1 = getStep1Check();
        const s2 = getStep2Check();
        const hasPayment = Boolean(wizard.querySelector('[name="payment_method"]:checked')?.value);

        setDisabledState(step1NextBtn, !s1.ok);
        setDisabledState(step2NextBtn, !s2.ok);
        setDisabledState(submitBtn, !(s1.ok && s2.ok && hasPayment));

        if (step1Hint) {
            step1Hint.textContent = s1.ok ? 'Layanan siap. Lanjutkan memilih jadwal penjemputan.' : s1.reason;
            step1Hint.className = s1.ok ? 'neu-hint text-sage' : 'neu-hint text-terracotta';
        }
        if (step2Hint) {
            step2Hint.textContent = s2.ok ? '' : s2.reason;
            step2Hint.className = s2.ok ? 'neu-hint' : 'neu-error';
        }

        pills.forEach((pill, idx) => {
            const stepNum = idx + 1;
            const unlocked = canAccessStep(stepNum);
            setDisabledState(pill, !unlocked);
            pill.classList.toggle('is-active', stepNum === currentStep);
            pill.classList.toggle('is-done', unlocked && stepNum < currentStep);
        });
    };

    const showStep = (step) => {
        if (!canAccessStep(step)) {
            syncWizardGates();
            return;
        }
        currentStep = step;
        panels.forEach((p, idx) => {
            if (p) p.classList.toggle('is-hidden', idx + 1 !== step);
        });
        syncWizardGates();
        refreshPreview();
        window.dispatchEvent(new Event('resize'));
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    pills.forEach((pill, idx) => {
        pill.addEventListener('click', () => showStep(idx + 1));
    });

    wizard.querySelectorAll('[data-wizard-next]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextStep = Math.min(4, currentStep + 1);
            if (canAccessStep(nextStep)) showStep(nextStep);
        });
    });

    wizard.querySelectorAll('[data-wizard-prev]').forEach((btn) => {
        btn.addEventListener('click', () => showStep(Math.max(1, currentStep - 1)));
    });

    wizard.addEventListener('submit', (e) => {
        const s1 = getStep1Check();
        const s2 = getStep2Check();
        const hasPayment = Boolean(wizard.querySelector('[name="payment_method"]:checked')?.value);
        if (!s1.ok) {
            e.preventDefault();
            showStep(1);
            return;
        }
        if (!s2.ok) {
            e.preventDefault();
            showStep(2);
            return;
        }
        if (!hasPayment) {
            e.preventDefault();
            showStep(4);
        }
    });

    // Shopee-style saved address card selection
    const selectAddrCard = (card) => {
        addrCards.forEach((c) => c.classList.toggle('is-selected', c === card));
        if (!card) return;
        const val = card.dataset.addrCard;
        if (val === 'custom') {
            if (addrText && !addrText.value.trim()) addrText.focus();
            syncWizardGates();
            return;
        }
        if (addrText) addrText.value = card.dataset.address || '';
        if (addrNote) addrNote.value = card.dataset.note || '';
        const lat = parseFloat(card.dataset.lat || '');
        const lng = parseFloat(card.dataset.lng || '');
        if (addrLat && Number.isFinite(lat)) addrLat.value = lat;
        if (addrLng && Number.isFinite(lng)) addrLng.value = lng;

        if (wizardMapEl?._laundryMap && Number.isFinite(lat) && Number.isFinite(lng)) {
            wizardMapEl._laundryMap.setLocation(lat, lng, { zoom: 16, skipReverse: true });
        }
        syncWizardGates();
        refreshPreview();
    };

    addrCards.forEach((card) => {
        card.addEventListener('click', () => selectAddrCard(card));
    });

    document.addEventListener('laundryku:pin-updated', (e) => {
        if (e.detail?.shipping && typeof e.detail.shipping.within_radius === 'boolean') {
            shippingWithinRadius = e.detail.shipping.within_radius;
        }
        syncWizardGates();
        if (!isSwitchingOutlet) refreshPreview();
    });

    document.addEventListener('laundryku:address-detected', (e) => {
        const d = e.detail;
        if (!d || d.container !== wizardMapEl) return;
        latestPinAddress = d.label || '';
        const isCustomActive = document.querySelector('[data-addr-card="custom"]')?.classList.contains('is-selected');
        if (addrText && (d.fromSearch || (!addrText.value.trim() && isCustomActive))) {
            addrText.value = latestPinAddress;
            syncWizardGates();
        }
    });

    applyWizardPinBtn?.addEventListener('click', () => {
        if (addrText && latestPinAddress) {
            addrText.value = latestPinAddress;
            const customCard = document.querySelector('[data-addr-card="custom"]');
            if (customCard) {
                addrCards.forEach((c) => c.classList.toggle('is-selected', c === customCard));
            }
            syncWizardGates();
        }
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
                syncWizardGates();
                return;
            }
            data.slots.forEach((s) => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.disabled = !s.available;
                opt.textContent = `${s.time_range} (Sisa ${s.remaining}/${s.quota})`;
                selectEl.appendChild(opt);
            });
            syncWizardGates();
        } catch {
            // Keep existing options
        }
    };

    pickupDate?.addEventListener('change', () => loadSlots('pickup', pickupDate.value, pickupSlot));
    deliveryDate?.addEventListener('change', () => loadSlots('delivery', deliveryDate.value, deliverySlot));

    const resetSummaryPlaceholder = () => {
        const setText = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };
        setText('sum-service-label', 'Layanan belum dipilih');
        setText('sum-service-sub', '-');
        setText('sum-addons', 'Rp0');
        setText('sum-shipping', 'Rp0');
        setText('sum-member-disc', '-Rp0');
        setText('sum-auto-promo', '-Rp0');
        setText('sum-voucher', '-Rp0');
        setText('sum-points', '-Rp0');
        setText('sum-total', '-');
    };

    const refreshPreview = async () => {
        if (isSwitchingOutlet) return;
        syncMethodVisibility();
        const svcId = Number(wizard.querySelector('[name="service_id"]:checked')?.value || 0);
        if (!svcId) {
            resetSummaryPlaceholder();
            syncWizardGates();
            return;
        }

        const payload = {
            outlet_id: Number(wizard.querySelector('[name="outlet_id"]')?.value || 1),
            service_id: svcId,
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
        syncWizardGates();
        refreshPreview();
    });
    wizard.querySelector('[name="estimated_qty"]')?.addEventListener('input', () => {
        syncWizardGates();
        refreshPreview();
    });
    addrText?.addEventListener('input', syncWizardGates);
    wizard.querySelector('[name="points_to_redeem"]')?.addEventListener('input', refreshPreview);
    document.getElementById('wizard-apply-voucher')?.addEventListener('click', refreshPreview);

    syncWizardGates();
    refreshPreview();
});
