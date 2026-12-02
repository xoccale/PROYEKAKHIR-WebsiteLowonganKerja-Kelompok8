import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import design from './design/tailwind.tokens.cjs';

const tokens = design.theme.extend;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            ...tokens,
            colors: {
                ...tokens.colors,
                brand: {
                    blue: '#0F44A2',
                    orange: '#FF7417',
                    ink: '#0D1B2A',
                    cream: '#FFF7EA',
                    slate: '#64748B',
                    support: '#5E9EF6',
                },
            },
            fontFamily: {
                ...tokens.fontFamily,
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                card: '0 2px 8px -2px rgba(13, 27, 42, 0.06), 0 1px 3px -1px rgba(13, 27, 42, 0.04)',
            },
        },
    },

    plugins: [forms],
};
