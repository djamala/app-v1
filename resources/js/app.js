import '../css/app.css'
import '../css/datatable.css'
import './bootstrap'

import 'element-plus/theme-chalk/el-button.css'
import 'element-plus/theme-chalk/el-message-box.css'
import 'element-plus/theme-chalk/el-message.css'
import 'element-plus/theme-chalk/el-overlay.css'
import VueApexCharts from 'vue3-apexcharts'

import 'element-plus/dist/index.css'

import { createInertiaApp } from '@inertiajs/vue3'
import { ID_INJECTION_KEY, ZINDEX_INJECTION_KEY } from 'element-plus'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createPinia } from 'pinia'
import { createApp, h } from 'vue'
import { ZiggyVue } from '../../vendor/tightenco/ziggy'
import { createAppI18n } from './locales/i18n'

const appName = import.meta.env.VITE_APP_NAME || 'Laravel'

createInertiaApp({
  title: (title) => `${title} - ${appName}`,
  resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
  setup({ el, App, props, plugin }) {
    const locale = props.initialPage.props.locale

    return createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(createPinia())
      .use(createAppI18n(locale))
      .use(ZiggyVue)
      .use(VueApexCharts)
      .provide(ID_INJECTION_KEY, { prefix: Math.ceil(Math.random() * 10000), current: 0 })
      .provide(ZINDEX_INJECTION_KEY, { current: 0 })
      .mount(el)
  },
  progress: {
    color: 'var(--el-color-primary)'
  }
})
