// export { default } from './en'
// export { default as messages } from './en/message'
// export const locale = 'en'

// resources/js/locales/index.js
// resources/js/locales/index.js
// resources/js/locales/index.js
// import en from './en'
// import enMessages from './en/message'
// import fr from './fr'
// import frMessages from './fr/message'

// export default en
// export const locale = 'en'
// export const messages = enMessages // comme avant
// export const locales = { en, fr }
// export const allMessages = { en: enMessages, fr: frMessages }

import en from './en'
import enMessages from './en/message'
import fr from './fr'
import frMessages from './fr/message'

export default en
export const locale = 'en'
export const messages = enMessages
export const locales = { en, fr }
export const allMessages = { en: enMessages, fr: frMessages }
