import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,ts,jsx,tsx}'],
  theme: {
    extend: {
      fontFamily: {
        sans: [
          'Inter',
          'ui-sans-serif',
          'system-ui',
          '-apple-system',
          'BlinkMacSystemFont',
          '"Segoe UI"',
          'Roboto',
          'sans-serif',
        ],
      },
      colors: {
        brand: {
          DEFAULT: '#1B6CA8',
          blue: '#1B6CA8',
          'blue-dark': '#145382',
          'blue-light': '#E8F2FA',
          gold: '#F5A623',
          'gold-dark': '#D4890F',
        },
      },
    },
  },
  plugins: [typography],
};
