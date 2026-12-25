// Charts: an Alpine component around ApexCharts, used through the
// <x-chart> Blade component (resources/views/components/chart.blade.php).
//
// The library is imported on first use, so pages without a chart never
// download it. Colours follow the page theme and are redrawn when the
// theme switch flips the `dark` class on <html>.

const isDark = () => document.documentElement.classList.contains('dark');
const pageLocale = () => document.documentElement.lang || 'el';

let apexPromise = null;
const loadApex = () => (apexPromise ??= import('apexcharts').then((m) => m.default));

function money(currency, value, short = false) {
    const n = Number(value) || 0;
    // Axis labels: "1,5k €" rather than the locale's long "1,5 χιλ. €".
    const text = short
        ? (Math.abs(n) >= 1000
            ? new Intl.NumberFormat(pageLocale(), { maximumFractionDigits: 1 }).format(n / 1000) + 'k'
            : new Intl.NumberFormat(pageLocale(), { maximumFractionDigits: 0 }).format(n))
        : new Intl.NumberFormat(pageLocale(), { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n);

    return currency ? `${text} ${({ EUR: '€', USD: '$', GBP: '£' })[currency] ?? currency}` : text;
}

// ApexCharts writes names into its legend and tooltips as HTML, and they are
// whatever someone typed as a bill's name. Look-alike brackets keep the text
// readable where it is drawn as plain text, which an escaped one would not.
const plain = (value) => String(value ?? '').replaceAll('<', '\u2039').replaceAll('>', '\u203A');

const shorten = (value, max) => (value.length > max ? value.slice(0, max - 1).trimEnd() + '…' : value);

// The brand's two inks and the quiet tones between them. Anthracite would
// vanish on the dark theme, so it turns light there.
const palette = (dark) => ({
    amber: '#f59e0b', ink: dark ? '#f4f4f3' : '#17181b', stone: dark ? '#85868d' : '#a3a4aa',
    honey: '#fcd58a', umber: dark ? '#c2740a' : '#9a5b06', mist: dark ? '#4a4b52' : '#d6d6d8', bark: dark ? '#e0b66c' : '#5c3a0a',
});

function themed(config) {
    const dark = isDark();
    const ink = dark ? '#adaeb5' : '#5f6066';
    const grid = dark ? 'rgba(255,255,255,0.08)' : '#ededeb';
    const currency = config.currency ?? null;
    const isPie = ['donut', 'pie', 'radialBar'].includes(config.type);
    const horizontal = !!config.horizontal;

    const options = {
        chart: {
            type: config.type ?? 'bar',
            height: config.height ?? 280,
            stacked: !!config.stacked,
            background: 'transparent',
            fontFamily: 'inherit',
            foreColor: ink,
            toolbar: { show: false },
            zoom: { enabled: false },
            animations: { enabled: true, speed: 450 },
            parentHeightOffset: 0,
        },
        theme: { mode: dark ? 'dark' : 'light' },
        colors: (config.colors ?? Object.keys(palette(dark))).map((c) => palette(dark)[c] ?? c),
        series: (config.series ?? []).map((s) => (s && typeof s === 'object' ? { ...s, name: plain(s.name) } : s)),
        dataLabels: { enabled: false },
        legend: {
            show: config.legend ?? true,
            position: isPie ? 'bottom' : 'top',
            horizontalAlign: isPie ? 'center' : 'right',
            fontSize: '14px',
            fontWeight: 500,
            markers: { size: 5, shape: 'circle' },
            itemMargin: { horizontal: 8, vertical: 2 },
        },
        tooltip: {
            theme: dark ? 'dark' : 'light',
            shared: !isPie && !horizontal,
            intersect: false,
            y: { formatter: (v) => money(currency, v) },
        },
        grid: {
            borderColor: grid,
            strokeDashArray: 4,
            padding: { left: 4, right: 8 },
            xaxis: { lines: { show: horizontal } },
            yaxis: { lines: { show: !horizontal } },
        },
        states: { hover: { filter: { type: 'darken', value: 0.9 } } },
    };

    if (isPie) {
        options.labels = (config.labels ?? []).map(plain);
        options.stroke = { width: 2, colors: [dark ? '#1c1d21' : '#ffffff'] };
        options.plotOptions = {
            pie: {
                donut: {
                    size: '68%',
                    labels: {
                        show: true,
                        value: { fontSize: '20px', fontWeight: 500, color: dark ? '#ffffff' : '#17181b', formatter: (v) => money(currency, v) },
                        total: {
                            show: true,
                            label: config.totalLabel ?? '',
                            fontSize: '12px',
                            color: ink,
                            formatter: (w) => money(currency, w.globals.seriesTotals.reduce((a, b) => a + b, 0)),
                        },
                    },
                },
            },
        };
    } else {
        options.xaxis = {
            categories: (config.categories ?? []).map(plain),
            axisBorder: { show: false },
            axisTicks: { show: false },
            ...(horizontal ? { tickAmount: 4 } : {}),
            labels: {
                style: { fontSize: '12px' },
                hideOverlappingLabels: true,
                ...(horizontal ? { formatter: (v) => money(currency, v, true) } : {}),
            },
        };
        options.yaxis = {
            labels: {
                style: { fontSize: '12px' },
                maxWidth: horizontal ? 160 : 80,
                ...(horizontal ? { formatter: (v) => (typeof v === 'string' ? shorten(v, 22) : v) } : { formatter: (v) => money(currency, v, true) }),
            },
        };
        options.plotOptions = {
            bar: {
                horizontal,
                borderRadius: 8,
                borderRadiusApplication: 'end',
                borderRadiusWhenStacked: 'last',
                columnWidth: config.columnWidth ?? '58%',
                barHeight: '62%',
                distributed: !!config.distributed,
            },
        };
        if (config.type === 'area' || config.type === 'line') {
            // monotoneCubic: smooth, but never bulges past the real values.
            options.stroke = { curve: 'monotoneCubic', width: 2.5 };
            options.fill = config.type === 'area'
                ? { type: 'solid', opacity: 0.12 }
                : {};
            options.markers = { size: 0, hover: { size: 5 } };
        }
        // Mixed charts: a series may name its own type (bars with a line on top).
        if (options.series.some((s) => s.type)) {
            options.stroke = { width: options.series.map((s) => (s.type === 'line' ? 3 : 0)), curve: 'smooth' };
            options.markers = { size: options.series.map((s) => (s.type === 'line' ? 4 : 0)) };
        }
    }

    return options;
}

window.oikoChart = function (config) {
    return {
        chart: null,
        observer: null,

        async init() {
            const ApexCharts = await loadApex();
            this.chart = new ApexCharts(this.$refs.canvas, themed(config));
            await this.chart.render();

            // The theme switch only toggles a class, so watch for it.
            let dark = isDark();
            this.observer = new MutationObserver(() => {
                if (isDark() !== dark) {
                    dark = isDark();
                    this.chart?.updateOptions(themed(config), false, false);
                }
            });
            this.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        },

        destroy() {
            this.observer?.disconnect();
            this.chart?.destroy();
        },
    };
};
