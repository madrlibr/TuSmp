import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                xs: '0 1px 2px 0 rgb(0 0 0 / 0.05)',
            },
            colors: {
                sea: {
                    50: '#f0f7fb',
                    100: '#dceef6',
                    200: '#b9dcec',
                    300: '#86c3dd',
                    400: '#4ba3c8',
                    500: '#2a87ad',
                    600: '#216d91',
                    700: '#1e5976',
                    800: '#1d4a62',
                    900: '#1c3f53',
                    950: '#0c2838',
                },
                sun: {
                    300: '#fcd34d',
                    400: '#fbbf24',
                    500: '#f59e0b',
                },
            },
        },
    },

    plugins: [forms],
};
