/* Staff Kanban Drag-and-Drop, Weight Recalculation Modal, and Search Filter */
document.addEventListener('DOMContentLoaded', () => {
    const board = document.getElementById('kanban-board');
    if (!board || !window.LaundryKu) return;

    const searchInput = document.getElementById('kanban-search');
    const weighModal = document.getElementById('weigh-modal');
    const weighForm = document.getElementById('weigh-form');
    const weighTicket = document.getElementById('weigh-ticket-label');
    const weighInput = document.getElementById('weigh-qty-input');

    // Filter cards live
    searchInput?.addEventListener('input', () => {
        const q = searchInput.value.trim().toLowerCase();
        board.querySelectorAll('.neu-kanban-card').forEach((card) => {
            const hay = (card.dataset.search || '').toLowerCase();
            card.classList.toggle('is-hidden', q !== '' && !hay.includes(q));
        });
    });

    // Open weight modal when clicking "Timbang / Ubah Berat"
    board.querySelectorAll('[data-open-weigh]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!weighModal || !weighForm) return;
            weighForm.action = btn.dataset.weighUrl;
            if (weighTicket) weighTicket.textContent = btn.dataset.ticket;
            if (weighInput) weighInput.value = btn.dataset.qty || '3';
            weighModal.classList.add('is-open');
        });
    });

    // HTML5 Drag-and-Drop between Kanban columns
    let draggedOrderId = null;
    board.querySelectorAll('.neu-kanban-card').forEach((card) => {
        card.addEventListener('dragstart', () => {
            draggedOrderId = card.dataset.orderId;
        });
    });

    board.querySelectorAll('.neu-kanban-col').forEach((col) => {
        col.addEventListener('dragover', (e) => {
            e.preventDefault();
            col.classList.add('is-drag-over');
        });
        col.addEventListener('dragleave', () => {
            col.classList.remove('is-drag-over');
        });
        col.addEventListener('drop', async (e) => {
            e.preventDefault();
            col.classList.remove('is-drag-over');
            const targetStatus = col.dataset.status;
            if (!draggedOrderId || !targetStatus) return;

            if (targetStatus === 'ditimbang') {
                const card = board.querySelector(`.neu-kanban-card[data-order-id="${draggedOrderId}"]`);
                const weighBtn = card?.querySelector('[data-open-weigh]');
                if (weighBtn) {
                    weighBtn.click();
                    return;
                }
            }

            try {
                await window.LaundryKu.postJson(`/panel/kanban/${draggedOrderId}/pindah`, {
                    status: targetStatus,
                });
                window.location.reload();
            } catch (err) {
                alert(err.message);
            }
        });
    });
});
