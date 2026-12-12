import { createThemePlugin, createStackPlugin } from '@vuetify/v0'

export const vuetifyTheme = createThemePlugin({
  default: 'servioLight',
  target: 'html',
  themes: {
    servioLight: {
      dark: false,
      colors: {
        primary: 'oklch(49.5% 0.155 158)',
        secondary: 'oklch(12.5% 0.006 240)',
        error: 'oklch(46% 0.175 20)',
        info: 'oklch(45% 0.135 38)',
        success: 'oklch(37% 0.11 158)',
        warning: 'oklch(41% 0.115 68)',
        background: 'oklch(97.8% 0.002 250)',
        surface: 'oklch(100% 0 0)',
        'surface-tint': 'oklch(95.5% 0.003 250)',
        'surface-variant': 'oklch(92.8% 0.004 250)',
        divider: 'oklch(91.5% 0.005 255)',
        'on-primary': 'oklch(100% 0 0)',
        'on-secondary': 'oklch(96.5% 0.003 250)',
        'on-error': 'oklch(100% 0 0)',
        'on-info': 'oklch(100% 0 0)',
        'on-success': 'oklch(100% 0 0)',
        'on-warning': 'oklch(14.5% 0.010 260)',
        'on-background': 'oklch(14.5% 0.010 260)',
        'on-surface': 'oklch(14.5% 0.010 260)',
        'on-surface-variant': 'oklch(46.5% 0.012 260)',
      },
    },
    servioKitchen: {
      dark: true,
      colors: {
        primary: 'oklch(75% 0.16 42)',
        secondary: 'oklch(74% 0.010 260)',
        error: 'oklch(76% 0.15 20)',
        info: 'oklch(84% 0.14 82)',
        success: 'oklch(79% 0.14 156)',
        warning: 'oklch(84% 0.14 82)',
        background: 'oklch(12.5% 0.008 260)',
        surface: 'oklch(18% 0.010 260)',
        'surface-tint': 'oklch(22.5% 0.012 260)',
        'surface-variant': 'oklch(22.5% 0.012 260)',
        divider: 'oklch(27% 0.012 260)',
        'on-primary': 'oklch(12.5% 0.008 260)',
        'on-secondary': 'oklch(12.5% 0.008 260)',
        'on-error': 'oklch(12.5% 0.008 260)',
        'on-info': 'oklch(12.5% 0.008 260)',
        'on-success': 'oklch(12.5% 0.008 260)',
        'on-warning': 'oklch(12.5% 0.008 260)',
        'on-background': 'oklch(97% 0.003 250)',
        'on-surface': 'oklch(97% 0.003 250)',
        'on-surface-variant': 'oklch(74% 0.010 260)',
      },
    },
  },
})

export const vuetifyStack = createStackPlugin({
  baseZIndex: 1000,
  increment: 10,
})

export default vuetifyTheme
