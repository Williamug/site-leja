// SiteLedger design tokens — merge into tailwind.config.js → theme.extend
// Usage: const tokens = require('./tailwind.tokens'); module.exports = { theme: { extend: tokens } }
module.exports = {
  colors: {
    ink: { DEFAULT: '#15181C', 2: '#535A62', 3: '#8C939B' }, // ink-3: graphics only, not text
    rule: { DEFAULT: '#D9DCE0', 2: '#E6E8EB' },
    canvas: '#F3F4F5',
    surface: { DEFAULT: '#FFFFFF', alt: '#FAFAFB', hover: '#F8F9FA' },
    header: { DEFAULT: '#15181C', 2: '#22272D', rule: '#3A4047', text: '#C9CED4', muted: '#9CA3AB' },
    signal: '#F2B705', // active nav + counts on ink only; never text on white
    field: { border: '#9CA3AB' },
    status: {
      blue: '#1F4E8C', 'blue-bg': '#EAF0F8',
      green: '#2B6A3A', 'green-bg': '#EDF5EF',
      amber: '#8A5300', 'amber-bg': '#FDF5E1',
      red: '#A3231A', 'red-bg': '#FBEDEC',
      gray: '#535A62'
    }
  },
  fontFamily: {
    sans: ['Archivo', 'system-ui', 'sans-serif'],
    narrow: ['"Archivo Narrow"', 'Archivo', 'sans-serif']
  },
  fontSize: {
    display: ['28px', { lineHeight: '1.15', letterSpacing: '-0.015em', fontWeight: '700' }],
    'figure-lg': ['24px', { lineHeight: '1.2', fontWeight: '600' }],
    title: ['15px', { lineHeight: '1.4', fontWeight: '700' }],
    body: ['14px', { lineHeight: '1.45' }],
    small: ['13px', { lineHeight: '1.45' }],
    caption: ['12px', { lineHeight: '1.3', letterSpacing: '0.06em', fontWeight: '600' }] // + uppercase + font-narrow
  },
  borderRadius: { DEFAULT: '2px', none: '0' },
  spacing: { 1: '4px', 2: '8px', 3: '12px', 4: '16px', 6: '24px', 8: '32px', 12: '48px' },
  boxShadow: { overlay: '0 4px 16px rgba(0,0,0,.12)' }, // menus & dialogs only
  maxWidth: { page: '1440px' }
};
