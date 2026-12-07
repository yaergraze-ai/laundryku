/* LaundryKu Core UI Interactions (CSP-Compliant, No Inline Handlers) */
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    window.LaundryKu = {
        csrfToken,
        async postJson(url, payload) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(data.message || 'Terjadi kesalahan saat memproses permintaan.');
            }
            return data;
        },
        formatRupiah(num) {
            return 'Rp' + Math.round(Number(num) || 0).toLocaleString('id-ID');
        },
    };

    // Mobile navbar & panel sidebar drawer toggles with backdrop & Escape support
    const sidebarBackdrop = document.getElementById('panel-sidebar-backdrop');
    const syncToggleButtons = (targetId, isOpen) => {
        document.querySelectorAll(`[data-toggle-target="${targetId}"]`).forEach((b) => {
            b.classList.toggle('is-open', isOpen);
            b.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    };
    const setDrawerState = (target, isOpen) => {
        if (!target) return;
        target.classList.toggle('is-open', isOpen);
        if (target.id) {
            syncToggleButtons(target.id, isOpen);
        }
        if (target.id === 'panel-sidebar' && sidebarBackdrop) {
            sidebarBackdrop.classList.toggle('is-open', isOpen);
        }
    };

    document.querySelectorAll('[data-toggle-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.toggleTarget);
            if (!target) return;
            setDrawerState(target, !target.classList.contains('is-open'));
        });
    });

    document.querySelectorAll('.neu-nav-links a').forEach((link) => {
        link.addEventListener('click', () => {
            const nav = link.closest('.neu-nav-links');
            if (nav && nav.classList.contains('is-open')) {
                setDrawerState(nav, false);
            }
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.neu-navbar')) {
            document.querySelectorAll('.neu-nav-links.is-open').forEach((nav) => {
                setDrawerState(nav, false);
            });
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1080) {
            document.querySelectorAll('.neu-nav-links.is-open').forEach((nav) => {
                setDrawerState(nav, false);
            });
        }
    });

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => {
            setDrawerState(document.getElementById('panel-sidebar'), false);
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.neu-nav-links.is-open, .neu-sidebar.is-open').forEach((el) => {
                setDrawerState(el, false);
            });
        }
    });

    // Auto-hydrate responsive card labels on tables for <=768px viewports
    const hydrateResponsiveTables = (root = document) => {
        if (!root || typeof root.querySelectorAll !== 'function') return;
        root.querySelectorAll('table.neu-table').forEach((table) => {
            const headers = Array.from(table.querySelectorAll('thead th')).map((th) =>
                (th.textContent || '')
                    .replace(/\s*\((?:A-Z|Z-A)\)\s*$/i, '')
                    .replace(/\s+/g, ' ')
                    .trim()
            );
            if (headers.length === 0) return;

            table.querySelectorAll('tbody tr').forEach((tr) => {
                let colIdx = 0;
                Array.from(tr.children).forEach((cell) => {
                    if (cell.tagName !== 'TD') return;
                    const span = Math.max(1, Number(cell.getAttribute('colspan') || 1));
                    if (!cell.hasAttribute('colspan') && !cell.dataset.label) {
                        cell.dataset.label = headers[colIdx] || '';
                    }
                    if (!cell.hasAttribute('colspan') && (cell.querySelector('form, .neu-btn, details, select, br') || cell.children.length > 1)) {
                        cell.classList.add('neu-td-stack');
                    }
                    colIdx += span;
                });
            });
        });
    };

    hydrateResponsiveTables(document);

    const tanstackRoot = document.getElementById('orders-tanstack-root');
    if (tanstackRoot && 'MutationObserver' in window) {
        const obs = new MutationObserver(() => hydrateResponsiveTables(tanstackRoot));
        obs.observe(tanstackRoot, { childList: true, subtree: true });
    }

    // Copy to clipboard buttons
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const val = btn.dataset.copy;
            if (!val) return;
            try {
                await navigator.clipboard.writeText(val);
                const orig = btn.dataset.originalLabel || btn.textContent.trim();
                btn.dataset.originalLabel = orig;
                btn.textContent = 'Tersalin!';
                setTimeout(() => {
                    btn.textContent = orig;
                }, 1800);
            } catch {
                // Fallback
                const input = document.createElement('input');
                input.value = val;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                document.body.removeChild(input);
            }
        });
    });

    // 1-tap paste helper for single-field OTP inputs (e.g. reset password)
    document.querySelectorAll('[data-paste-otp-input]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const target = document.getElementById(btn.dataset.pasteOtpInput);
            if (!target) return;
            const orig = btn.dataset.originalLabel || btn.textContent.trim();
            btn.dataset.originalLabel = orig;
            try {
                const clip = await navigator.clipboard.readText();
                const digits = String(clip || '').replace(/\D/g, '').slice(0, 6);
                if (digits) {
                    target.value = digits;
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                    btn.textContent = 'Tertempel!';
                } else {
                    target.focus();
                    btn.textContent = 'Kosong';
                }
            } catch {
                target.focus();
                btn.textContent = 'Tempel manual';
            }
            setTimeout(() => {
                btn.textContent = orig;
            }, 2000);
        });
    });

    // Password visibility toggles
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan sandi' : 'Lihat sandi');
        });
    });

    // OWASP Password Strength Meter
    document.querySelectorAll('[data-password-meter]').forEach((input) => {
        const fill = document.getElementById(input.dataset.passwordMeter);
        const rulesWrap = document.getElementById(input.dataset.passwordRules || '');
        const labelEl = document.getElementById(input.dataset.passwordLabel || '');

        const evaluate = () => {
            const v = input.value || '';
            const checks = {
                len: v.length >= 8,
                upper: /[A-Z]/.test(v),
                lower: /[a-z]/.test(v),
                num: /[0-9]/.test(v),
                sym: /[^A-Za-z0-9]/.test(v),
            };
            const score = Object.values(checks).filter(Boolean).length;
            if (fill) {
                const pct = (score / 5) * 100;
                fill.style.width = pct + '%';
                fill.style.backgroundColor = score <= 2 ? '#A63D33' : score <= 4 ? '#A66E22' : '#3D6B59';
            }
            if (labelEl) {
                const labels = ['Belum diisi', 'Sangat Lemah', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat'];
                labelEl.textContent = v.length === 0 ? 'Minimal 8 karakter: huruf besar, kecil, angka, dan simbol.' : `Kekuatan sandi: ${labels[score]}`;
            }
            if (rulesWrap) {
                Object.entries(checks).forEach(([k, pass]) => {
                    const el = rulesWrap.querySelector(`[data-rule="${k}"]`);
                    if (el) el.classList.toggle('is-pass', pass);
                });
            }
        };

        input.addEventListener('input', evaluate);
        evaluate();
    });

    // Confirmation prompts on destructive forms
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('submit', (e) => {
            if (!window.confirm(el.dataset.confirm || 'Lanjutkan tindakan ini?')) {
                e.preventDefault();
            }
        });
    });

    // Print button trigger (for 58mm label or receipt)
    document.querySelectorAll('[data-print-page]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    // Modal triggers
    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const m = document.getElementById(btn.dataset.openModal);
            if (m) m.classList.add('is-open');
        });
    });
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const m = btn.closest('.neu-modal-backdrop');
            if (m) m.classList.remove('is-open');
        });
    });

    // Lock auth pages from vertical scroll/bounce while user is typing
    if (document.body.classList.contains('neu-auth-body')) {
        let typingBlurTimer = null;
        const resetAuthViewportScroll = () => {
            if (window.scrollY !== 0 || window.scrollX !== 0) {
                window.scrollTo(0, 0);
            }
        };

        document.addEventListener('focusin', (e) => {
            if (e.target && e.target.matches('input, textarea, select')) {
                clearTimeout(typingBlurTimer);
                document.body.classList.add('is-auth-typing');
                resetAuthViewportScroll();
                setTimeout(resetAuthViewportScroll, 120);
            }
        });

        document.addEventListener('focusout', () => {
            clearTimeout(typingBlurTimer);
            typingBlurTimer = setTimeout(() => {
                const active = document.activeElement;
                if (!active || !active.matches('input, textarea, select')) {
                    document.body.classList.remove('is-auth-typing');
                    resetAuthViewportScroll();
                }
            }, 90);
        });

        document.addEventListener('touchmove', (e) => {
            if (document.body.classList.contains('is-auth-typing')) {
                e.preventDefault();
            }
        }, { passive: false });
    }

    // Stepped zero-scroll auth forms
    document.querySelectorAll('[data-auth-wizard]').forEach((form) => {
        const steps = Array.from(form.querySelectorAll('[data-auth-step]'));
        if (steps.length < 2) return;

        let activeStep = Number(form.dataset.authInitialStep || 1);

        const syncPreviews = () => {
            form.querySelectorAll('[data-auth-preview]').forEach((el) => {
                const src = document.getElementById(el.dataset.authPreview);
                if (src) el.textContent = (src.value || '').trim() || '-';
            });
        };

        const showStep = (stepNum) => {
            activeStep = Math.max(1, Math.min(steps.length, stepNum));
            syncPreviews();
            steps.forEach((stepEl) => {
                const isMatch = Number(stepEl.dataset.authStep) === activeStep;
                stepEl.classList.toggle('is-hidden', !isMatch);
            });
            const currentEl = steps.find((s) => Number(s.dataset.authStep) === activeStep);
            const focusTarget = currentEl?.querySelector('input:not([type="hidden"]), select, textarea');
            if (focusTarget) setTimeout(() => focusTarget.focus(), 30);
        };

        const validateCurrentStep = () => {
            const currentEl = steps.find((s) => Number(s.dataset.authStep) === activeStep);
            if (!currentEl) return true;

            const pass = currentEl.querySelector('input[name="password"]');
            const controls = Array.from(currentEl.querySelectorAll('input, select, textarea'));
            controls.forEach((ctrl) => {
                ctrl.setCustomValidity('');
                if (ctrl.name === 'password_confirmation' && pass && ctrl.value !== pass.value) {
                    ctrl.setCustomValidity('Konfirmasi kata sandi harus sama.');
                    return;
                }
                if (ctrl.validity.valueMissing) {
                    const labelEl = ctrl.id ? form.querySelector(`label[for="${ctrl.id}"]`) : null;
                    const label = labelEl?.textContent?.trim();
                    ctrl.setCustomValidity(label ? `${label} wajib diisi.` : 'Kolom ini wajib diisi.');
                } else if (ctrl.validity.typeMismatch && ctrl.type === 'email') {
                    ctrl.setCustomValidity('Format email sepertinya belum benar.');
                }
            });

            for (const ctrl of controls) {
                if (!ctrl.checkValidity()) {
                    ctrl.reportValidity();
                    return false;
                }
            }
            return true;
        };

        form.querySelectorAll('input, select, textarea').forEach((ctrl) => {
            ctrl.addEventListener('input', () => ctrl.setCustomValidity(''));
        });

        form.querySelectorAll('[data-auth-next]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (validateCurrentStep()) showStep(activeStep + 1);
            });
        });

        form.querySelectorAll('[data-auth-prev]').forEach((btn) => {
            btn.addEventListener('click', () => showStep(activeStep - 1));
        });

        form.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter' || e.target?.tagName === 'TEXTAREA') return;
            const currentEl = steps.find((s) => Number(s.dataset.authStep) === activeStep);
            const nextBtn = currentEl?.querySelector('[data-auth-next]');
            if (nextBtn) {
                e.preventDefault();
                nextBtn.click();
            }
        });

        showStep(activeStep);
    });

    // Staff Handover Weighing Panel (dynamic action + live >20% diff alert)
    document.querySelectorAll('[data-weigh-form]').forEach((form) => {
        const select = form.querySelector('[data-weigh-select]');
        const qtyInput = form.querySelector('[data-weigh-qty]');
        const noteInput = form.querySelector('[data-weigh-note]');
        const estLabel = form.querySelector('[data-weigh-est-label]');
        const unitLabel = form.querySelector('[data-weigh-unit-label]');
        const alertBox = form.querySelector('[data-weigh-alert]');

        const updateAlert = () => {
            const opt = select?.selectedOptions?.[0];
            if (!opt || !qtyInput || !alertBox) return;
            const est = parseFloat(opt.dataset.est || '0');
            const qty = parseFloat(qtyInput.value || '0');
            if (est > 0 && qty > 0 && Math.abs(qty - est) / est > 0.20) {
                const pct = Math.round(((qty - est) / est) * 100);
                const sign = pct >= 0 ? '+' : '';
                alertBox.textContent = `Selisih ${sign}${pct}% melebihi 20% dari estimasi awal — member wajib konfirmasi berat sebelum membayar.`;
                alertBox.classList.remove('is-hidden');
            } else {
                alertBox.classList.add('is-hidden');
            }
        };

        const syncSelectedOrder = () => {
            const opt = select?.selectedOptions?.[0];
            if (!opt) return;
            if (opt.dataset.action) form.action = opt.dataset.action;
            if (estLabel) estLabel.textContent = Number(opt.dataset.est || 0).toFixed(1);
            if (unitLabel) unitLabel.textContent = opt.dataset.unit || 'kg';
            if (qtyInput) qtyInput.value = opt.dataset.actual || opt.dataset.est || '1';
            if (noteInput) noteInput.value = opt.dataset.note || '';
            updateAlert();
        };

        if (select) select.addEventListener('change', syncSelectedOrder);
        if (qtyInput) qtyInput.addEventListener('input', updateAlert);
        updateAlert();
    });

    // Single-open accordion groups in panel sidebar (zero-scroll on desktop/mobile)
    document.querySelectorAll('[data-sidebar-accordion]').forEach((nav) => {
        const groups = Array.from(nav.querySelectorAll('[data-sidebar-group]'));
        groups.forEach((group) => {
            const toggle = group.querySelector('[data-sidebar-group-toggle]');
            if (!toggle) return;

            toggle.addEventListener('click', () => {
                const willOpen = !group.classList.contains('is-open');
                groups.forEach((sibling) => {
                    const shouldOpen = sibling === group ? willOpen : false;
                    sibling.classList.toggle('is-open', shouldOpen);
                    const sibBtn = sibling.querySelector('[data-sidebar-group-toggle]');
                    if (sibBtn) sibBtn.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
                });
            });
        });
    });

    // Register PWA Service Worker
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' }).then((reg) => {
            reg.update().catch(() => {});
        }).catch(() => {});
    }

    // Live QR Ticket Camera + Manual Scanner
    document.querySelectorAll('[data-qr-scanner]').forEach((root) => {
        const lookupBase = root.dataset.lookupBase || '/panel/api/scan/';
        const form = document.getElementById('qr-manual-form');
        const input = document.getElementById('qr-manual-input');
        const camStartBtn = document.getElementById('qr-cam-start');
        const camStopBtn = document.getElementById('qr-cam-stop');
        const video = document.getElementById('qr-camera-video');
        const camStatus = document.getElementById('qr-cam-status');
        const resultCard = document.getElementById('qr-scan-result');
        const emptyState = document.getElementById('qr-empty-state');
        const advanceBtn = document.getElementById('qr-advance-btn');
        const claimBtn = document.getElementById('qr-claim-btn');
        const infoNoteBox = document.getElementById('qr-res-note');
        const labelLink = document.getElementById('qr-label-link');
        const handoverLink = document.getElementById('qr-handover-link');
        const courierLink = document.getElementById('qr-courier-link');
        const manageLink = document.getElementById('qr-manage-link');

        let mediaStream = null;
        let scanLoopId = null;
        let currentMoveUrl = '';
        let currentNextStatus = '';
        let currentClaimUrl = '';
        let currentTicketCode = '';

        const setCamMessage = (msg, isError = false) => {
            if (!camStatus) return;
            camStatus.textContent = msg;
            camStatus.className = 'neu-alert mt-2 ' + (isError ? 'neu-alert-warning' : 'neu-alert-info');
        };

        const stopCamera = () => {
            if (scanLoopId) {
                cancelAnimationFrame(scanLoopId);
                scanLoopId = null;
            }
            if (mediaStream) {
                mediaStream.getTracks().forEach((t) => t.stop());
                mediaStream = null;
            }
            if (video) {
                video.srcObject = null;
                video.classList.add('is-hidden');
            }
            if (camStopBtn) camStopBtn.classList.add('is-hidden');
        };

        const lookupTicket = async (rawCode) => {
            const code = (rawCode || '').trim().toUpperCase();
            if (!code) return;
            if (input) input.value = code;

            try {
                const res = await fetch(lookupBase + encodeURIComponent(code), {
                    headers: { Accept: 'application/json' },
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.found || !json.order) {
                    setCamMessage(json.message || `Tiket ${code} tidak ditemukan.`, true);
                    if (resultCard) resultCard.classList.add('is-hidden');
                    if (emptyState) emptyState.classList.remove('is-hidden');
                    return;
                }

                const ord = json.order;
                currentTicketCode = ord.ticket_code;
                currentMoveUrl = ord.move_url || '';
                currentNextStatus = ord.next_status || '';
                currentClaimUrl = ord.claim_url || '';

                const setText = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = val;
                };
                setText('qr-res-ticket', ord.ticket_code);
                setText('qr-res-outlet', ord.outlet_name || '-');
                setText('qr-res-customer', `${ord.customer_name} · ${ord.customer_phone}`);
                setText('qr-res-summary', ord.summary || '-');
                setText('qr-res-status', ord.status_label || ord.status);
                setText('qr-res-pay', ord.payment_label || ord.payment_status);
                setText('qr-res-total', window.LaundryKu.formatRupiah(ord.total_amount));

                if (infoNoteBox) {
                    if (ord.info_note) {
                        infoNoteBox.textContent = ord.info_note;
                        infoNoteBox.classList.remove('is-hidden');
                    } else {
                        infoNoteBox.classList.add('is-hidden');
                    }
                }
                if (claimBtn) {
                    if (ord.can_claim_task && ord.claim_url) {
                        claimBtn.textContent = ord.claim_label || 'Ambil Orderan';
                        claimBtn.classList.remove('is-hidden');
                    } else {
                        claimBtn.classList.add('is-hidden');
                    }
                }
                if (advanceBtn) {
                    if (ord.can_advance && ord.next_status_label) {
                        advanceBtn.textContent = `Pindah ke ${ord.next_status_label}`;
                        advanceBtn.classList.remove('is-hidden');
                    } else {
                        advanceBtn.classList.add('is-hidden');
                    }
                }
                if (labelLink) {
                    labelLink.href = ord.label_url || '#';
                    labelLink.classList.toggle('is-hidden', !ord.label_url);
                }
                if (handoverLink) {
                    handoverLink.href = ord.handover_url || '#';
                    handoverLink.classList.toggle('is-hidden', !ord.handover_url);
                }
                if (courierLink) {
                    courierLink.href = ord.courier_task_url || '#';
                    courierLink.textContent = ord.courier_task_label || 'Detail Tugas Kurir';
                    courierLink.classList.toggle('is-hidden', !ord.courier_task_url);
                }
                if (manageLink) {
                    manageLink.href = ord.manage_order_url || '#';
                    manageLink.classList.toggle('is-hidden', !ord.manage_order_url);
                }

                if (emptyState) emptyState.classList.add('is-hidden');
                if (resultCard) resultCard.classList.remove('is-hidden');
                setCamMessage(`Tiket ${ord.ticket_code} berhasil dipindai.`);
            } catch {
                setCamMessage('Gagal memeriksa data tiket ke server.', true);
            }
        };

        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                lookupTicket(input?.value);
            });
        }

        root.querySelectorAll('[data-qr-sample]').forEach((btn) => {
            btn.addEventListener('click', () => lookupTicket(btn.dataset.qrSample));
        });

        if (claimBtn) {
            claimBtn.addEventListener('click', async () => {
                if (!currentClaimUrl) return;
                claimBtn.disabled = true;
                try {
                    await window.LaundryKu.postJson(currentClaimUrl, {});
                    setCamMessage(`Orderan ${currentTicketCode} berhasil Anda ambil.`);
                    await lookupTicket(currentTicketCode);
                } catch (err) {
                    setCamMessage(err.message || 'Gagal mengambil orderan dari bursa.', true);
                } finally {
                    claimBtn.disabled = false;
                }
            });
        }

        if (advanceBtn) {
            advanceBtn.addEventListener('click', async () => {
                if (!currentMoveUrl || !currentNextStatus) return;
                advanceBtn.disabled = true;
                try {
                    const data = await window.LaundryKu.postJson(currentMoveUrl, { status: currentNextStatus });
                    setCamMessage(`Tiket ${currentTicketCode} dipindahkan ke ${data.status_label || currentNextStatus}.`);
                    await lookupTicket(currentTicketCode);
                } catch (err) {
                    setCamMessage(err.message || 'Gagal memperbarui tahap.', true);
                } finally {
                    advanceBtn.disabled = false;
                }
            });
        }

        if (camStartBtn) {
            camStartBtn.addEventListener('click', async () => {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    setCamMessage('Kamera tidak tersedia di perangkat/browser ini. Gunakan input kode tiket atau pemindai USB.', true);
                    return;
                }
                try {
                    mediaStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    if (video) {
                        video.srcObject = mediaStream;
                        video.classList.remove('is-hidden');
                        await video.play();
                    }
                    if (camStopBtn) camStopBtn.classList.remove('is-hidden');

                    if (!('BarcodeDetector' in window)) {
                        setCamMessage('Kamera aktif, tetapi deteksi QR otomatis belum didukung browser ini. Ketik kode tiket pada kolom di samping.', true);
                        return;
                    }

                    const detector = new window.BarcodeDetector({ formats: ['qr_code', 'code_128'] });
                    setCamMessage('Kamera aktif. Arahkan label QR 58mm ke bingkai kamera...');

                    const scanFrame = async () => {
                        if (!mediaStream || !video) return;
                        try {
                            const codes = await detector.detect(video);
                            if (codes.length > 0 && codes[0].rawValue) {
                                const raw = codes[0].rawValue;
                                const match = raw.match(/LDR-\d{6}-\d{4}/i);
                                stopCamera();
                                lookupTicket(match ? match[0] : raw);
                                return;
                            }
                        } catch {
                            // Continue frame scan
                        }
                        scanLoopId = requestAnimationFrame(scanFrame);
                    };
                    scanLoopId = requestAnimationFrame(scanFrame);
                } catch {
                    setCamMessage('Izin kamera ditolak atau kamera tidak ditemukan. Gunakan kolom kode tiket manual.', true);
                }
            });
        }

        if (camStopBtn) {
            camStopBtn.addEventListener('click', () => {
                stopCamera();
                setCamMessage('Kamera dihentikan.');
            });
        }
    });
});
