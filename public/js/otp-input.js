/* 6-Box Tactile OTP Input + Resend Cooldown */
document.addEventListener('DOMContentLoaded', () => {
    const grid = document.querySelector('[data-otp-grid]');
    const hiddenInput = document.getElementById('otp_code_hidden');

    if (grid && hiddenInput) {
        const boxes = Array.from(grid.querySelectorAll('.neu-otp-box'));

        const syncHidden = () => {
            hiddenInput.value = boxes.map((b) => b.value.replace(/\D/g, '')).join('');
        };

        const applyDigits = (raw) => {
            const digits = String(raw || '').replace(/\D/g, '').slice(0, boxes.length);
            if (!digits) return false;
            boxes.forEach((b, i) => {
                b.value = digits[i] || '';
            });
            syncHidden();
            const targetIdx = Math.min(digits.length, boxes.length - 1);
            boxes[targetIdx]?.focus();
            return true;
        };

        boxes.forEach((box, idx) => {
            box.addEventListener('input', (e) => {
                const digits = e.target.value.replace(/\D/g, '');
                if (digits.length > 1) {
                    applyDigits(digits);
                } else {
                    box.value = digits;
                    if (digits && idx < boxes.length - 1) {
                        boxes[idx + 1].focus();
                    }
                    syncHidden();
                }
            });

            box.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !box.value && idx > 0) {
                    boxes[idx - 1].focus();
                }
            });

            box.addEventListener('paste', (e) => {
                e.preventDefault();
                applyDigits(e.clipboardData?.getData('text') || '');
            });
        });

        const pasteBtn = document.querySelector('[data-otp-paste]');
        if (pasteBtn) {
            pasteBtn.addEventListener('click', async () => {
                const orig = pasteBtn.dataset.originalLabel || pasteBtn.textContent.trim();
                pasteBtn.dataset.originalLabel = orig;
                try {
                    const clip = await navigator.clipboard.readText();
                    if (applyDigits(clip)) {
                        pasteBtn.textContent = 'Kode ditempel!';
                    } else {
                        pasteBtn.textContent = 'Belum ada 6 digit di clipboard';
                        boxes[0]?.focus();
                    }
                } catch {
                    pasteBtn.textContent = 'Tekan tahan kotak pertama lalu pilih Tempel';
                    boxes[0]?.focus();
                }
                setTimeout(() => {
                    pasteBtn.textContent = orig;
                }, 2200);
            });
        }

        boxes[0]?.focus();
    }

    // Resend countdown button
    const resendBtn = document.querySelector('[data-resend-countdown]');
    if (resendBtn) {
        let remaining = parseInt(resendBtn.dataset.resendCountdown || '0', 10);
        const origText = resendBtn.textContent.trim();

        const tick = () => {
            if (remaining > 0) {
                resendBtn.disabled = true;
                resendBtn.textContent = `Kirim ulang (${remaining} dtk)`;
                remaining -= 1;
                setTimeout(tick, 1000);
            } else {
                resendBtn.disabled = false;
                resendBtn.textContent = origText;
            }
        };
        tick();
    }
});
