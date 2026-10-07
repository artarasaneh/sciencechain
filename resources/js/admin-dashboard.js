/**
 * نمودار «پست‌های منتشرشده» داشبورد ادمین — Chart.js از npm (self-hosted، نه CDN).
 * قبلاً از cdn.jsdelivr.net لود می‌شد؛ هر جا CDN در دسترس نبود نمودار نمی‌اومد و
 * کنسول «Chart is not defined» می‌داد. داده‌ها از data-chart روی خودِ canvas
 * (resources/views/admin/dashboard.blade.php) خونده می‌شن؛ تنظیمات نمودار عیناً همون قبلی‌ان.
 */
import Chart from 'chart.js/auto';

const canvas = document.getElementById('postsChart');
if (canvas) {
    const chartData = JSON.parse(canvas.dataset.chart || '{"labels":[],"data":[]}');
    new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'پست‌های منتشرشده',
                data: chartData.data,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37,99,235,0.08)',
                borderWidth: 2,
                pointRadius: 3,
                pointBackgroundColor: '#2563eb',
                fill: true,
                tension: 0.4,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } },
                x: { grid: { display: false } }
            }
        }
    });
}
