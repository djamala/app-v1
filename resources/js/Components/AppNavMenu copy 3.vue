<script setup>
import { nav } from '@/Configs/nav'
import { computed, ref, watch } from 'vue'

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

// const resolveHref = (item) => {
//   if (item.route && typeof route === 'function') {
//     try {
//       return route(item.route)
//     } catch {
//       return item.href ?? '#'
//     }
//   }
//   return item.href ?? '#'
// }

const resolveHref = (item) => {
  if (item.href) return item.href
  if (item.route && typeof route === 'function') {
    // 1. Route directe (ex: 'dashboard', 'profile.edit')
    try {
      return route(item.route)
    } catch {
      // 2. Fallback sur '.index' (ex: 'roles' → 'roles.index')
      try {
        return route(item.route + '.index')
      } catch {
        return '#'
      }
    }
  }
  return '#'
}

const activeMenu = ref('')
const openedMenus = ref([])

/**
 * Vérifie si l'item correspond à l'URL courante.
 * - route nommée : utilise Ziggy avec wildcard pour matcher les sous-routes
 *   (ex: 'roles' matche roles.index, roles.create, roles.permissions…)
 * - href : match exact OU préfixe (ex: /roles matche /roles/2/permissions)
 */
// const matchesCurrent = (item) => {
//   // 1. Route nommée avec wildcard Ziggy
//   if (item.route && typeof route === 'function') {
//     // route().current('roles.*') matche roles.index, roles.create, roles.permissions…
//     if (route().current(item.route) || route().current(item.route + '.*')) {
//       return true
//     }
//   }

//   // 2. Match par href
//   const href = resolveHref(item)
//   if (href && href !== '#') {
//     // exact
//     if (href === page.url) return true
//     // préfixe : /roles doit matcher /roles/2/permissions
//     if (page.url === href || page.url.startsWith(href + '/')) return true
//   }

//   return false
// }

const matchesCurrent = (item) => {
  if (item.route && typeof route === 'function') {
    if (
      route().current(item.route) || // route exacte (dashboard, profile.edit)
      route().current(item.route + '.*') || // sous-routes (roles.*)
      route().current(item.route + '.index') // ressource index (roles.index)
    ) {
      return true
    }
  }

  const href = resolveHref(item)
  if (href && href !== '#') {
    if (href === page.url) return true
    if (page.url.startsWith(href + '/')) return true
  }

  return false
}

const findActiveMenu = () => {
  // 1. Chercher d'abord un match parmi les features (plus spécifique)
  for (const group of visibleNav.value) {
    if (group.features && group.features.length > 0) {
      for (const feature of group.features) {
        if (matchesCurrent(feature)) {
          return resolveHref(feature)
        }
      }
    }
    // 2. Puis les groupes directs
    if (matchesCurrent(group)) {
      return resolveHref(group)
    }
  }
  return page.url
}

const updateActive = () => {
  activeMenu.value = findActiveMenu()

  for (const group of visibleNav.value) {
    if (group.features && group.features.length > 0) {
      const hasActiveChild = group.features.some((f) => matchesCurrent(f))
      if (hasActiveChild) {
        openedMenus.value = [group.key]
        return
      }
    }
  }
  openedMenus.value = []
}

watch(
  () => page.url,
  () => {
    updateActive()
  },
  { immediate: true }
)

const handleSelect = (index) => {
  activeMenu.value = index
  router.visit(index)
  layout.closeMobile()
}

const handleOpen = (index) => {
  openedMenus.value = [index]
}

const handleClose = (index) => {
  openedMenus.value = openedMenus.value.filter((i) => i !== index)
}

const logout = () => {
  router.post(route('logout'))
  layout.closeMobile()
}

// const matchScore = (item) => {
//   if (!matchesCurrent(item)) return 0
//   // route exacte = score max
//   if (item.route && route().current(item.route)) return 3
//   // route index explicite
//   if (item.route && route().current(item.route + '.index')) return 2
//   // wildcard
//   if (item.route && route().current(item.route + '.*')) return 1
//   // href exact
//   if (resolveHref(item) === page.url) return 2
//   // href préfixe
//   return 1
// }
</script>

<template>
  <div class="custom-sidebar">
    <ElMenu
      :default-active="activeMenu"
      :default-openeds="openedMenus"
      :collapse="isCollapsed"
      :collapse-transition="false"
      unique-opened
      class="el-menu-vertical"
      @select="handleSelect"
      @open="handleOpen"
      @close="handleClose"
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

:deep(.el-sub-menu__title .menu-icon),
:deep(.el-menu-item .menu-icon) {
  flex-shrink: 0;
  width: 18px;
  height: 18px;
}

:deep(.el-sub-menu__title span),
:deep(.el-menu-item span) {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
