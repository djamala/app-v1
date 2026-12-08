<script setup>
import { Key, Lock } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed } from 'vue'

const form = useForm({
  current_password: '',
  password: '',
  password_confirmation: ''
})
const { t } = useI18n({ useScope: 'global' })

// Indicateur de force du mot de passe
const passwordStrength = computed(() => {
  const pwd = form.password
  if (!pwd) return { level: 0, label: '', color: '' }
  let score = 0
  if (pwd.length >= 8) score++
  if (/[A-Z]/.test(pwd)) score++
  if (/[0-9]/.test(pwd)) score++
  if (/[^A-Za-z0-9]/.test(pwd)) score++
  const map = [
    { level: 1, label: t('common.weak', 'Faible'), color: '#f56c6c' },
    { level: 2, label: t('common.medium', 'Moyen'), color: '#e6a23c' },
    { level: 3, label: t('common.good', 'Bon'), color: '#409eff' },
    { level: 4, label: t('common.strong', 'Fort'), color: '#67c23a' }
  ]
  return map[Math.min(score, 3)] || map[0]
})

const passwordsMatch = computed(() => !form.password_confirmation || form.password === form.password_confirmation)

const submit = () =>
  form.put(route('password.update'), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
      ElMessage.success(t('common.saved'))
    },
    onError: () => form.reset('password', 'password_confirmation')
  })
</script>

<template>
  <section class="profile-section">
    <header class="profile-section__header">
      <div class="profile-section__icon">
        <el-icon><Lock /></el-icon>
      </div>
      <div>
        <h2 class="profile-section__title">{{ t('profile.password.title') }}</h2>
        <p class="profile-section__subtitle">
          {{ t('profile.password.description', 'Choisissez un mot de passe fort et unique.') }}
        </p>
      </div>
    </header>

    <ElForm
      label-position="top"
      class="profile-section__form"
      @submit.prevent="submit"
    >
      <ElFormItem
        :label="t('common.currentPassword')"
        :error="form.errors.current_password"
      >
        <ElInput
          v-model="form.current_password"
          type="password"
          autocomplete="current-password"
          show-password
          size="large"
        >
          <template #prefix
            ><el-icon><Key /></el-icon
          ></template>
        </ElInput>
      </ElFormItem>

      <ElFormItem
        :label="t('common.newPassword')"
        :error="form.errors.password"
      >
        <ElInput
          v-model="form.password"
          type="password"
          autocomplete="new-password"
          show-password
          size="large"
        >
          <template #prefix
            ><el-icon><Lock /></el-icon
          ></template>
        </ElInput>
        <div
          v-if="form.password"
          class="password-strength"
        >
          <div class="password-strength__bar">
            <span
              v-for="i in 4"
              :key="i"
              :style="{
                background: i <= passwordStrength.level ? passwordStrength.color : 'var(--el-border-color-lighter)'
              }"
            />
          </div>
          <small :style="{ color: passwordStrength.color }">{{ passwordStrength.label }}</small>
        </div>
      </ElFormItem>

      <ElFormItem
        :label="t('common.confirmPassword')"
        :error="form.errors.password_confirmation || (!passwordsMatch ? t('common.passwordsDontMatch', 'Les mots de passe ne correspondent pas') : '')"
      >
        <ElInput
          v-model="form.password_confirmation"
          type="password"
          autocomplete="new-password"
          show-password
          size="large"
        >
          <template #prefix
            ><el-icon><Lock /></el-icon
          ></template>
        </ElInput>
      </ElFormItem>

      <div class="profile-section__actions">
        <ElButton
          type="primary"
          native-type="submit"
          :loading="form.processing"
          :disabled="!passwordsMatch"
          size="large"
        >
          {{ t('common.save') }}
        </ElButton>
        <Transition name="fade">
          <ElText
            v-if="form.recentlySuccessful"
            type="success"
            class="profile-section__saved"
          >
            ✓ {{ t('common.saved') }}
          </ElText>
        </Transition>
      </div>
    </ElForm>
  </section>
</template>

<style scoped>
.profile-section {
  display: flex;
  flex-direction: column;
  gap: 24px;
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

.profile-section__form {
  display: flex;
  flex-direction: column;
}
.profile-section__form :deep(.el-form-item) {
  margin-bottom: 18px;
}

.profile-section__actions {
  display: flex;
  align-items: center;
  gap: 16px;
  padding-top: 8px;
}

.profile-section__saved {
  font-size: 14px;
}

/* Force du mot de passe */
.password-strength {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 8px;
  width: 100%;
}

.password-strength__bar {
  display: flex;
  gap: 4px;
  flex: 1;
}

.password-strength__bar span {
  flex: 1;
  height: 4px;
  border-radius: 2px;
  transition: background 0.3s;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
