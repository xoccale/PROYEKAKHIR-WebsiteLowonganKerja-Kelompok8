import Chart from 'chart.js/auto';

document.querySelectorAll('[data-dashboard-chart]').forEach((canvas) => {
    const container = canvas.closest('[data-chart-container]');
    const fallback = container?.querySelector('[data-chart-fallback]');
    const wrapper = container?.querySelector('[data-chart-wrapper]');

    if (!container || !fallback || !wrapper) {
        throw new Error('Dashboard chart markup is incomplete.');
    }

    const labels = JSON.parse(canvas.dataset.labels);
    const datasets = JSON.parse(canvas.dataset.datasets);
    const targets = canvas.dataset.targets ? JSON.parse(canvas.dataset.targets) : null;
    const horizontal = canvas.dataset.axis === 'y';

    if (!Array.isArray(labels) || !Array.isArray(datasets) || datasets.length === 0) {
        throw new Error('Dashboard chart data must contain labels and datasets.');
    }

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            intersect: false,
            mode: 'index',
        },
        plugins: {
            legend: {
                display: datasets.length > 1,
                position: 'bottom',
            },
        },
        scales: horizontal
            ? {
                x: { beginAtZero: true, ticks: { precision: 0 } },
                y: { grid: { display: false } },
            }
            : {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 } },
            },
    };

    if (horizontal) {
        options.indexAxis = 'y';
    }

    if (targets) {
        canvas.style.cursor = 'pointer';
        options.onClick = (_, elements) => {
            const target = targets[elements[0]?.index];
            if (target) {
                window.location.assign(target);
            }
        };
    }

    new Chart(canvas, {
        type: canvas.dataset.chartType,
        data: { labels, datasets },
        options,
    });

    fallback.hidden = true;
    wrapper.hidden = false;
    canvas.hidden = false;
});
