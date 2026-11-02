import '@mdi/font/css/materialdesignicons.css'
import 'vuetify/styles'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'

export const vuetify = createVuetify({
  ssr: true,
  components,
  directives,
  theme: {
    defaultTheme: 'customTheme',
    themes: {
      customTheme: {
        dark: false,
        colors: {
          primary: '#003D3A',
          secondary: '#FDFBED',
          background: '#FDFBED',
          success: '#2e7d32',
          error: '#c62828',
          warning: '#b76e00',
          info: '#1976d2',
        }
      }
    }
  }
})