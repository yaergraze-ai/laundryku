/* Reusable Shopee-Style Leaflet OpenStreetMap Picker with Center Pinpoint, Autocomplete, GPS & Reverse Geocode */
document.addEventListener('DOMContentLoaded', () => {
    const hasLeaflet = typeof L !== 'undefined';

    if (hasLeaflet) {
        document.querySelectorAll('[data-map-picker]').forEach((container) => {
            const outletLat = parseFloat(container.dataset.outletLat || '-6.7058');
            const outletLng = parseFloat(container.dataset.outletLng || '108.4744');
            const radiusKm = parseFloat(container.dataset.radiusKm || '8');
            const initLat = parseFloat(container.dataset.initLat || String(outletLat));
            const initLng = parseFloat(container.dataset.initLng || String(outletLng));
            const useCenterPin = container.dataset.centerPin === '1';

            const latInput = document.getElementById(container.dataset.latInput || '');
            const lngInput = document.getElementById(container.dataset.lngInput || '');
            const searchInput = document.getElementById(container.dataset.searchInput || '');
            const searchBtn = document.getElementById(container.dataset.searchBtn || '');
            const gpsBtn = document.getElementById(container.dataset.gpsBtn || '');
            const resultsBox = document.getElementById(container.dataset.resultsBox || '');
            const statusBox = document.getElementById(container.dataset.statusBox || '');
            const previewBox = document.getElementById(container.dataset.addressPreview || '');
            const shippingEndpoint = container.dataset.shippingEndpoint || '';
            const geocodeEndpoint = container.dataset.geocodeEndpoint || '';
            const reverseEndpoint = container.dataset.reverseEndpoint || '';
            const outletSelect = document.getElementById(container.dataset.outletSelect || '');

            const map = L.map(container).setView([initLat, initLng], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(map);

            const outletCircle = L.circle([outletLat, outletLng], {
                radius: radiusKm * 1000,
                color: '#435763',
                dashArray: '6, 6',
                fillColor: '#B85D3B',
                fillOpacity: 0.08,
                weight: 2,
            }).addTo(map);

            const outletMarker = L.circleMarker([outletLat, outletLng], {
                radius: 8,
                color: '#FAF6F0',
                weight: 3,
                fillColor: '#2C2825',
                fillOpacity: 1,
            }).addTo(map).bindPopup('Lokasi Outlet');

            let centerPinEl = null;
            let pinMarker = null;

            if (useCenterPin) {
                container.classList.add('neu-map-stage');
                centerPinEl = document.createElement('div');
                centerPinEl.className = 'neu-map-center-pin';
                centerPinEl.setAttribute('aria-hidden', 'true');
                centerPinEl.innerHTML = `
                    <svg width="34" height="42" viewBox="0 0 34 42" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <ellipse cx="17" cy="39" rx="8" ry="3" fill="rgba(44,40,37,0.28)"/>
                        <path d="M17 2C9.82 2 4 7.82 4 15C4 24.4 17 37 17 37C17 37 30 24.4 30 15C30 7.82 24.18 2 17 2Z" fill="#B85D3B" stroke="#FAF6F0" stroke-width="2.5"/>
                        <circle cx="17" cy="15" r="5" fill="#FAF6F0"/>
                    </svg>
                `;
                container.appendChild(centerPinEl);
            } else if (latInput?.value && lngInput?.value) {
                pinMarker = L.marker([parseFloat(latInput.value), parseFloat(lngInput.value)]).addTo(map);
            }

            let lastDetectedData = null;
            let suppressNextMoveEnd = false;
            let skipNextReverse = false;
            let pendingFromSearch = false;
            let reverseTimer = null;

            const setStatus = (msg, variant = 'info') => {
                if (!statusBox) return;
                statusBox.textContent = msg;
                statusBox.className = `neu-alert mt-2 neu-alert-${variant}`;
            };

            const setPreviewText = (label) => {
                if (!previewBox) return;
                const textEl = previewBox.querySelector('[data-pin-label]') || previewBox;
                if (textEl) textEl.textContent = label || '-';
                previewBox.classList.remove('is-hidden');
            };

            const emitAddressDetected = (data, lat, lng, fromSearch = false) => {
                lastDetectedData = { ...data, lat, lng };
                if (data?.label) setPreviewText(data.label);
                document.dispatchEvent(new CustomEvent('laundryku:address-detected', {
                    detail: { ...data, lat, lng, fromSearch, container },
                }));
            };

            const checkShipping = async (lat, lng) => {
                if (!shippingEndpoint || !window.LaundryKu) return;
                try {
                    const outletId = outletSelect ? Number(outletSelect.value) : Number(container.dataset.outletId || 1);
                    const res = await window.LaundryKu.postJson(shippingEndpoint, {
                        outlet_id: outletId,
                        lat,
                        lng,
                    });
                    setStatus(res.message, res.within_radius ? 'success' : 'warning');
                    document.dispatchEvent(new CustomEvent('laundryku:pin-updated', { detail: { lat, lng, shipping: res, container } }));
                } catch (err) {
                    setStatus(err.message || 'Gagal menghitung jarak dari outlet.', 'error');
                }
            };

            const fetchReverseGeocode = async (lat, lng, fromSearch = false) => {
                if (!reverseEndpoint) return;
                try {
                    const res = await fetch(`${reverseEndpoint}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    const data = await res.json().catch(() => null);
                    if (res.ok && data) {
                        emitAddressDetected(data, lat, lng, fromSearch);
                    }
                } catch {
                    // Keep silent fallback if offline
                }
            };

            const syncCoordinates = (lat, lng, opts = {}) => {
                if (latInput) latInput.value = Number(lat).toFixed(6);
                if (lngInput) lngInput.value = Number(lng).toFixed(6);
                if (!useCenterPin) {
                    if (!pinMarker) {
                        pinMarker = L.marker([lat, lng]).addTo(map);
                    } else {
                        pinMarker.setLatLng([lat, lng]);
                    }
                }
                checkShipping(lat, lng);

                if (opts.addressData) {
                    emitAddressDetected(opts.addressData, lat, lng, Boolean(opts.fromSearch));
                } else if (!opts.skipReverse && reverseEndpoint) {
                    clearTimeout(reverseTimer);
                    reverseTimer = setTimeout(() => fetchReverseGeocode(lat, lng, Boolean(opts.fromSearch)), 220);
                }
            };

            const setLocation = (lat, lng, opts = {}) => {
                const nLat = parseFloat(lat);
                const nLng = parseFloat(lng);
                if (!Number.isFinite(nLat) || !Number.isFinite(nLng)) return;

                suppressNextMoveEnd = true;
                skipNextReverse = Boolean(opts.skipReverse);
                pendingFromSearch = Boolean(opts.fromSearch);

                map.setView([nLat, nLng], opts.zoom || Math.max(map.getZoom(), 16), { animate: opts.animate !== false });
                syncCoordinates(nLat, nLng, opts);

                setTimeout(() => {
                    suppressNextMoveEnd = false;
                    skipNextReverse = false;
                    pendingFromSearch = false;
                }, 400);
            };

            if (useCenterPin) {
                map.on('movestart', () => {
                    if (centerPinEl) centerPinEl.classList.add('is-moving');
                });
                map.on('moveend', () => {
                    if (centerPinEl) centerPinEl.classList.remove('is-moving');
                    if (suppressNextMoveEnd) return;
                    const center = map.getCenter();
                    syncCoordinates(center.lat, center.lng, {
                        skipReverse: skipNextReverse,
                        fromSearch: pendingFromSearch,
                    });
                });
                map.on('click', (e) => {
                    map.panTo(e.latlng);
                });
            } else {
                map.on('click', (e) => {
                    syncCoordinates(e.latlng.lat, e.latlng.lng);
                });
            }

            if (outletSelect) {
                outletSelect.addEventListener('change', () => {
                    if (outletSelect.id === 'wiz-outlet') return;
                    const opt = outletSelect.options[outletSelect.selectedIndex];
                    const newLat = parseFloat(opt.dataset.lat || String(outletLat));
                    const newLng = parseFloat(opt.dataset.lng || String(outletLng));
                    const newRad = parseFloat(opt.dataset.radius || String(radiusKm));
                    outletMarker.setLatLng([newLat, newLng]);
                    outletCircle.setLatLng([newLat, newLng]).setRadius(newRad * 1000);
                    setLocation(newLat, newLng, { zoom: 13, skipReverse: true });
                });
            }

            // Autocomplete Dropdown + Search button
            const hideResults = () => {
                if (resultsBox) {
                    resultsBox.innerHTML = '';
                    resultsBox.classList.add('is-hidden');
                }
            };

            const renderResults = (items = []) => {
                if (!resultsBox) return;
                resultsBox.innerHTML = '';
                if (!items.length) {
                    resultsBox.classList.add('is-hidden');
                    return;
                }
                items.forEach((item) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'neu-geo-item';
                    const subParts = [item.district ? `Kec. ${item.district}` : '', item.city, item.postcode].filter(Boolean);
                    btn.innerHTML = '';

                    const titleStrong = document.createElement('strong');
                    titleStrong.textContent = item.street || item.village || item.label;
                    const subSpan = document.createElement('span');
                    subSpan.textContent = subParts.length ? subParts.join(' · ') : item.label;

                    btn.appendChild(titleStrong);
                    btn.appendChild(subSpan);
                    btn.addEventListener('click', () => {
                        if (searchInput) searchInput.value = item.street || item.label;
                        hideResults();
                        setLocation(item.lat, item.lng, { zoom: 16, addressData: item, fromSearch: true });
                    });
                    resultsBox.appendChild(btn);
                });
                resultsBox.classList.remove('is-hidden');
            };

            const runSearch = async (jumpFirst = false) => {
                const q = searchInput?.value?.trim() || '';
                if (q.length < 3 || !geocodeEndpoint) {
                    hideResults();
                    if (jumpFirst) setStatus('Masukkan minimal 3 karakter nama jalan atau kecamatan.', 'warning');
                    return;
                }
                if (searchBtn) searchBtn.disabled = true;
                try {
                    const res = await fetch(`${geocodeEndpoint}?q=${encodeURIComponent(q)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    const data = await res.json().catch(() => ({}));
                    const list = Array.isArray(data.results) && data.results.length
                        ? data.results
                        : (data.lat && data.lng ? [{ lat: data.lat, lng: data.lng, label: data.label || q }] : []);

                    if (!list.length) {
                        hideResults();
                        if (jumpFirst) setStatus(data.message || 'Lokasi tidak ditemukan. Geser pin peta ke titik Anda.', 'warning');
                        return;
                    }

                    if (jumpFirst || !resultsBox) {
                        hideResults();
                        setLocation(list[0].lat, list[0].lng, { zoom: 16, addressData: list[0], fromSearch: true });
                    } else {
                        renderResults(list);
                    }
                } catch {
                    hideResults();
                    if (jumpFirst) setStatus('Pencarian alamat offline. Geser pin peta ke lokasi Anda.', 'warning');
                } finally {
                    if (searchBtn) searchBtn.disabled = false;
                }
            };

            if (searchBtn && searchInput) {
                searchBtn.addEventListener('click', () => runSearch(true));
            }

            if (searchInput) {
                let debounceSearch = null;
                searchInput.addEventListener('input', () => {
                    clearTimeout(debounceSearch);
                    debounceSearch = setTimeout(() => {
                        if (searchInput.value.trim().length >= 3 && resultsBox) {
                            runSearch(false);
                        } else {
                            hideResults();
                        }
                    }, 320);
                });
                searchInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        runSearch(true);
                    }
                });
                document.addEventListener('click', (e) => {
                    if (resultsBox && e.target !== searchInput && !resultsBox.contains(e.target)) {
                        hideResults();
                    }
                });
            }

            if (gpsBtn) {
                gpsBtn.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        setStatus('GPS tidak didukung di browser ini. Geser pin peta secara manual.', 'warning');
                        return;
                    }
                    gpsBtn.disabled = true;
                    setStatus('Mengambil koordinat GPS Anda...', 'info');
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            gpsBtn.disabled = false;
                            setLocation(pos.coords.latitude, pos.coords.longitude, { zoom: 17, fromSearch: true });
                        },
                        () => {
                            gpsBtn.disabled = false;
                            setStatus('Izin lokasi ditolak atau GPS belum aktif. Geser pin peta ke titik Anda.', 'warning');
                        },
                        { enableHighAccuracy: true, timeout: 8000 }
                    );
                });
            }

            window.addEventListener('resize', () => {
                map.invalidateSize();
            });

            container._laundryMap = {
                map,
                setLocation,
                getLastDetected: () => lastDetectedData,
            };

            // Initial distance check on load
            checkShipping(initLat, initLng);
        });
    }

    // Shopee-style Address Form Composer (Buku Alamat)
    document.querySelectorAll('[data-shopee-address-editor]').forEach((form) => {
        const labelInput = document.getElementById('addr-label');
        const fullInput = document.getElementById('addr-full');
        const streetInput = document.getElementById('addr-street');
        const villageInput = document.getElementById('addr-kelurahan');
        const districtInput = document.getElementById('addr-kecamatan');
        const cityInput = document.getElementById('addr-kota');
        const provinceInput = document.getElementById('addr-provinsi');
        const postcodeInput = document.getElementById('addr-kodepos');
        const applyPinBtn = form.querySelector('[data-apply-pin-address]');

        let autoComposeFull = form.dataset.isEditing !== '1';
        let latestPinData = null;

        // "Tandai Sebagai" pills (Rumah / Kantor / Kos)
        const chips = Array.from(form.querySelectorAll('[data-label-chip]'));
        const syncLabelChips = () => {
            const val = (labelInput?.value || '').trim().toLowerCase();
            chips.forEach((chip) => {
                const active = chip.dataset.labelChip.toLowerCase() === val;
                chip.classList.toggle('is-active', active);
            });
        };
        chips.forEach((chip) => {
            chip.addEventListener('click', () => {
                if (labelInput) labelInput.value = chip.dataset.labelChip;
                syncLabelChips();
            });
        });
        labelInput?.addEventListener('input', syncLabelChips);
        syncLabelChips();

        const composeFullAddress = () => {
            if (!fullInput) return;
            const parts = [
                streetInput?.value?.trim(),
                villageInput?.value?.trim() ? `Kel. ${villageInput.value.trim().replace(/^Kel\.?\s*/i, '')}` : '',
                districtInput?.value?.trim() ? `Kec. ${districtInput.value.trim().replace(/^Kec\.?\s*/i, '')}` : '',
                cityInput?.value?.trim(),
                provinceInput?.value?.trim(),
                postcodeInput?.value?.trim(),
            ].filter(Boolean);
            if (parts.length > 0) {
                fullInput.value = parts.join(', ');
            }
        };

        [streetInput, villageInput, districtInput, cityInput, provinceInput, postcodeInput].forEach((el) => {
            el?.addEventListener('input', () => {
                autoComposeFull = true;
                composeFullAddress();
            });
            el?.addEventListener('change', () => {
                autoComposeFull = true;
                composeFullAddress();
            });
        });

        const fillFromDetected = (d, forceOverwrite = false) => {
            if (!d) return;
            if (d.street && (!streetInput?.value || forceOverwrite)) streetInput.value = d.street;
            if (d.village && (!villageInput?.value || forceOverwrite)) villageInput.value = d.village;
            if (d.district && (!districtInput?.value || forceOverwrite)) districtInput.value = d.district;
            if (d.city && (!cityInput?.value || forceOverwrite)) cityInput.value = d.city;
            if (d.province && (!provinceInput?.value || forceOverwrite)) provinceInput.value = d.province;
            if (d.postcode && (!postcodeInput?.value || forceOverwrite)) postcodeInput.value = d.postcode;

            if (forceOverwrite || autoComposeFull || !fullInput?.value.trim()) {
                composeFullAddress();
                if ((!fullInput?.value.trim() || forceOverwrite) && d.label) {
                    fullInput.value = d.label;
                }
            }
        };

        document.addEventListener('laundryku:address-detected', (e) => {
            const d = e.detail;
            if (!d) return;
            latestPinData = d;
            if (d.fromSearch) {
                autoComposeFull = true;
                fillFromDetected(d, true);
            } else {
                fillFromDetected(d, false);
            }
        });

        applyPinBtn?.addEventListener('click', () => {
            if (!latestPinData) return;
            autoComposeFull = true;
            fillFromDetected(latestPinData, true);
        });
    });
});
