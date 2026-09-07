import './bootstrap';
import Chart from 'chart.js/auto';
import { animate, stagger } from 'motion';
import { presets, enter, leave, play, registerAlpine, animatePage } from './motion';

// Chart.js dipakai oleh grafik kehadiran pada dashboard.
window.Chart = Chart;

// Helper Motion untuk dipakai langsung dari Blade/Alpine, mis. window.hpyMotion.leave(el, 'toast').
window.hpyMotion = { animate, stagger, presets, enter, leave, play };

/**
 * Warna grafik (canvas) dibaca dari token CSS agar mengikuti tema terang/gelap.
 * Token disimpan sebagai triplet "r g b" pada :root / html.dark (lihat app.css).
 */
const bacaToken = (nama, alpha = 1) => {
    const [r, g, b] = getComputedStyle(document.documentElement).getPropertyValue(nama).trim().split(/\s+/);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
};

window.hpyChartColors = () => {
    const alphaGaris = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--a-line')) || 0.16;

    return {
        primary: bacaToken('--c-primary'),
        success: bacaToken('--c-success'),
        warning: bacaToken('--c-warning'),
        danger: bacaToken('--c-danger'),
        dim: bacaToken('--c-dim'),
        body: bacaToken('--c-body'),
        bright: bacaToken('--c-bright'),
        surface: bacaToken('--c-surface'),
        line: bacaToken('--c-hover', alphaGaris),
    };
};

function terapkanTemaGrafik() {
    const warna = window.hpyChartColors();
    Chart.defaults.font.family = 'Geist, ui-sans-serif, system-ui, sans-serif';
    Chart.defaults.color = warna.dim;
    Chart.defaults.borderColor = warna.line;
}
terapkanTemaGrafik();

/**
 * Tema terang/gelap — polanya sama dengan HPYERP (kunci localStorage 'hpyerp-theme').
 * Kelas `dark` pada <html> sudah dipasang lebih awal oleh skrip inline di partials/head
 * agar tidak berkedip; di sini hanya toggle dan sinkronisasi.
 */
const KUNCI_TEMA = 'hpy-karyawan-theme';

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    Alpine.store('theme', {
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.set(! this.dark);
        },
        set(dark) {
            this.dark = dark;
            document.documentElement.classList.toggle('dark', dark);
            try { localStorage.setItem(KUNCI_TEMA, dark ? 'dark' : 'light'); } catch (e) { /* penyimpanan diblokir */ }
            terapkanTemaGrafik();
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark } }));
        },
    });

    registerAlpine(Alpine);
});

/**
 * Helper toast global.
 * Dipanggil dari Livewire: $this->dispatch('toast', type: 'success', message: '...');
 * atau dari Alpine/JS biasa: window.hpyToast('success', 'Data tersimpan');
 */
window.hpyToast = (type, message) => {
    window.dispatchEvent(
        new CustomEvent('toast', { detail: { type, message } })
    );
};

document.addEventListener('livewire:init', () => {
    Livewire.on('toast', (payload) => {
        const data = Array.isArray(payload) ? payload[0] : payload;
        window.hpyToast(data.type ?? 'success', data.message ?? '');
    });
});

document.addEventListener('DOMContentLoaded', animatePage);
