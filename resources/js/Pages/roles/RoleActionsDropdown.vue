<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'

const props = defineProps({
  row: { type: Object, required: true },
  circle: { type: Boolean, default: false }
})

const emit = defineEmits(['deleted'])

const handleAction = async (command) => {
  if (command === 'edit') {
    router.visit(route('roles.edit', props.row.id))
    return
  }

  if (command === 'delete') {
    try {
      await ElMessageBox.confirm('Cette action est irréversible. Voulez-vous vraiment supprimer ce rôle ?', 'Confirmation', {
        confirmButtonText: 'Supprimer',
        cancelButtonText: 'Annuler',
        type: 'warning'
      })
    } catch {
      return
    }

    router.delete(route('roles.destroy', props.row.id), {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success('Rôle supprimé avec succès')
        emit('deleted', props.row.id)
      },
      onError: () => ElMessage.error('Impossible de supprimer ce rôle')
    })
  }
}
</script>

<template>
  <ElDropdown
    trigger="click"
    @command="handleAction"
  >
    <ElButton
      v-if="circle"
      circle
      size="small"
      aria-label="Actions"
    >
      <AppIcon icon="ri:more-2-fill" />
    </ElButton>
    <ElButton
      v-else
      size="small"
    >
      Actions
      <AppIcon
        icon="ri:arrow-down-s-line"
        style="margin-left: 4px"
      />
    </ElButton>

    <template #dropdown>
      <ElDropdownMenu>
        <ElDropdownItem command="edit">
          <AppIcon
            icon="ri:edit-line"
            style="margin-right: 8px"
          />
          Modifier
        </ElDropdownItem>
        <ElDropdownItem
          command="delete"
          divided
          style="color: var(--el-color-danger)"
        >
          <AppIcon
            icon="ri:delete-bin-line"
            style="margin-right: 8px"
          />
          Supprimer
        </ElDropdownItem>
      </ElDropdownMenu>
    </template>
  </ElDropdown>
</template>
