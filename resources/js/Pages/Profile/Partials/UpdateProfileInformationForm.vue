<script setup>
import { Message, User } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'

defineProps({
  mustVerifyEmail: Boolean,
  status: String
})

const { t } = useI18n({ useScope: 'global' })
const user = usePage().props.auth.user
const form = useForm({
  name: user.name,
  email: user.email
})

const submit = () =>
  form.patch(route('profile.update'), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success(t('common.saved'))
  })
</script>

<template>
  <section class="profile-section">
    <header class="profile-section__header">
      <div class="profile-section__icon">
        <el-icon><User /></el-icon>
      </div>
      <div>
        <h2 class="profile-section__title">{{ t('profile.information.title') }}</h2>
        <p class="profile-section__subtitle">
          {{ t('profile.information.description', 'Mettez à jour vos informations personnelles.') }}
        </p>
      </div>
    </header>

    <ElForm
      label-position="top"
      class="profile-section__form"
      @submit.prevent="submit"
    >
      <ElFormItem
        :label="t('common.name')"
        :error="form.errors.name"
      >
        <ElInput
          v-model="form.name"
          autocomplete="name"
          size="large"
        >
          <template #prefix
            ><el-icon><User /></el-icon
          ></template>
        </ElInput>
      </ElFormItem>

      <ElFormItem
        :label="t('common.email')"
        :error="form.errors.email"
      >
        <ElInput
          v-model="form.email"
          type="email"
          autocomplete="username"
          size="large"
        >
          <template #prefix
            ><el-icon><Message /></el-icon
          ></template>
        </ElInput>
      </ElFormItem>

      <ElAlert
        v-if="mustVerifyEmail && user.email_verified_at === null"
        type="warning"
        show-icon
        :closable="false"
        class="profile-section__alert"
      >
        <template #title>{{ t('profile.information.unverifiedEmail') }}</template>
        <Link
          :href="route('verification.send')"
          method="post"
          as="button"
          class="profile-section__link"
        >
          {{ t('profile.information.resendVerification') }}
        </Link>
      </ElAlert>

      <div class="profile-section__actions">
        <ElButton
          type="primary"
          native-type="submit"
          :loading="form.processing"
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
  gap: 4px;
}
.profile-section__form :deep(.el-form-item) {
  margin-bottom: 18px;
}

.profile-section__alert {
  margin: 8px 0 16px;
}

.profile-section__link {
  background: none;
  border: 0;
  padding: 0;
  color: var(--el-color-primary);
  cursor: pointer;
  font-weight: 600;
  text-decoration: underline;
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

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
