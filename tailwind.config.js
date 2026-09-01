import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Livewire/**/*.php',
        './vendor/livewire/livewire/src/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                primary: '#1E40AF',
                secondary: '#0EA5E9',
                accent: '#F59E0B',
                success: '#10B981',
                danger: '#EF4444',
                warning: '#F59E0B',
                dark: '#0F172A',
                light: '#F8FAFC',
            },
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
        },
    },
    plugins: [forms],
};
