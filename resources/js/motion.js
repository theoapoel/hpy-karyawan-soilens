/**
 * Preset animasi berbasis Motion (motion.dev, paket `motion`) untuk Blade + Alpine + Livewire.
 *
 *  x-motion="dropdown"   pada elemen ber-x-show   → animasi masuk/keluar mengikuti x-show
 *  x-motion="modal"      pada elemen tanpa x-show → animasi saat elemen muncul
 *                                                   (dirender Livewire, x-for, atau x-if)
 *  .m-page               → memudar masuk saat halaman dimuat
 *  .m-stagger > *        → anak-anaknya muncul berurutan (stagger 40 ms)
 *
 * Aturan gerak (ui-ux-pro-max §7): hanya transform/opacity, keluar lebih cepat
 * dari masuk (~60%), pegas untuk modal/toast, dan dilewati sepenuhnya saat
 * pengguna memilih prefers-reduced-motion.
 */
import { animate, stagger } from 'motion';

const EASE_OUT = [0.22, 1, 0.36, 1];
const EASE_IN = [0.4, 0, 1, 1];

export const reducedMotion = () =>
    typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Setiap preset: [keyframes, options] untuk tahap masuk (enter) dan keluar (exit). */
export const presets = {
    fade: {
        enter: [{ opacity: [0, 1] }, { duration: 0.2, ease: EASE_OUT }],
        exit: [{ opacity: 0 }, { duration: 0.12, ease: EASE_IN }],
    },
    scrim: {
        enter: [{ opacity: [0, 1] }, { duration: 0.15, ease: EASE_OUT }],
        exit: [{ opacity: 0 }, { duration: 0.1, ease: EASE_IN }],
    },
    dropdown: {
        enter: [{ opacity: [0, 1], scale: [0.96, 1], y: [-4, 0] }, { duration: 0.15, ease: EASE_OUT }],
        exit: [{ opacity: 0, scale: 0.96, y: -4 }, { duration: 0.1, ease: EASE_IN }],
    },
    modal: {
        enter: [{ opacity: [0, 1], scale: [0.95, 1], y: [12, 0] }, { type: 'spring', stiffness: 400, damping: 30 }],
        exit: [{ opacity: 0, scale: 0.95, y: 12 }, { duration: 0.12, ease: EASE_IN }],
    },
    reveal: {
        enter: [{ opacity: [0, 1], y: [-6, 0] }, { duration: 0.18, ease: EASE_OUT }],
        exit: [{ opacity: 0, y: -6 }, { duration: 0.12, ease: EASE_IN }],
    },
    toast: {
        enter: [{ opacity: [0, 1], x: [24, 0] }, { type: 'spring', stiffness: 500, damping: 34 }],
        exit: [{ opacity: 0, x: 24 }, { duration: 0.15, ease: EASE_IN }],
    },
};

function bersihkanInline(el) {
    el.style.opacity = '';
    el.style.transform = '';
}

/** Jalankan satu tahap [keyframes, options]; Promise selesai saat animasi berakhir. */
export function play(el, [keyframes, options]) {
    if (el._x_motion) {
        el._x_motion.stop();
        el._x_motion = null;
    }
    if (reducedMotion()) {
        bersihkanInline(el);
        return Promise.resolve();
    }
    const anim = animate(el, keyframes, options);
    el._x_motion = anim;
    return anim.finished.then(
        () => { if (el._x_motion === anim) el._x_motion = null; },
        () => {},
    );
}

export const enter = (el, name = 'fade') => play(el, (presets[name] ?? presets.fade).enter);
export const leave = (el, name = 'fade') => play(el, (presets[name] ?? presets.fade).exit);

/**
 * Objek transisi yang dipahami x-show Alpine (menggantikan x-transition).
 * Alpine memanggil in(before, after) saat menampilkan dan out(before, after) saat
 * menyembunyikan; `after` pada out adalah fungsi yang benar-benar menyembunyikan elemen.
 */
function transisiAlpine(el, name) {
    const preset = presets[name] ?? presets.fade;

    const jalankan = (tahap, before, after) => {
        el._x_transitioning?.cancel();

        let selesai = false;
        const pembatalan = [];
        const tutup = () => {
            if (selesai) return;
            selesai = true;
            if (el._x_transitioning === state) delete el._x_transitioning;
        };
        const state = {
            beforeCancels: pembatalan,
            beforeCancel(cb) { pembatalan.push(cb); },
            cancel() {
                if (selesai) return;
                while (pembatalan.length) pembatalan.shift()();
                tutup();
            },
            finish() {
                if (selesai) return;
                tutup();
                after();
            },
        };
        el._x_transitioning = state;

        before();
        play(el, tahap).then(() => state.finish());
    };

    return {
        enter: { during: { motion: true }, start: {}, end: {} },
        leave: { during: { motion: true }, start: {}, end: {} },
        in(before = () => {}, after = () => {}) { jalankan(preset.enter, before, after); },
        out(before = () => {}, after = () => {}) { jalankan(preset.exit, before, after); },
    };
}

/** Daftarkan direktif x-motion ke Alpine (dipanggil pada event alpine:init). */
export function registerAlpine(Alpine) {
    const direktif = Alpine.directive('motion', (el, { expression, modifiers }, { cleanup }) => {
        const nama = (expression && expression.trim()) || modifiers.find((m) => presets[m]) || 'fade';

        if (nama === 'dropdown' && !el.style.transformOrigin) {
            el.style.transformOrigin = el.dataset.origin || 'top right';
        }

        if (el.hasAttribute('x-show')) {
            el._x_transition = transisiAlpine(el, nama);
        } else {
            enter(el, nama);
        }

        cleanup(() => el._x_motion?.stop());
    });

    // Pastikan objek transisi terpasang sebelum x-show dievaluasi.
    if (direktif && typeof direktif.before === 'function') direktif.before('show');
}

/** Animasi masuk halaman: .m-page memudar, anak .m-stagger muncul berurutan. */
export function animatePage() {
    const root = document.documentElement;
    const page = document.querySelector('.m-page');
    const grup = Array.from(document.querySelectorAll('.m-stagger'));
    const item = grup.flatMap((g) => Array.from(g.children));
    const siap = () => root.classList.add('m-ready');

    try {
        if (reducedMotion()) {
            siap();
            return;
        }

        // Kondisi awal dipasang inline dulu agar tidak berkedip saat kelas m-ready aktif.
        if (page) page.style.opacity = '0';
        item.forEach((el) => { el.style.opacity = '0'; });
        siap();

        if (page) animate(page, { opacity: [0, 1] }, { duration: 0.2, ease: EASE_OUT });
        if (item.length) {
            animate(item, { opacity: [0, 1], y: [8, 0] }, { duration: 0.3, delay: stagger(0.04), ease: EASE_OUT });
        }
    } catch (e) {
        if (page) page.style.opacity = '';
        item.forEach((el) => { el.style.opacity = ''; });
        siap();
        console.warn('Animasi halaman dilewati:', e);
    }
}
