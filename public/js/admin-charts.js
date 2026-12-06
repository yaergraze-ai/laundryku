/* Admin Dashboard Charts (Chart.js styled in Warm Linen & Terracotta / Sage) */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const dataEl = document.getElementById('admin-dashboard-chart-data');
    if (!dataEl) return;

    let chartData = {};
    try {
        chartData = JSON.parse(dataEl.textContent || '{}');
    } catch {
        return;
    }

    const revCanvas = document.getElementById('revenue30Chart');
    if (revCanvas && chartData.revenueLabels) {
        new Chart(revCanvas, {
            type: 'line',
            data: {
                labels: chartData.revenueLabels,
                datasets: [{
                    label: 'Omzet Harian (Rp)',
                    data: chartData.revenueValues,
                    borderColor: '#B85D3B',
                    backgroundColor: 'rgba(184, 93, 59, 0.14)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#B85D3B',
                    pointRadius: 3.5,
                    tension: 0.3,
                    fill: true,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#766D64', maxTicksLimit: 10 } },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(120, 109, 98, 0.12)' },
                        ticks: {
                            color: '#766D64',
                            callback: (v) => 'Rp' + Number(v).toLocaleString('id-ID'),
                        },
                    },
                },
            },
        });
    }

    const svcCanvas = document.getElementById('topServicesChart');
    if (svcCanvas && chartData.serviceLabels) {
        new Chart(svcCanvas, {
            type: 'bar',
            data: {
                labels: chartData.serviceLabels,
                datasets: [{
                    label: 'Jumlah Pesanan',
                    data: chartData.serviceCounts,
                    backgroundColor: ['#3D6B59', '#B85D3B', '#A66E22', '#435763', '#8C6D5A'],
                    borderRadius: 10,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#5C544D' } },
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: '#766D64' },
                        grid: { color: 'rgba(120, 109, 98, 0.12)' },
                    },
                },
            },
        });
    }
});
