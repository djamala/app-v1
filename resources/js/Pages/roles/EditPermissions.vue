<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'

const props = defineProps({
  role: Object,
  // [{ module, module_label, features: [{ feature, feature_label, permissions: [{ id, name, action, action_label }] }] }]
  groups: Array,
  assigned: Array
})

const form = useForm({
  permissions: [...props.assigned]
})

const search = ref('')
const collapsedModules = ref(new Set())

/* ---------- Filtrage par recherche (module + feature + permission) ---------- */
const filteredGroups = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return props.groups

  return props.groups
    .map((group) => {
      // Filtrer les features
      const features = group.features
        .map((feature) => {
          // Cas 1 : match sur le nom de la feature ou du module → on garde toutes ses permissions
          const matchModule = group.module.toLowerCase().includes(q)
          const matchFeature = feature.feature.toLowerCase().includes(q) ||
                               (feature.feature_label || '').toLowerCase().includes(q)

          if (matchModule || matchFeature) {
            return { ...feature }
          }

          // Cas 2 : filtrer les permissions
          const permissions = feature.permissions.filter((p) =>
            p.name.toLowerCase().includes(q) ||
            (p.action_label || '').toLowerCase().includes(q)
          )

          return permissions.length ? { ...feature, permissions } : null
        })
        .filter(Boolean)

      return features.length ? { ...group, features } : null
    })
    .filter(Boolean)
})

/* ---------- Toutes les permissions visibles (filtrées) ---------- */
const allIds = computed(() =>
  filteredGroups.value.flatMap((g) =>
    g.features.flatMap((f) => f.permissions.map((p) => p.id))
  )
)

const isAllChecked = computed({
  get: () => {
    if (!allIds.value.length) return false
    return allIds.value.every((id) => form.permissions.includes(id))
  },
  set: (value) => {
    if (value) {
      form.permissions = [...new Set([...form.permissions, ...allIds.value])]
    } else {
      form.permissions = form.permissions.filter((id) => !allIds.value.includes(id))
    }
  }
})

const isIndeterminate = computed(() => {
  if (!allIds.value.length) return false
  const count = allIds.value.filter((id) => form.permissions.includes(id)).length
  return count > 0 && count < allIds.value.length
})

/* ---------- État par module ---------- */
const moduleState = (group) => {
  const ids = group.features.flatMap((f) => f.permissions.map((p) => p.id))
  const selected = ids.filter((id) => form.permissions.includes(id)).length
  return {
    all: selected === ids.length && ids.length > 0,
    some: selected > 0 && selected < ids.length,
    count: selected,
    total: ids.length
  }
}

const toggleModule = (group, value) => {
  const ids = group.features.flatMap((f) => f.permissions.map((p) => p.id))
  if (value) {
    form.permissions = [...new Set([...form.permissions, ...ids])]
  } else {
    form.permissions = form.permissions.filter((id) => !ids.includes(id))
  }
}

/* ---------- État par feature ---------- */
const featureState = (feature) => {
  const ids = feature.permissions.map((p) => p.id)
  const selected = ids.filter((id) => form.permissions.includes(id)).length
  return {
    all: selected === ids.length && ids.length > 0,
    some: selected > 0 && selected < ids.length,
    count: selected,
    total: ids.length
  }
}

const toggleFeature = (feature, value) => {
  const ids = feature.permissions.map((p) => p.id)
  if (value) {
    form.permissions = [...new Set([...form.permissions, ...ids])]
  } else {
    form.permissions = form.permissions.filter((id) => !ids.includes(id))
  }
}

/* ---------- Toggle d'une permission ---------- */
const togglePermission = (id, checked) => {
  if (checked) {
    if (!form.permissions.includes(id)) form.permissions.push(id)
  } else {
    form.permissions = form.permissions.filter((pid) => pid !== id)
  }
}

/* ---------- Replier / déplier un module ---------- */
const toggleCollapse = (moduleKey) => {
  const set = new Set(collapsedModules.value)
  if (set.has(moduleKey)) set.delete(moduleKey)
  else set.add(moduleKey)
  collapsedModules.value = set
}

const isCollapsed = (moduleKey) => collapsedModules.value.has(moduleKey)

/* ---------- Totaux ---------- */
const totalSelected = computed(() => form.permissions.length)
const totalAvailable = computed(() =>
  props.groups.reduce(
    (acc, g) => acc + g.features.reduce((a, f) => a + f.permissions.length, 0),
    0
  )
)

/* ---------- Actions ---------- */
const submit = () => {
  form.put(route('roles.permissions.update', props.role.id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success('Permissions mises à jour avec succès'),
    onError: () => ElMessage.error('Impossible de mettre à jour les permissions')
  })
}

const cancel = () => router.visit(route('roles.index'))

/* ---------- Couleur du badge par action ---------- */
const actionColor = (action) => {
  switch (action) {
    case 'view':
      return 'info'
    case 'create':
      return 'success'
    case 'update':
    case 'edit':
      return 'warning'
    case 'delete':
      return 'danger'
    case 'validate':
    case 'assign':
      return 'primary'
    case 'export':
    case 'print':
      return 'info'
    case 'import':
      return 'success'
    default:
      return ''
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Permissions du rôle ${role.name}`" />

  <ElCard shadow="never" class="data-table-card">
    <!-- En-tête -->
    <template #header>
      <div class="card-header">
        <div class="card-header__title">
          <h2>Permissions du rôle « {{ role.name }} »</h2>
          <span class="card-header__count">
            {{ totalSelected }} / {{ totalAvailable }} sélectionnée(s)
          </span>
        </div>
        <div class="card-header__actions">
          <ElButton @click="cancel">Annuler</ElButton>
          <ElButton type="primary" :loading="form.processing" @click="submit">
            <AppIcon icon="ri:save-line" style="margin-right: 4px" />
            Enregistrer
          </ElButton>
        </div>
      </div>
    </template>

    <!-- Barre d'outils -->
    <div class="toolbar">
      <ElInput
        v-model="search"
        placeholder="Rechercher (ex: ventes.create, produits...)"
        class="toolbar__search"
        clearable
      >
        <template #prefix>
          <AppIcon icon="ri:search-line" />
        </template>
      </ElInput>
    </div>

    <!-- Barre "Tout sélectionner" -->
    <div class="select-all-bar">
      <ElCheckbox v-model="isAllChecked" :indeterminate="isIndeterminate">
        Tout sélectionner ({{ filteredGroups.length }} module(s))
      </ElCheckbox>
      <ElButton link type="primary" @click="form.permissions = []">
        Tout désélectionner
      </ElButton>
    </div>

    <!-- État vide -->
    <ElEmpty
      v-if="!filteredGroups.length"
      description="Aucune permission trouvée"
      :image-size="80"
    />

    <!-- Liste des modules -->
    <div v-else class="modules-list">
      <div v-for="group in filteredGroups" :key="group.module" class="module-card">
        <!-- En-tête du module -->
        <div class="module-card__header">
          <div class="module-card__header-left">
            <ElButton link class="collapse-btn" @click="toggleCollapse(group.module)">
              <AppIcon
                :icon="isCollapsed(group.module) ? 'ri:arrow-right-s-line' : 'ri:arrow-down-s-line'"
              />
            </ElButton>
            <ElCheckbox
              :model-value="moduleState(group).all"
              :indeterminate="moduleState(group).some"
              @change="(val) => toggleModule(group, val)"
            >
              <span class="module-card__title">
                {{ group.module_label || group.module }}
              </span>
            </ElCheckbox>
          </div>
          <span class="module-card__count">
            {{ moduleState(group).count }} / {{ moduleState(group).total }}
          </span>
        </div>

        <!-- Features du module -->
        <div v-show="!isCollapsed(group.module)" class="features-list">
          <div
            v-for="feature in group.features"
            :key="feature.feature"
            class="feature-block"
          >
            <!-- En-tête feature -->
            <div class="feature-block__header">
              <ElCheckbox
                :model-value="featureState(feature).all"
                :indeterminate="featureState(feature).some"
                @change="(val) => toggleFeature(feature, val)"
              >
                <span class="feature-block__title">
                  {{ feature.feature_label || feature.feature }}
                </span>
              </ElCheckbox>
              <span class="feature-block__count">
                {{ featureState(feature).count }} / {{ featureState(feature).total }}
              </span>
            </div>

            <!-- Actions de la feature -->
            <div class="feature-block__actions">
              <label
                v-for="perm in feature.permissions"
                :key="perm.id"
                class="permission-item"
                :class="{ 'is-checked': form.permissions.includes(perm.id) }"
              >
                <ElCheckbox
                  :model-value="form.permissions.includes(perm.id)"
                  @change="(val) => togglePermission(perm.id, val)"
                />
                <ElTag
                  :type="actionColor(perm.action)"
                  effect="light"
                  size="small"
                  round
                >
                  {{ perm.action_label || perm.action }}
                </ElTag>
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Erreurs -->
    <div v-if="form.errors.permissions" class="form-error">
      {{ form.errors.permissions }}
    </div>

    <!-- Pied de page -->
    <div class="footer-actions">
      <ElButton @click="cancel">Annuler</ElButton>
      <ElButton type="primary" :loading="form.processing" @click="submit">
        <AppIcon icon="ri:save-line" style="margin-right: 4px" />
        Enregistrer les permissions
      </ElButton>
    </div>
  </ElCard>
</template>


<style scoped>
/* ---------- Carte ---------- */
.data-table-card {
  border-radius: 12px;
}

.data-table-card .el-card__header {
  padding: 16px 20px;
}

/* ---------- En-tête ---------- */
.data-table-card .card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.data-table-card .card-header__title {
  display: flex;
  align-items: baseline;
  gap: 10px;
}

.data-table-card .card-header__title h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.data-table-card .card-header__count {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.data-table-card .card-header__actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

/* ---------- Barre d'outils ---------- */
.data-table-card .toolbar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 16px;
}

.data-table-card .toolbar__search {
  width: 320px;
}

/* ---------- Barre "Tout sélectionner" ---------- */
.data-table-card .select-all-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 12px;
  margin-bottom: 16px;
  background: var(--el-fill-color-light);
  border-radius: 8px;
  flex-wrap: wrap;
}

/* ---------- Liste des modules ---------- */
.data-table-card .modules-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.data-table-card .module-card {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 10px;
  background: var(--el-bg-color);
  overflow: hidden;
}

.data-table-card .module-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 14px;
  background: var(--el-fill-color-light);
  flex-wrap: wrap;
}

.data-table-card .module-card__header-left {
  display: flex;
  align-items: center;
  gap: 4px;
}

.data-table-card .collapse-btn {
  padding: 0;
  height: auto;
}

.data-table-card .module-card__title {
  font-weight: 600;
  font-size: 15px;
  color: var(--el-text-color-primary);
}

.data-table-card .module-card__count {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  padding: 2px 8px;
  background: var(--el-bg-color);
  border-radius: 999px;
}

/* ---------- Features ---------- */
.data-table-card .features-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 14px;
}

.data-table-card .feature-block {
  border-left: 3px solid var(--el-color-primary-light-7);
  padding-left: 12px;
}

.data-table-card .feature-block__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 8px;
}

.data-table-card .feature-block__title {
  font-weight: 500;
  font-size: 14px;
  color: var(--el-text-color-regular);
}

.data-table-card .feature-block__count {
  font-size: 11px;
  color: var(--el-text-color-secondary);
}

.data-table-card .feature-block__actions {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 8px;
}

/* ---------- Élément permission ---------- */
.data-table-card .permission-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 10px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
  background: var(--el-bg-color);
}

.data-table-card .permission-item:hover {
  border-color: var(--el-color-primary-light-5);
  background: var(--el-color-primary-light-9);
}

.data-table-card .permission-item.is-checked {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}

.data-table-card .permission-item .el-tag {
  text-transform: capitalize;
}

/* ---------- Erreur ---------- */
.data-table-card .form-error {
  margin-top: 12px;
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--el-color-danger-light-9);
  color: var(--el-color-danger);
  font-size: 13px;
}

/* ---------- Pied de page ---------- */
.data-table-card .footer-actions {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  flex-wrap: wrap;
}

/* ---------- Responsive ---------- */
@media (max-width: 767px) {
  .data-table-card .el-card__header,
  .data-table-card .el-card__body {
    padding: 12px;
  }

  .data-table-card .card-header {
    flex-direction: column;
    align-items: stretch;
  }

  .data-table-card .card-header__actions {
    justify-content: stretch;
  }

  .data-table-card .card-header__actions .el-button {
    flex: 1;
  }

  .data-table-card .toolbar {
    justify-content: stretch;
  }

  .data-table-card .toolbar__search {
    width: 100%;
  }

  .data-table-card .feature-block__actions {
    grid-template-columns: 1fr 1fr;
  }

  .data-table-card .footer-actions .el-button {
    flex: 1;
  }
}
</style>
