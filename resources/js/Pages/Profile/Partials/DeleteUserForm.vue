<script setup>
import { Delete, Warning } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'

const confirming = ref(false)
const form = useForm({ password: '' })
const { t } = useI18n({ useScope: 'global' })

const openDialog = () => {
  confirming.value = true
  form.reset()
  form.clearErrors()
}

const deleteUser = () => {
  form.delete(route('profile.destroy'), {
    preserveScroll: true,
    onSuccess: () => {
      confirming.value = false
      ElMessage.success(t('profile.delete.success', 'Compte supprimé'))
    },
    onFinish: () => form.reset()
  })
}
</script>

<template>
  <section class="profile-section profile-section--danger">
    <header class="profile-section__header">
      <div class="profile-section__icon profile-section__icon--danger">
        <el-icon><Warning /></el-icon>
      </div>
      <div>
        <h2 class="profile-section__title">{{ t('profile.delete.title') }}</h2>
        <p class="profile-section__subtitle">{{ t('profile.delete.description') }}</p>
      </div>
    </header>

    <ElAlert
      type="error"
      :closable="false"
      show-icon
      class="profile-section__alert"
    >
      {{ t('profile.delete.warning', 'Cette action est irréversible. Toutes vos données seront définitivement supprimées.') }}
    </ElAlert>

    <div class="profile-section__actions">
      <ElButton
        type="danger"
        size="large"
        @click="openDialog"
      >
        <el-icon style="margin-right: 6px"><Delete /></el-icon>
        {{ t('profile.delete.submit') }}
      </ElButton>
    </div>

    <ElDialog
      v-model="confirming"
      :title="t('profile.delete.title')"
      width="min(92vw, 460px)"
      align-center
      destroy-on-close
    >
      <ElAlert
        type="warning"
        :closable="false"
        show-icon
        style="margin-bottom: 16px"
      >
        {{ t('profile.delete.confirmation') }}
      </ElAlert>

      <ElFormItem
        :label="t('common.password')"
        :error="form.errors.password"
        label-position="top"
      >
        <ElInput
          v-model="form.password"
          type="password"
          autocomplete="current-password"
          show-password
          size="large"
          :placeholder="t('common.password')"
          @keyup.enter="deleteUser"
        />
      </ElFormItem>

      <template #footer>
        <ElButton
          size="large"
          @click="confirming = false"
        >
          {{ t('common.cancel') }}
        </ElButton>
        <ElButton
          type="danger"
          size="large"
          :loading="form.processing"
          @click="deleteUser"
        >
          {{ t('profile.delete.submit') }}
        </ElButton>
      </template>
    </ElDialog>
  </section>
</template>

<style scoped>
.profile-section {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.profile-section--danger :deep(.el-input__wrapper) {
  transition: box-shadow 0.2s;
}

.profile-section__header {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--el-border-color-lighter);
}

.profile-section__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 10px;
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-size: 20px;
  flex-shrink: 0;
}

.profile-section__icon--danger {
  background: var(--el-color-danger-light-9);
  color: var(--el-color-danger);
}

.profile-section__title {
  margin: 0 0 4px;
  font-size: 18px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.profile-section__subtitle {
  margin: 0;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.profile-section__actions {
  display: flex;
  gap: 12px;
}
</style>
