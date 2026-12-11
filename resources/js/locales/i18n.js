// import { createI18n } from 'vue-i18n'

// import { locale, messages } from '@/locales'

// export const createAppI18n = () =>
//   createI18n({
//     legacy: false,
//     globalInjection: false,
//     locale,
//     fallbackLocale: locale,
//     messages: {
//       [locale]: messages
//     }
//   })

// import { createI18n } from 'vue-i18n'

// import { allMessages } from '@/locales'

// export const createAppI18n = (locale = 'en') =>
//   createI18n({
//     legacy: false,
//     globalInjection: false,
//     locale,
//     fallbackLocale: 'en',
//     messages: allMessages
//   })

// resources/js/locales/i18n.js
import { createI18n } from 'vue-i18n'

import { allMessages, locales } from '@/locales'

export const createAppI18n = (locale = 'en') =>
  createI18n({
    legacy: false,
    globalInjection: false,
    locale,
    fallbackLocale: 'en',
    messages: {
      en: { ...allMessages.en, el: locales.en.el },
      fr: { ...allMessages.fr, el: locales.fr.el }
    }
  })