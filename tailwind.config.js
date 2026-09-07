import forms from '@tailwindcss/forms';

/**
 * Token warna disalin dari HPYERP (resources/css/app.css di project hpyerp).
 * Nilai disimpan sebagai triplet RGB pada variabel CSS (lihat resources/css/app.css)
 * agar utilitas seperti bg-primary/10 tetap mendukung opacity dan tema gelap.
 */
const token = (name) => `rgb(var(--c-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Livewire/**/*.php',
        './app/Services/**/*.php',
        './vendor/livewire/livewire/src/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                // Permukaan & teks
                ink: token('ink'),
                surface: { DEFAULT: token('surface'), 2: token('surface-2') },
                edge: { DEFAULT: token('edge'), 2: token('edge-2') },
                body: token('body'),
                bright: token('bright'),
                dim: token('dim'),
                hover: 'rgb(var(--c-hover) / var(--a-hover))',
                line: 'rgb(var(--c-hover) / var(--a-line))',

                // Aksen semantik
                primary: token('primary'),
                'on-accent': token('on-accent'),
                success: token('success'),
                warning: token('warning'),
                'warning-ink': token('warning-ink'),
                danger: token('danger'),

                // Tint mentah merek (logo, gradien)
                'g-blue': '#4285F4',
                'g-red': '#EA4335',
                'g-yellow': '#FBBC05',
                'g-green': '#34A853',
            },
            fontFamily: {
                sans: ['Geist', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                mono: ['Geist Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
            },
            boxShadow: {
                card: 'var(--shadow-card)',
            },
        },
    },
    plugins: [forms],
};
