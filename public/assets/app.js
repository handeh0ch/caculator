'use strict';

const salesInput = document.getElementById('sales');
const salesRange = document.getElementById('sales-range');
if (salesInput && salesRange) {
    salesRange.addEventListener('input', () => {
        salesInput.value = salesRange.value;
    });
    salesInput.addEventListener('input', () => {
        const value = salesInput.value.trim();
        if (/^\d+$/.test(value)) {
            salesRange.value = Math.min(500, Number(value));
        }
    });
    document.getElementById('sales-slider').hidden = false;
}

const canvas = document.querySelector('canvas[data-chart]');
if (canvas && typeof Chart === 'function') {
    enhanceChart(canvas);
}

function enhanceChart(canvas) {
    const data = JSON.parse(canvas.dataset.chart);
    const style = getComputedStyle(canvas);
    const green = style.getPropertyValue('--green-fill').trim();
    const red = style.getPropertyValue('--red-fill').trim();
    const amber = style.getPropertyValue('--amber').trim();
    const muted = style.getPropertyValue('--muted').trim();
    const line = style.getPropertyValue('--line').trim();
    const point = (x, y) => ({x, y});
    const currency = new Intl.NumberFormat('ru-RU', {
        style: 'currency', currency: 'RUB', minimumFractionDigits: 0, maximumFractionDigits: 2,
    });
    const compact = new Intl.NumberFormat('ru-RU', {notation: 'compact', maximumFractionDigits: 1});
    const volume = new Intl.NumberFormat('ru-RU', {maximumFractionDigits: 2});

    const datasets = [
        {
            label: 'Выручка',
            data: [point(0, 0), point(data.sales, data.revenue[0]), point(data.maxSales, data.revenue[1])],
            borderColor: green, backgroundColor: green, pointRadius: [0, 3, 0],
            fill: data.profitable ? {target: 1, above: 'rgba(21, 155, 120, .12)', below: 'transparent'} : false,
        },
        {
            label: 'Расходы',
            data: [point(0, data.expenses[0]), point(data.sales, data.expenses[1]), point(data.maxSales, data.expenses[2])],
            borderColor: red, backgroundColor: red, pointRadius: [0, 3, 0],
        },
        {
            data: [point(data.sales, 0), point(data.sales, data.maxMoney)],
            borderColor: muted, borderWidth: 1, borderDash: [2, 5], pointRadius: 0,
            pointHoverRadius: 0, order: 2,
        },
    ];
    if (data.cross !== null) {
        const [x, y] = data.cross;
        datasets.push({
            label: 'Безубыточность',
            data: [point(x, 0), point(x, y)],
            borderColor: amber, backgroundColor: amber, borderWidth: 1, borderDash: [4, 4],
            pointRadius: [0, 5], pointHoverRadius: [0, 6],
        });
    }

    const container = canvas.parentElement;
    container.hidden = false;
    try {
        const chart = new Chart(canvas, {
            type: 'line',
            data: {datasets},
            options: {
                animation: false,
                maintainAspectRatio: false,
                parsing: false,
                color: muted,
                elements: {line: {borderWidth: 2.5}},
                layout: {padding: {top: 6, right: 12}},
                scales: {
                    x: {
                        type: 'linear', min: 0, max: data.maxSales,
                        title: {display: true, text: 'Количество продаж, шт.'},
                        ticks: {maxTicksLimit: 5, callback: value => compact.format(value)},
                        grid: {display: false},
                    },
                    y: {
                        type: 'linear', min: 0, max: data.maxMoney,
                        title: {display: true, text: '₽'},
                        ticks: {count: 5, callback: value => compact.format(value)},
                        grid: {color: line},
                    },
                },
                plugins: {
                    legend: {display: false},
                    tooltip: {
                        filter: item => Boolean(item.dataset.label) && item.dataIndex === 1,
                        callbacks: {
                            title: items => items.length ? volume.format(items[0].parsed.x) + ' шт.' : '',
                            label: item => item.dataset.label + ' · ' + currency.format(item.parsed.y),
                        },
                    },
                },
            },
        });
        if (!chart.ctx) {
            container.hidden = true;
            return;
        }
        document.getElementById('chart-fallback').setAttribute('hidden', '');
    } catch {
        container.hidden = true;
    }
}
