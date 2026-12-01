import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Veyra design tokens.
 *
 * Keeping colour, type, shadows and motion in one place means every screen
 * draws from the same palette, and the whole product can be re-themed by
 * editing this file instead of hunting through Blade views.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    /*
     * The app is deliberately light-only. Tailwind's default `darkMode: 'media'`
     * would let `dark:` classes inside framework views (e.g. the default
     * pagination) turn black on a dark-mode operating system, while every
     * Veyra screen stays light. Opting into class-based dark mode means dark
     * styles only apply when something explicitly adds the class.
     */
    darkMode: 'class',

    theme: {
        extend: {
            /**
             * The sign-in split layout kicks in earlier than `lg` so it works
             * on smaller laptops and tablets in landscape (and in narrow
             * browser panes) without cramping the form.
             */
            screens: {
                split: '900px',
            },

            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Instrument Serif', 'Georgia', 'serif'],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
            },

            colors: {
                /** Warm paper tone used by the sign-in brand panel. */
                paper: '#f4efe3',

                /**
                 * The single brand accent. Components use `brand-*` rather than
                 * raw `emerald-*`, so changing this ramp re-themes the app.
                 * Green reads as "healthy stock / money in" for an inventory tool.
                 */
                brand: {
                    50: '#ecfdf5',
                    100: '#d1fae5',
                    200: '#a7f3d0',
                    300: '#6ee7b7',
                    400: '#34d399',
                    500: '#10b981',
                    600: '#059669',
                    700: '#047857',
                    800: '#065f46',
                    900: '#064e3b',
                    950: '#022c22',
                },
            },

            /**
             * Layered shadows (a tight ambient layer + a slightly larger direct
             * layer). A single large blur tends to look muddy on white cards.
             */
            boxShadow: {
                card: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.06)',
                'card-hover': '0 4px 12px -2px rgb(15 23 42 / 0.08), 0 2px 4px -2px rgb(15 23 42 / 0.06)',
            },

            transitionTimingFunction: {
                'out-quart': 'cubic-bezier(0.25, 1, 0.5, 1)',
            },
        },
    },

    plugins: [forms],
};
