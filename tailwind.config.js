/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    safelist: [
        'bg-slate-500',
        'bg-sky-500',
        'bg-blue-500',
        'bg-teal-500',
        'bg-emerald-500',
        'bg-lime-500',
        'bg-amber-500',
        'bg-orange-500',
        'bg-rose-500',
        'bg-violet-500',
        'bg-cyan-500',
        'bg-fuchsia-500',
    ],
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
    ],
    theme: {
        extend: {},
    },
    plugins: [],
};
