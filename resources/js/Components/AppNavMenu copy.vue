<script setup>
// eslint-disable-next-line prettier/prettier
import { ref, watch, computed } from 'vue'
// eslint-disable-next-line prettier/prettier
import { nav } from '@/Configs/nav'

const layout = useLayoutStore()
const page = usePage()
const { t } = useI18n({ useScope: 'global' })

const isCollapsed = computed(() => layout.collapsed)

const featureItems = (item) => item.features ?? item.children ?? []
const hasPermission = (permission) => (!permission ? true : can(permission))
const isAllowed = (item) => hasPermission(item.can)

const visibleNav = computed(() =>
  nav
    .map((item) => ({
      ...item,
      features: featureItems(item).filter(isAllowed)
    }))
    .filter((item) => isAllowed(item) && (item.route || item.href || item.features.length > 0))
)

const resolveHref = (item) => {
  if (item.route && typeof route === 'function') return route(item.route)
  return item.href ?? '#'
}

// --- NOUVELLE LOGIQUE BASÉE SUR LE NOM DE LA ROUTE ---
const activeMenu = ref('')

const findActiveMenu = (currentUrl) => {
  // On regarde d'abord si l'URL correspond à un lien href direct
  for (const group of visibleNav.value) {
    if (group.href && group.href === currentUrl) return group.href

    if (group.features && group.features.length > 0) {
      for (const feature of group.features) {
        if (feature.href && feature.href === currentUrl) return feature.href

        // Si c'est une route nommée, on utilise Ziggy (route().current())
        if (feature.route && typeof route === 'function' && route().current(feature.route)) {
          return resolveHref(feature)
        }
      }
    }

    if (group.route && typeof route === 'function' && route().current(group.route)) {
      return resolveHref(group)
    }
  }

  // Fallback : on retourne l'URL actuelle si on n'a rien trouvé
  return currentUrl
}

// On met à jour l'élément actif dès le chargement
activeMenu.value = findActiveMenu(page.url)

// On surveille les changements d'URL d'Inertia
watch(
  () => page.url,
  (newUrl) => {
    activeMenu.value = findActiveMenu(newUrl)
  },
  { immediate: true }
)
// -----------------------------------------------------

const handleSelect = (index) => {
  activeMenu.value = index
  router.visit(index)
  layout.closeMobile()
}

const logout = () => {
  router.post(route('logout'))
  layout.closeMobile()
}
</script>

<template>
  <div class="custom-sidebar">
    <ElMenu
      :default-active="activeMenu"
      :collapse="isCollapsed"
      :collapse-transition="false"
      class="el-menu-vertical"
      @select="handleSelect"
    >
      <template
        v-for="group in visibleNav"
        :key="group.key"
      >
        <ElSubMenu
          v-if="group.features.length > 0"
          :index="group.key"
        >
          <template #title>
            <AppIcon
              :icon="group.icon"
              width="18"
              height="18"
              class="menu-icon"
            />
            <span>{{ t(group.labelKey) }}</span>
          </template>

          <ElMenuItem
            v-for="feature in group.features"
            :key="feature.key"
            :index="resolveHref(feature)"
          >
            <AppIcon
              v-if="feature.icon"
              :icon="feature.icon"
              width="16"
              height="16"
              class="menu-icon"
            />
            <template #title>{{ t(feature.labelKey) }}</template>
          </ElMenuItem>
        </ElSubMenu>

        <ElMenuItem
          v-else
          :index="resolveHref(group)"
        >
          <AppIcon
            :icon="group.icon"
            width="18"
            height="18"
            class="menu-icon"
          />
          <template #title>{{ t(group.labelKey) }}</template>
        </ElMenuItem>
      </template>
    </ElMenu>

    <div class="sidebar-footer">
      <ElButton
        text
        class="logout-btn"
        :style="{ padding: isCollapsed ? '12px 0' : '12px 16px', justifyContent: isCollapsed ? 'center' : 'flex-start' }"
        @click="logout"
      >
        <AppIcon
          icon="ri:logout-box-r-line"
          width="20"
          height="20"
        />
        <span
          v-if="!isCollapsed"
          style="margin-left: 8px"
          >{{ t('navigation.logout') }}</span
        >
      </ElButton>
    </div>
  </div>
</template>

<style scoped>
.custom-sidebar {
  display: flex;
  flex-direction: column;
  height: 100%;
  width: 100%;
  background: var(--el-bg-color);
  overflow: hidden;
}

.el-menu-vertical {
  border-right: none;
  flex: 1;
  overflow-y: auto;
  overflow-x: hidden;
  width: 100%;
}

.el-menu-vertical:not(.el-menu--collapse) {
  width: 100%;
}

.menu-icon {
  margin-right: 8px;
  vertical-align: middle;
}

.el-menu--collapse .menu-icon {
  margin-right: 0;
}

/* Style de l'élément actif */
:deep(.el-menu-item.is-active) {
  background-color: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-weight: 600;
}

:deep(.el-sub-menu.is-active > .el-sub-menu__title) {
  color: var(--el-color-primary);
  font-weight: 600;
}

.sidebar-footer {
  padding: 8px;
  border-top: 1px solid var(--el-border-color-light);
}

.logout-btn {
  width: 100%;
  color: var(--el-color-danger);
}

.logout-btn:hover {
  background: var(--el-color-danger-light-9);
}
</style>
