import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import suppliedDesign from './resources/js/design-tokens.js';
export default {
    darkMode: 'class',
    content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js', './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php'],
    theme: { extend: {
        fontFamily: { sans: ['Inter', ...defaultTheme.fontFamily.sans], mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono] },
        ...suppliedDesign.theme.extend,
        colors: { ...suppliedDesign.theme.extend.colors,
            canvas: 'rgb(var(--canvas) / <alpha-value>)', surface: 'rgb(var(--surface) / <alpha-value>)', muted: 'rgb(var(--muted) / <alpha-value>)', ink: 'rgb(var(--ink) / <alpha-value>)', subtle: 'rgb(var(--subtle) / <alpha-value>)', line: 'rgb(var(--line) / <alpha-value>)', brand: 'rgb(var(--brand) / <alpha-value>)', 'on-brand': 'rgb(var(--on-brand) / <alpha-value>)',
        },
    } },
    plugins: [forms],
};
