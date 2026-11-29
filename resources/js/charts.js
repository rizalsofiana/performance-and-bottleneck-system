import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

function readData(canvas) {
    return {
        labels: JSON.parse(canvas.dataset.labels ?? '[]'),
        values: JSON.parse(canvas.dataset.values ?? '[]'),
    };
}

function renderDoughnutChart(canvasId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    const { labels, values } = readData(canvas);

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [
                {
                    data: values,
                    backgroundColor: ['#f59e0b', '#3b82f6', '#10b981', '#ef4444'],
                },
            ],
        },
        options: { responsive: true, maintainAspectRatio: false },
    });
}

function renderBarChart(canvasId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    const { labels, values } = readData(canvas);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Tugas Overdue',
                    data: values,
                    backgroundColor: '#ef4444',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}

function renderLineChart(canvasId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    const { labels, values } = readData(canvas);

    new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Eskalasi Bottleneck',
                    data: values,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.2)',
                    tension: 0.3,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}

export function initDashboardCharts() {
    renderDoughnutChart('chart-status-tugas');
    renderBarChart('chart-overdue-department');
    renderLineChart('chart-bottleneck-trend');
}
