/* 6-Box Tactile OTP Input + Resend Cooldown */
document.addEventListener('DOMContentLoaded', () => {
    const grid = document.querySelector('[data-otp-grid]');
    const hiddenInput = document.getElementById('otp_code_hidden');

    if (grid && hiddenInput) {
        const boxes = Array.from(grid.querySelectorAll('.neu-otp-box'));

        const syncHidden = () => {
            hiddenInput.value = boxes.map((b) => b.value.replace(/\D/g, '')).join('');
        };

        boxes.forEach((box, idx) => {
            box.addEventListener('input', (e) => {
                const digits = e.target.value.replace(/\D/g, '');
                if (digits.length > 1) {
                    digits.slice(0, boxes.length).split('').forEach((d, i) => {
                        if (boxes[i]) boxes[i].value = d;
                    });
                    const focusIdx = Math.min(digits.length, boxes.length - 1);
                    boxes[focusIdx]?.focus();
                } else {
                    box.value = digits;
                    if (digits && idx < boxes.length - 1) {
                        boxes[idx + 1].focus();
                    }
                }
                syncHidden();
            });

            box.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !box.value && idx > 0) {
                    boxes[idx - 1].focus();
                }
            });

            box.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6);
                pasted.split('').forEach((ch, i) => {
                    if (boxes[i]) boxes[i].value = ch;
                });
                syncHidden();
                boxes[Math.min(pasted.length, 5)]?.focus();
            });
        });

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
