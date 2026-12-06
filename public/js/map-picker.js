/* Reusable Leaflet OpenStreetMap Picker with 8km Radius & Shipping Fee Check */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof L === 'undefined') return;

    document.querySelectorAll('[data-map-picker]').forEach((container) => {
        const outletLat = parseFloat(container.dataset.outletLat || '-6.7058');
        const outletLng = parseFloat(container.dataset.outletLng || '108.4744');
        const radiusKm = parseFloat(container.dataset.radiusKm || '8');
        const initLat = parseFloat(container.dataset.initLat || String(outletLat));
        const initLng = parseFloat(container.dataset.initLng || String(outletLng));

        const latInput = document.getElementById(container.dataset.latInput || '');
        const lngInput = document.getElementById(container.dataset.lngInput || '');
        const searchInput = document.getElementById(container.dataset.searchInput || '');
        const searchBtn = document.getElementById(container.dataset.searchBtn || '');
        const statusBox = document.getElementById(container.dataset.statusBox || '');
        const shippingEndpoint = container.dataset.shippingEndpoint || '';
        const geocodeEndpoint = container.dataset.geocodeEndpoint || '';
        const outletSelect = document.getElementById(container.dataset.outletSelect || '');

        const map = L.map(container).setView([initLat, initLng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        let outletCircle = L.circle([outletLat, outletLng], {
            radius: radiusKm * 1000,
            color: '#435763',
            dashArray: '6, 6',
            fillColor: '#B85D3B',
            fillOpacity: 0.08,
            weight: 2,
        }).addTo(map);

        let outletMarker = L.circleMarker([outletLat, outletLng], {
            radius: 8,
            color: '#FAF6F0',
            weight: 3,
            fillColor: '#2C2825',
            fillOpacity: 1,
        }).addTo(map).bindPopup('Lokasi Outlet');

        let pinMarker = null;
        if (latInput?.value && lngInput?.value) {
            pinMarker = L.marker([parseFloat(latInput.value), parseFloat(lngInput.value)]).addTo(map);
        }

        const checkShipping = async (lat, lng) => {
            if (!shippingEndpoint || !window.LaundryKu) return;
            try {
                const outletId = outletSelect ? Number(outletSelect.value) : Number(container.dataset.outletId || 1);
                const res = await window.LaundryKu.postJson(shippingEndpoint, {
                    outlet_id: outletId,
                    lat,
                    lng,
                });
                if (statusBox) {
                    statusBox.textContent = res.message;
                    statusBox.className = 'neu-alert mt-2 ' + (res.within_radius ? 'neu-alert-success' : 'neu-alert-warning');
                }
                document.dispatchEvent(new CustomEvent('laundryku:pin-updated', { detail: { lat, lng, shipping: res } }));
            } catch (err) {
                if (statusBox) {
                    statusBox.textContent = err.message;
                    statusBox.className = 'neu-alert mt-2 neu-alert-error';
                }
            }
        };

        const placePin = (lat, lng) => {
            if (latInput) latInput.value = lat.toFixed(6);
            if (lngInput) lngInput.value = lng.toFixed(6);
            if (!pinMarker) {
                pinMarker = L.marker([lat, lng]).addTo(map);
            } else {
                pinMarker.setLatLng([lat, lng]);
            }
            checkShipping(lat, lng);
        };

        map.on('click', (e) => {
            placePin(e.latlng.lat, e.latlng.lng);
        });

        if (outletSelect) {
            outletSelect.addEventListener('change', () => {
                if (outletSelect.id === 'wiz-outlet') return;
                const opt = outletSelect.options[outletSelect.selectedIndex];
                const newLat = parseFloat(opt.dataset.lat || String(outletLat));
                const newLng = parseFloat(opt.dataset.lng || String(outletLng));
                const newRad = parseFloat(opt.dataset.radius || String(radiusKm));
                outletMarker.setLatLng([newLat, newLng]);
                outletCircle.setLatLng([newLat, newLng]).setRadius(newRad * 1000);
                map.setView([newLat, newLng], 13);
                if (latInput?.value && lngInput?.value) {
                    checkShipping(parseFloat(latInput.value), parseFloat(lngInput.value));
                }
            });
        }

        if (searchBtn && searchInput && geocodeEndpoint) {
            searchBtn.addEventListener('click', async () => {
                const q = searchInput.value.trim();
                if (!q) return;
                searchBtn.disabled = true;
                try {
                    const res = await fetch(`${geocodeEndpoint}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    if (data.lat && data.lng) {
                        map.setView([data.lat, data.lng], 15);
                        placePin(data.lat, data.lng);
                    } else if (statusBox) {
                        statusBox.textContent = data.message || 'Lokasi tidak ditemukan. Klik langsung titik lokasi di peta.';
                        statusBox.className = 'neu-alert mt-2 neu-alert-warning';
                    }
                } catch {
                    if (statusBox) {
                        statusBox.textContent = 'Pencarian alamat offline. Silakan klik langsung lokasi pada peta.';
                        statusBox.className = 'neu-alert mt-2 neu-alert-warning';
                    }
                } finally {
                    searchBtn.disabled = false;
                }
            });
        }
    });
});
