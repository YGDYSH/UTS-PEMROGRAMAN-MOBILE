import Chart from 'chart.js/auto';

let initialized = false;
let chartConfig = null;
let adminChartConfig = null;
let weightChart = null;
let workoutChart = null;
let registrationChart = null;

const FONT_FAMILY = 'Inter, ui-sans-serif, system-ui, sans-serif';

function parseJsonConfig(elementId) {
    const el = document.getElementById(elementId);
    if (!el) return null;

    try {
        const parsed = JSON.parse(el.textContent || 'null');
        return parsed && typeof parsed === 'object' ? parsed : null;
    } catch (error) {
        return null;
    }
}

function formatNumber(value, decimals = 1) {
    const number = Number(value);
    if (!Number.isFinite(number)) return '-';
    return number.toLocaleString('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
}

function createWeightChart(canvas, data) {
    const labels = Array.isArray(data?.labels) ? data.labels : [];
    const values = Array.isArray(data?.data) ? data.data.map((value) => Number(value)) : [];

    if (!canvas || labels.length === 0) return null;

    const target = Number(data?.target);
    const hasTarget = Number.isFinite(target) && target > 0;
    const datasets = [
        {
            label: 'Berat Badan',
            data: values,
            borderColor: '#10B981',
            backgroundColor: 'rgba(16, 185, 129, 0.12)',
            pointBackgroundColor: '#10B981',
            pointBorderColor: '#FFFFFF',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6,
            borderWidth: 2.5,
            tension: 0.35,
            fill: true,
        },
    ];

    if (hasTarget) {
        datasets.push({
            label: 'Target Berat',
            data: values.map(() => target),
            borderColor: '#F97316',
            borderWidth: 2,
            borderDash: [6, 6],
            pointRadius: 0,
            pointHoverRadius: 0,
            fill: false,
            tension: 0,
        });
    }

    return new Chart(canvas, {
        type: 'line',
        data: { labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        boxHeight: 12,
                        usePointStyle: true,
                        pointStyle: 'line',
                        padding: 14,
                        color: '#334155',
                        font: { family: FONT_FAMILY, size: 11, weight: '600' },
                    },
                },
                tooltip: {
                    backgroundColor: '#0F172A',
                    padding: 10,
                    titleFont: { family: FONT_FAMILY, size: 12, weight: '600' },
                    bodyFont: { family: FONT_FAMILY, size: 12 },
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${formatNumber(context.parsed.y)} kg`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: '#64748B',
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 6,
                        font: { family: FONT_FAMILY, size: 10 },
                    },
                },
                y: {
                    beginAtZero: false,
                    grace: '12%',
                    grid: { color: 'rgba(148, 163, 184, 0.18)' },
                    ticks: {
                        maxTicksLimit: 5,
                        color: '#64748B',
                        font: { family: FONT_FAMILY, size: 10 },
                        callback: (value) => `${formatNumber(value, Number.isInteger(Number(value)) ? 0 : 1)} kg`,
                    },
                },
            },
        },
    });
}

function createWorkoutChart(canvas, data) {
    const labels = Array.isArray(data?.labels) ? data.labels : [];
    const values = Array.isArray(data?.data) ? data.data.map((value) => Number(value) || 0) : [];

    if (!canvas || labels.length === 0) return null;

    const highest = Math.max(0, ...values);

    return new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Sesi Selesai',
                    data: values,
                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                    hoverBackgroundColor: '#047857',
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 30,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0F172A',
                    padding: 10,
                    titleFont: { family: FONT_FAMILY, size: 12, weight: '600' },
                    bodyFont: { family: FONT_FAMILY, size: 12 },
                    callbacks: {
                        label: (context) => `${context.parsed.y} sesi latihan`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: '#64748B',
                        maxRotation: 0,
                        autoSkip: false,
                        font: { family: FONT_FAMILY, size: 10 },
                        callback(value) {
                            const label = String(this.getLabelForValue(value));
                            return label.replace(/^Mgg\s*/i, '');
                        },
                    },
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: Math.max(4, highest + 1),
                    grid: { color: 'rgba(148, 163, 184, 0.18)' },
                    ticks: {
                        precision: 0,
                        stepSize: 1,
                        color: '#64748B',
                        font: { family: FONT_FAMILY, size: 10 },
                    },
                },
            },
        },
    });
}

function createRegistrationChart(canvas, data) {
    const labels = Array.isArray(data?.labels) ? data.labels : [];
    const values = Array.isArray(data?.data) ? data.data.map((value) => Number(value) || 0) : [];

    if (!canvas || labels.length === 0) return null;

    const highest = Math.max(0, ...values);

    return new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Pengguna Baru',
                    data: values,
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    pointBackgroundColor: '#10B981',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    borderWidth: 2.5,
                    tension: 0.35,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0F172A',
                    padding: 10,
                    titleFont: { family: FONT_FAMILY, size: 12, weight: '600' },
                    bodyFont: { family: FONT_FAMILY, size: 12 },
                    callbacks: {
                        title: (items) => (items?.[0] ? `Minggu ${items[0].label}` : ''),
                        label: (context) => `${context.parsed.y} pengguna baru`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: '#64748B',
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 6,
                        font: { family: FONT_FAMILY, size: 10 },
                        callback(value) {
                            const label = String(this.getLabelForValue(value));
                            return label.replace(/^Mgg\s*/i, '');
                        },
                    },
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: Math.max(4, highest + 1),
                    grid: { color: 'rgba(148, 163, 184, 0.18)' },
                    ticks: {
                        precision: 0,
                        stepSize: 1,
                        color: '#64748B',
                        font: { family: FONT_FAMILY, size: 10 },
                    },
                },
            },
        },
    });
}

function createMissingCharts() {
    if (chartConfig) {
        if (!weightChart) {
            const weightCanvas = document.getElementById('progress-weight-chart');
            if (weightCanvas && chartConfig.weight) {
                weightChart = createWeightChart(weightCanvas, chartConfig.weight);
            }
        }

        if (!workoutChart) {
            const workoutCanvas = document.getElementById('progress-workout-chart');
            if (workoutCanvas && chartConfig.workout) {
                workoutChart = createWorkoutChart(workoutCanvas, chartConfig.workout);
            }
        }
    }

    if (adminChartConfig && !registrationChart) {
        const registrationCanvas = document.getElementById('admin-registration-chart');
        if (registrationCanvas && adminChartConfig.registrations) {
            registrationChart = createRegistrationChart(registrationCanvas, adminChartConfig.registrations);
        }
    }
}

function resizeCharts() {
    window.requestAnimationFrame(() => {
        createMissingCharts();
        [weightChart, workoutChart, registrationChart].forEach((chart) => {
            if (!chart) return;
            chart.resize();
            chart.update('none');
        });
    });
}

export function initCharts() {
    if (initialized) return;
    initialized = true;

    chartConfig = parseJsonConfig('progress-charts-config');
    adminChartConfig = parseJsonConfig('admin-charts-config');
    if (!chartConfig && !adminChartConfig) return;

    createMissingCharts();
    window.addEventListener('progress:tab-change', resizeCharts);
}
