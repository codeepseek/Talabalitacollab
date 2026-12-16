/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './views/**/*.php',
    './app/**/*.php',
    './assets/js/app.js',
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          DEFAULT: '#0b7a5a',
          dark: '#05392a',
          deep: '#010a07',
          soft: '#eef7f3',
        },
        ink: 'rgba(6, 44, 34, .92)',
        canvas: '#f6faf8',
        sun: '#fbbd08',
      },
      fontFamily: {
        sans: ['Lato', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
      borderRadius: {
        card: '22px',
      },
      boxShadow: {
        card: '0 14px 40px rgba(3, 38, 29, .08)',
        float: '0 24px 60px rgba(3, 38, 29, .16)',
      },
    },
  },
  plugins: [
    require('@tailwindcss/typography'),
    require('@tailwindcss/forms'),
    require('daisyui'),
  ],
  daisyui: {
    themes: [
      {
        talabalita: {
          primary: '#0b7a5a',
          'primary-content': '#ffffff',
          secondary: '#0a5542',
          'secondary-content': '#ffffff',
          accent: '#fbbd08',
          'accent-content': '#063226',
          neutral: '#0d2b23',
          'neutral-content': '#f6faf8',
          'base-100': '#ffffff',
          'base-200': '#f6faf8',
          'base-300': '#e6efeb',
          'base-content': 'rgba(6, 44, 34, .92)',
          info: '#2b7fff',
          success: '#0b7a5a',
          warning: '#fbbd08',
          error: '#db2828',
          '--rounded-box': '1.25rem',
          '--rounded-btn': '0.65rem',
          '--rounded-badge': '1rem',
        },
      },
    ],
  },
};
