import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('chart.js/auto', () => ({ default: vi.fn() }));

import Chart from 'chart.js/auto';

describe('dashboard chart initialization', () => {
    let canvas;
    let fallback;
    let wrapper;
    let container;
    let navigate;

    beforeEach(() => {
        vi.resetModules();
        vi.clearAllMocks();

        fallback = { hidden: false };
        wrapper = { hidden: true };
        container = {
            querySelector: vi.fn((selector) => ({
                '[data-chart-fallback]': fallback,
                '[data-chart-wrapper]': wrapper,
            })[selector]),
        };
        canvas = {
            closest: vi.fn(() => container),
            dataset: {
                chartType: 'bar',
                axis: 'y',
                labels: '["Backend Engineer"]',
                datasets: '[{"label":"Total Pelamar","data":[3]}]',
                targets: '["/recruiter/jobs/1/applicants"]',
            },
            style: {},
            hidden: true,
        };
        navigate = vi.fn();

        vi.stubGlobal('document', { querySelectorAll: vi.fn(() => [canvas]) });
        vi.stubGlobal('window', { location: { assign: navigate } });
    });

    it('renders the chart, replaces its fallback, and opens the selected data target', async () => {
        await import('../../resources/js/dashboard-charts.js');

        expect(Chart).toHaveBeenCalledWith(canvas, expect.objectContaining({
            type: 'bar',
            data: {
                labels: ['Backend Engineer'],
                datasets: [{ label: 'Total Pelamar', data: [3] }],
            },
        }));
        expect(fallback.hidden).toBe(true);
        expect(wrapper.hidden).toBe(false);
        expect(canvas.hidden).toBe(false);

        const chartOptions = Chart.mock.calls[0][1].options;
        chartOptions.onClick({}, [{ index: 0 }]);
        expect(navigate).toHaveBeenCalledWith('/recruiter/jobs/1/applicants');
    });

    it('throws when chart markup is incomplete instead of silently showing an empty chart', async () => {
        canvas.closest = vi.fn(() => null);

        await expect(import('../../resources/js/dashboard-charts.js'))
            .rejects.toThrow('Dashboard chart markup is incomplete.');
    });
});
