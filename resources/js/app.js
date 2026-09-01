import './bootstrap';
import Chart from 'chart.js/auto';

// Chart.js dipakai oleh grafik kehadiran pada dashboard.
window.Chart = Chart;
Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.color = '#64748B';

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
