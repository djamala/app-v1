// import locale from '@/locales'

// export const useLocale = () => locale

// resources/js/locales/useLocale.js
import { locales } from '@/locales'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

export const useLocale = () => {
  const { locale } = useI18n()
  return computed(() => locales[locale.value] ?? locales.en)
}
