/**
 * Helpers de gráficos dos relatórios (Chart.js 4).
 *
 * Uso:
 *   Relatorio.doughnut('canvasId', ['A', 'B'], [10, 5], ['#27AE60', '#E74C3C']);
 *   Relatorio.bar('canvasId', labels, [{label: 'Presentes', data: [...], color: '#27AE60'}], {stacked: true});
 *   Relatorio.line('canvasId', labels, [{label: '% Presença', data: [...], color: '#2E86DE'}], {percent: true});
 */
(function (window) {
    'use strict';

    var PALETTE = ['#2E86DE', '#E74C3C', '#F39C12', '#27AE60', '#8E44AD', '#16A085', '#34495E', '#D35400', '#C0392B', '#2C3E50'];

    var charts = {};

    function fmtNumber(v) {
        return Number(v || 0).toLocaleString('pt-BR');
    }

    function fmtPercent(v) {
        return Number(v || 0).toLocaleString('pt-BR', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + '%';
    }

    function emptyState(canvas) {
        var parent = canvas.parentNode;
        canvas.style.display = 'none';
        if (!parent.querySelector('.chart-empty')) {
            var div = document.createElement('div');
            div.className = 'chart-empty';
            div.innerHTML = '<i class="fa fa-bar-chart"></i><br>Sem dados para o filtro selecionado';
            parent.appendChild(div);
        }
    }

    function create(id, config, hasData) {
        var canvas = document.getElementById(id);
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }
        if (!hasData) {
            emptyState(canvas);
            return null;
        }
        if (charts[id]) {
            charts[id].destroy();
        }
        Chart.defaults.font.family = '"Source Sans Pro", "Helvetica Neue", Helvetica, Arial, sans-serif';
        Chart.defaults.color = '#555';
        charts[id] = new Chart(canvas, config);
        return charts[id];
    }

    function sum(arr) {
        return (arr || []).reduce(function (a, b) { return a + (Number(b) || 0); }, 0);
    }

    var Relatorio = {
        palette: PALETTE,

        doughnut: function (id, labels, data, colors, opts) {
            opts = opts || {};
            var total = sum(data);
            return create(id, {
                type: opts.pie ? 'pie' : 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: colors || PALETTE,
                        borderColor: '#fff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: opts.pie ? 0 : '58%',
                    plugins: {
                        legend: {position: 'bottom', labels: {boxWidth: 12, padding: 14}},
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    var v = ctx.parsed;
                                    var pct = total ? (v * 100 / total) : 0;
                                    return ' ' + ctx.label + ': ' + fmtNumber(v) + ' (' + fmtPercent(pct) + ')';
                                }
                            }
                        }
                    }
                }
            }, total > 0);
        },

        bar: function (id, labels, series, opts) {
            opts = opts || {};
            var horizontal = !!opts.horizontal;
            var datasets = series.map(function (s, i) {
                var color = s.color || PALETTE[i % PALETTE.length];
                return {
                    label: s.label,
                    data: s.data,
                    backgroundColor: s.colors || color,
                    borderRadius: 3,
                    maxBarThickness: 48
                };
            });
            var hasData = series.some(function (s) { return sum(s.data) > 0; });
            var valueAxis = {
                beginAtZero: true,
                stacked: !!opts.stacked,
                grid: {color: '#eee'},
                ticks: {
                    precision: 0,
                    callback: function (v) { return opts.percent ? v + '%' : fmtNumber(v); }
                }
            };
            if (opts.percent) {
                valueAxis.max = 100;
            }
            var catAxis = {stacked: !!opts.stacked, grid: {display: false}, ticks: {autoSkip: true, maxRotation: 45}};

            return create(id, {
                type: 'bar',
                data: {labels: labels, datasets: datasets},
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: horizontal ? 'y' : 'x',
                    scales: horizontal ? {x: valueAxis, y: catAxis} : {x: catAxis, y: valueAxis},
                    plugins: {
                        legend: {display: series.length > 1, position: 'bottom', labels: {boxWidth: 12}},
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function (ctx) {
                                    var v = horizontal ? ctx.parsed.x : ctx.parsed.y;
                                    return ' ' + ctx.dataset.label + ': ' + (opts.percent ? fmtPercent(v) : fmtNumber(v));
                                }
                            }
                        }
                    }
                }
            }, hasData);
        },

        line: function (id, labels, series, opts) {
            opts = opts || {};
            var datasets = series.map(function (s, i) {
                var color = s.color || PALETTE[i % PALETTE.length];
                return {
                    label: s.label,
                    data: s.data,
                    borderColor: color,
                    backgroundColor: color + '22',
                    fill: !!s.fill,
                    tension: 0.25,
                    pointRadius: 3,
                    yAxisID: s.axis || 'y'
                };
            });
            var hasData = labels.length > 0;
            var scales = {
                x: {grid: {display: false}, ticks: {autoSkip: true, maxRotation: 45}},
                y: {
                    beginAtZero: true,
                    grid: {color: '#eee'},
                    max: opts.percent ? 100 : undefined,
                    ticks: {callback: function (v) { return opts.percent ? v + '%' : fmtNumber(v); }}
                }
            };
            if (opts.secondaryPercent) {
                scales.y2 = {
                    position: 'right', beginAtZero: true, max: 100, grid: {drawOnChartArea: false},
                    ticks: {callback: function (v) { return v + '%'; }}
                };
            }
            return create(id, {
                type: 'line',
                data: {labels: labels, datasets: datasets},
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {mode: 'index', intersect: false},
                    scales: scales,
                    plugins: {
                        legend: {display: series.length > 1, position: 'bottom', labels: {boxWidth: 12}},
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    var isPct = opts.percent || ctx.dataset.yAxisID === 'y2';
                                    return ' ' + ctx.dataset.label + ': ' + (isPct ? fmtPercent(ctx.parsed.y) : fmtNumber(ctx.parsed.y));
                                }
                            }
                        }
                    }
                }
            }, hasData);
        },

        /** Cor de acordo com o percentual de presença (verde / amarelo / vermelho). */
        colorByPercent: function (values, good, warn) {
            good = good === undefined ? 75 : good;
            warn = warn === undefined ? 50 : warn;
            return values.map(function (v) {
                return v >= good ? '#27AE60' : (v >= warn ? '#F39C12' : '#E74C3C');
            });
        }
    };

    window.Relatorio = Relatorio;
})(window);
