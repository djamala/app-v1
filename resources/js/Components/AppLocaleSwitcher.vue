<script setup>
import { router } from '@inertiajs/vue3'

const page = usePage()
const { locale } = useI18n({ useScope: 'global' })

const languages = [
  { code: 'fr', label: 'Français' },
  { code: 'en', label: 'English' }
]

const current = computed(() => languages.find((l) => l.code === locale.value) ?? languages[0])

const setLocale = (code) => {
  if (code === locale.value) return

  locale.value = code
  document.documentElement.lang = code

  if (page.props.auth?.user) {
    router.put(route('user.locale.update'), { locale: code }, { preserveScroll: true, preserveState: true })
  }
}
</script>

<template>
  <ElDropdown
    trigger="click"
    @command="setLocale"
  >
    <ElButton text>{{ current.code.toUpperCase() }}</ElButton>
    <template #dropdown>
      <ElDropdownMenu>
        <ElDropdownItem
          v-for="lang in languages"
          :key="lang.code"
          :command="lang.code"
          :disabled="lang.code === locale"
        >
          {{ lang.label }}
        </ElDropdownItem>
      </ElDropdownMenu>
    </template>
  </ElDropdown>
</template>
