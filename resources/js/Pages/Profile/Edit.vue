<script setup>
import { Lock, User, Warning } from '@element-plus/icons-vue'
import { computed } from 'vue'
import DeleteUserForm from './Partials/DeleteUserForm.vue'
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue'
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue'

defineProps({
  mustVerifyEmail: Boolean,
  status: String
})

const { t } = useI18n({ useScope: 'global' })
const activeTab = ref('information')

const tabs = computed(() => [
  { name: 'information', label: t('profile.information.menu'), icon: User },
  { name: 'password', label: t('profile.password.menu'), icon: Lock },
  { name: 'delete', label: t('profile.delete.menu'), icon: Warning, danger: true }
])
</script>

<template layout="AuthenticatedLayout">
  <Head :title="t('profile.pageTitle')" />

  <div class="profile-page">
    <!-- En-tête -->
    <header class="profile-header">
      <div class="profile-header__avatar">
        <el-avatar
          :size="64"
          :src="$page.props.auth.user.profile_photo_url"
        >
          {{ $page.props.auth.user.name?.charAt(0).toUpperCase() }}
        </el-avatar>
      </div>
      <div class="profile-header__info">
        <h1>{{ $page.props.auth.user.name }}</h1>
        <p>{{ $page.props.auth.user.email }}</p>
      </div>
    </header>

    <!-- Tabs -->
    <el-card
      class="profile-card"
      shadow="never"
    >
      <el-tabs
        v-model="activeTab"
        class="profile-tabs"
        tab-position="left"
      >
        <el-tab-pane
          v-for="tab in tabs"
          :key="tab.name"
          :name="tab.name"
        >
          <template #label>
            <div
              class="tab-label"
              :class="{ 'tab-label--danger': tab.danger }"
            >
              <el-icon><component :is="tab.icon" /></el-icon>
              <span>{{ tab.label }}</span>
            </div>
          </template>

          <div class="tab-content">
            <UpdateProfileInformationForm
              v-if="tab.name === 'information'"
              :must-verify-email="mustVerifyEmail"
              :status="status"
            />
            <UpdatePasswordForm v-else-if="tab.name === 'password'" />
            <DeleteUserForm v-else-if="tab.name === 'delete'" />
          </div>
        </el-tab-pane>
      </el-tabs>
    </el-card>
  </div>
</template>

<style scoped>
.profile-page {
  max-width: 1080px;
  margin: 0 auto;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 24px;
}

/* En-tête */
.profile-header {
  display: flex;
  align-items: center;
  gap: 20px;
  padding: 24px;
  background: linear-gradient(135deg, var(--el-color-primary-light-9) 0%, var(--el-color-primary-light-8) 100%);
  border-radius: 16px;
  border: 1px solid var(--el-color-primary-light-7);
}

.profile-header__info h1 {
  margin: 0 0 4px;
  font-size: 22px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.profile-header__info p {
  margin: 0;
  font-size: 14px;
  color: var(--el-text-color-secondary);
}

/* Carte */
.profile-card {
  border-radius: 16px;
  border: 1px solid var(--el-border-color-lighter);
  overflow: hidden;
}

.profile-card :deep(.el-card__body) {
  padding: 0;
}

/* Tabs */
.profile-tabs {
  min-height: 500px;
}

.profile-tabs :deep(.el-tabs__header.is-left) {
  background: var(--el-fill-color-lighter);
  padding: 16px 8px;
  margin-right: 0;
  min-width: 220px;
}

.profile-tabs :deep(.el-tabs__item.is-left) {
  justify-content: flex-start;
  height: 48px;
  padding: 0 16px !important;
  margin-bottom: 4px;
  border-radius: 8px;
  transition: all 0.2s;
}

.profile-tabs :deep(.el-tabs__item.is-left:hover) {
  background: var(--el-fill-color);
}

.profile-tabs :deep(.el-tabs__item.is-left.is-active) {
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-weight: 600;
}

.profile-tabs :deep(.el-tabs__active-bar.is-left) {
  display: none;
}

.tab-label {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
}

.tab-label--danger {
  color: var(--el-color-danger);
}

/* Contenu */
.tab-content {
  padding: 32px 40px;
}

@media (max-width: 768px) {
  .profile-tabs :deep(.el-tabs__header.is-left) {
    min-width: auto;
  }
  .tab-content {
    padding: 20px;
  }
}
</style>
