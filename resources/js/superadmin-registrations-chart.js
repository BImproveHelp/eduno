import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.font.size = 13;
Chart.defaults.color = '#6b7280';

const canvas = document.querySelector('[data-registration-chart]');

new Chart(canvas, {
    type: 'bar',
    data: {
        labels: JSON.parse(canvas.dataset.labels),
        datasets: [{
            label: 'Registrations',
            data: JSON.parse(canvas.dataset.counts),
            backgroundColor: '#111827',
            hoverBackgroundColor: '#374151',
            borderRadius: 4,
            maxBarThickness: 28,
        }],
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined,
        plugins: {
            legend: { display: false },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { maxRotation: 0, autoSkipPadding: 12 },
            },
            y: {
                beginAtZero: true,
                grid: { color: '#f3f4f6' },
                ticks: { precision: 0 },
            },
        },
    },
});
