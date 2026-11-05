import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // TagumPay brand green: primary buttons, links, active states
                brand: {
                    50: '#effaf4',
                    100: '#d8f3e3',
                    200: '#b3e6ca',
                    300: '#80d2a9',
                    400: '#4bb784',
                    500: '#279c69',
                    600: '#1a7d54',
                    700: '#156446',
                    800: '#14503a',
                    900: '#124231',
                    950: '#08251b',
                },
                // Gold accent: highlights and small details only
                gold: {
                    300: '#f6d77a',
                    400: '#f1c24a',
                    500: '#e0a91f',
                },
            },
        },
    },

    plugins: [forms, typography],
};
