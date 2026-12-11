<!-- resources/js/Components/ExportButton.vue -->
<script setup>
import { ref } from 'vue'

const props = defineProps({
  routeName: { type: String, required: true },
  params: { type: Object, default: () => ({}) },
  filename: { type: String, default: 'rapport' }
})

const chargement = ref(false)

const exporter = (format) => {
  chargement.value = true
  const url = route(props.routeName, { ...props.params, format })

  // Téléchargement direct via un <a> caché
  const a = document.createElement('a')
  a.href = url
  a.download = `${props.filename}.${format}`
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)

  setTimeout(() => (chargement.value = false), 800)
}
</script>

<template>
  <ElDropdown
    trigger="click"
    @command="exporter"
  >
    <ElButton :loading="chargement">
      <AppIcon
        icon="ri:download-2-line"
        style="margin-right: 4px"
      />
      Exporter
      <AppIcon
        icon="ri:arrow-down-s-line"
        style="margin-left: 4px"
      />
    </ElButton>
    <template #dropdown>
      <ElDropdownMenu>
        <ElDropdownItem command="xlsx">
          <AppIcon
            icon="ri:file-excel-2-line"
            style="margin-right: 6px; color: #16a34a"
          />
          Excel (.xlsx)
        </ElDropdownItem>
        <ElDropdownItem command="csv">
          <AppIcon
            icon="ri:file-text-line"
            style="margin-right: 6px; color: #409eff"
          />
          CSV (.csv)
        </ElDropdownItem>
      </ElDropdownMenu>
    </template>
  </ElDropdown>
</template>
