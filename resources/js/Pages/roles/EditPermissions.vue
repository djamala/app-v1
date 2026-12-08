<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'

const props = defineProps({
  role: Object, // { id, name }
  groups: Array, // [{ module, permissions: [{ id, name, action }] }]
  assigned: Array // [1, 2, 3]
})

const form = useForm({
  permissions: [...props.assigned]
})

const search = ref('')

/* ---------- Filtrage par recherche ---------- */
const filteredGroups = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return props.groups
  return props.groups
    .map((group) => ({
      ...group,
      permissions: group.permissions.filter((p) => p.name.toLowerCase().includes(q))
    }))
    .filter((group) => group.permissions.length > 0)
})

/* ---------- État "tout sélectionner" global ---------- */
const allIds = computed(() => filteredGroups.value.flatMap((g) => g.permissions.map((p) => p.id)))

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
const groupState = (group) => {
  const ids = group.permissions.map((p) => p.id)
  const selected = ids.filter((id) => form.permissions.includes(id)).length
  return {
    all: selected === ids.length && ids.length > 0,
    some: selected > 0 && selected < ids.length,
    count: selected,
    total: ids.length
  }
}

const toggleGroup = (group, value) => {
  const ids = group.permissions.map((p) => p.id)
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

/* ---------- Total sélectionné ---------- */
const totalSelected = computed(() => form.permissions.length)
const totalAvailable = computed(() => props.groups.reduce((acc, g) => acc + g.permissions.length, 0))

/* ---------- Actions ---------- */
const submit = () => {
  form.put(route('roles.permissions.update', props.role.id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success('Permissions mises à jour avec succès'),
    onError: () => ElMessage.error('Impossible de mettre à jour les permissions')
  })
}

const cancel = () => router.visit(route('roles.index'))

/* ---------- Badge par action ---------- */
const actionColor = (action) => {
  switch (action) {
    case 'list':
      return 'info'
    case 'create':
      return 'success'
    case 'edit':
      return 'warning'
    case 'delete':
      return 'danger'
    default:
      return ''
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Permissions du rôle ${role.name}`" />

  <ElCard
    shadow="never"
    class="data-table-card"
  >
    <!-- En-tête -->
    <template #header>
      <div class="card-header">
        <div class="card-header__title">
          <h2>Permissions du rôle « {{ role.name }} »</h2>
          <span class="card-header__count"> {{ totalSelected }} / {{ totalAvailable }} sélectionnée(s) </span>
        </div>
        <div class="card-header__actions">
          <ElButton @click="cancel">Annuler</ElButton>
          <ElButton
            type="primary"
            :loading="form.processing"
            @click="submit"
          >
            <AppIcon
              icon="ri:save-line"
              style="margin-right: 4px"
            />
            Enregistrer
          </ElButton>
        </div>
      </div>
    </template>

    <!-- Barre d'outils -->
    <div class="toolbar">
      <ElInput
        v-model="search"
        placeholder="Rechercher une permission (ex: users.edit)..."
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
      <ElCheckbox
        v-model="isAllChecked"
        :indeterminate="isIndeterminate"
      >
        Tout sélectionner ({{ filteredGroups.length }} module(s))
      </ElCheckbox>
      <ElButton
        link
        type="primary"
        @click="form.permissions = []"
      >
        Tout désélectionner
      </ElButton>
    </div>

    <!-- État vide -->
    <ElEmpty
      v-if="!filteredGroups.length"
      description="Aucune permission trouvée"
      :image-size="80"
    />

    <!-- Groupes par module -->
    <div
      v-else
      class="modules-list"
    >
      <div
        v-for="group in filteredGroups"
        :key="group.module"
        class="module-card"
      >
        <!-- En-tête du module -->
        <div class="module-card__header">
          <ElCheckbox
            :model-value="groupState(group).all"
            :indeterminate="groupState(group).some"
            @change="(val) => toggleGroup(group, val)"
          >
            <span class="module-card__title">{{ group.module }}</span>
          </ElCheckbox>
          <span class="module-card__count"> {{ groupState(group).count }} / {{ groupState(group).total }} </span>
        </div>

        <!-- Actions du module -->
        <div class="module-card__actions">
          <label
            v-for="perm in group.permissions"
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
              {{ perm.action }}
            </ElTag>
          </label>
        </div>
      </div>
    </div>

    <!-- Erreurs -->
    <div
      v-if="form.errors.permissions"
      class="form-error"
    >
      {{ form.errors.permissions }}
    </div>

    <!-- Pied de page -->
    <div class="footer-actions">
      <ElButton @click="cancel">Annuler</ElButton>
      <ElButton
        type="primary"
        :loading="form.processing"
        @click="submit"
      >
        <AppIcon
          icon="ri:save-line"
          style="margin-right: 4px"
        />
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
  padding: 12px 14px;
  background: var(--el-bg-color);
}

.data-table-card .module-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 10px;
  margin-bottom: 10px;
  border-bottom: 1px dashed var(--el-border-color-lighter);
  flex-wrap: wrap;
}

.data-table-card .module-card__title {
  font-weight: 600;
  font-size: 15px;
  color: var(--el-text-color-primary);
  text-transform: capitalize;
}

.data-table-card .module-card__count {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  padding: 2px 8px;
  background: var(--el-fill-color);
  border-radius: 999px;
}

.data-table-card .module-card__actions {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 8px;
}

/* ---------- Élément permission ---------- */
.data-table-card .permission-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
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

  .data-table-card .module-card__actions {
    grid-template-columns: 1fr 1fr;
  }

  .data-table-card .footer-actions .el-button {
    flex: 1;
  }
}
</style>
