<script setup>
import { Head, router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { debounce } from 'lodash'

import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
  permissions: Object,
  filters: Object
})

const search = ref(props.filters.search || '')
const perPage = ref(Number(props.filters.per_page) || 10)
const sortField = ref(props.filters.sort || 'id')
const sortDirection = ref(props.filters.direction || 'desc')
const loading = ref(false)

/* ---------- Responsive ---------- */
const width = ref(typeof window !== 'undefined' ? window.innerWidth : 1200)
const onResize = () => (width.value = window.innerWidth)
onMounted(() => window.addEventListener('resize', onResize))
onBeforeUnmount(() => window.removeEventListener('resize', onResize))

const isMobile = computed(() => width.value < 768)
const paginationLayout = computed(() => (isMobile.value ? 'prev, pager, next' : 'total, sizes, prev, pager, next, jumper'))

/* ---------- Données ---------- */
const query = (extra = {}) => ({
  search: search.value || undefined,
  sort: sortField.value,
  direction: sortDirection.value,
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}, options = {}) => {
  router.get(route('permissions.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onStart: () => (loading.value = true),
    onFinish: () => (loading.value = false),
    ...options
  })
}

const handleSearch = debounce(() => visit({ page: 1 }), 300)

const handleCurrentChange = (page) => visit({ page })

const handleSizeChange = (size) => {
  perPage.value = size
  visit({ page: 1 })
}

const handleSortChange = ({ prop, order }) => {
  if (!order) {
    sortField.value = 'id'
    sortDirection.value = 'desc'
  } else {
    sortField.value = prop
    sortDirection.value = order === 'ascending' ? 'asc' : 'desc'
  }
  visit({ page: 1 })
}

const defaultSort = computed(() => ({
  prop: sortField.value,
  order: sortDirection.value === 'asc' ? 'ascending' : 'descending'
}))

/* ---------- Actions ---------- */
const deletePermission = async (id) => {
  try {
    await ElMessageBox.alert('Cette action est irréversible. Voulez-vous vraiment supprimer cette permission ?', 'Confirmation', {
      confirmButtonText: 'Supprimer',
      cancelButtonText: 'Annuler',
      type: 'warning'
    })
  } catch {
    return
  }

  router.delete(route('permissions.destroy', id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success('Permission supprimée avec succès'),
    onError: () => ElMessage.error('Impossible de supprimer cette permission')
  })
}

const handleAction = (command, row) => {
  if (command === 'edit') {
    router.visit(route('permissions.edit', row.id))
  } else if (command === 'delete') {
    deletePermission(row.id)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Permissions" />

  <ElCard
    shadow="never"
    class="data-table-card"
  >
    <!-- En-tête -->
    <template #header>
      <div class="card-header">
        <div class="card-header__title">
          <h2>Liste des permissions</h2>
          <span class="card-header__count">{{ permissions.total }} au total</span>
        </div>
        <ElButton
          type="primary"
          :class="{ 'is-block': isMobile }"
          @click="router.visit(route('permissions.create'))"
        >
          <AppIcon
            icon="ri:add-line"
            style="margin-right: 4px"
          />
          Nouvelle permission
        </ElButton>
      </div>
    </template>

    <!-- Barre d'outils -->
    <div class="toolbar">
      <ElInput
        v-model="search"
        placeholder="Rechercher une permission..."
        class="toolbar__search"
        clearable
        @input="handleSearch"
        @clear="handleSearch"
      >
        <template #prefix>
          <AppIcon icon="ri:search-line" />
        </template>
      </ElInput>
    </div>

    <!-- Desktop / tablette : tableau scrollable horizontalement -->
    <div
      v-if="!isMobile"
      class="table-wrapper"
    >
      <ElTable
        v-loading="loading"
        :data="permissions.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucune permission trouvée"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="id"
          label="ID"
          width="90"
          sortable="custom"
        />

        <ElTableColumn
          prop="name"
          label="Nom"
          min-width="240"
          sortable="custom"
        >
          <template #default="{ row }">
            <span class="permission-name">{{ row.name }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="roles_count"
          label="Nombre de rôles"
          width="160"
          align="center"
          sortable="custom"
        >
          <template #default="{ row }">
            <ElTag
              type="info"
              effect="light"
              round
            >
              {{ row.roles_count ?? 0 }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Actions"
          width="130"
          align="center"
          fixed="right"
        >
          <template #default="{ row }">
            <ElDropdown
              trigger="click"
              @command="(command) => handleAction(command, row)"
            >
              <ElButton size="small">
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
        </ElTableColumn>
      </ElTable>
    </div>

    <!-- Mobile : liste de cartes -->
    <div
      v-else
      v-loading="loading"
      class="mobile-list"
    >
      <ElEmpty
        v-if="!permissions.data.length"
        description="Aucune permission trouvée"
        :image-size="80"
      />
      <div
        v-for="row in permissions.data"
        :key="row.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <span class="permission-name">{{ row.name }}</span>
          <div class="mobile-item__meta">
            <span>#{{ row.id }}</span>
            <ElTag
              size="small"
              type="info"
              effect="light"
              round
            >
              {{ row.roles_count ?? 0 }} rôle(s)
            </ElTag>
          </div>
        </div>
        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, row)"
        >
          <ElButton
            circle
            size="small"
          >
            <AppIcon icon="ri:more-2-fill" />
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
      </div>
    </div>

    <!-- Pagination -->
    <div class="pagination-container">
      <ElPagination
        background
        :size="isMobile ? 'small' : 'default'"
        :pager-count="isMobile ? 5 : 7"
        :layout="paginationLayout"
        :total="permissions.total"
        :page-size="perPage"
        :current-page="permissions.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>
</template>

<style scoped>
/* ==========================================================
   Style global des listes / datatables
   ========================================================== */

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

/* ---------- Barre d'outils ---------- */
.data-table-card .toolbar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 16px;
}

.data-table-card .toolbar__search {
  width: 280px;
}

/* ---------- Tableau scrollable horizontalement ---------- */
.data-table-card .table-wrapper {
  width: 100%;
  max-width: 100%;
  min-width: 0;
  overflow-x: auto;
  overflow-y: hidden;
  -webkit-overflow-scrolling: touch;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
}

/* Barre de scroll personnalisée (WebKit) */
.data-table-card .table-wrapper::-webkit-scrollbar {
  height: 8px;
}

.data-table-card .table-wrapper::-webkit-scrollbar-thumb {
  background: var(--el-border-color);
  border-radius: 4px;
}

.data-table-card .table-wrapper::-webkit-scrollbar-thumb:hover {
  background: var(--el-border-color-darker);
}

/*
 * Important : on force une largeur minimale supérieure à la somme
 * des colonnes (90 + 240 + 160 + 130 = 620px) pour garantir le scroll
 * horizontal quand le viewport est plus étroit, et empêcher la
 * superposition du header.
 */
.data-table-card .table-wrapper .el-table {
  --el-table-header-bg-color: var(--el-fill-color-light);
  min-width: 660px !important;
}

/* Empêche les libellés du header de se couper / se superposer */
.data-table-card .table-wrapper .el-table th.el-table__cell {
  white-space: nowrap;
}

/* Tronque proprement le contenu trop long dans les cellules */
.data-table-card .table-wrapper .el-table .cell {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.data-table-card .table-wrapper .table-header {
  font-weight: 600;
  color: var(--el-text-color-primary);
  background-color: var(--el-fill-color-light) !important;
}

.data-table-card .table-wrapper .el-table__inner-wrapper::before {
  display: none;
}

.data-table-card .permission-name {
  font-weight: 500;
  color: var(--el-text-color-primary);
}

/* ---------- Liste mobile ---------- */
.data-table-card .mobile-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-height: 80px;
}

.data-table-card .mobile-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 10px;
  background: var(--el-bg-color);
}

.data-table-card .mobile-item__main {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.data-table-card .mobile-item__main .permission-name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.data-table-card .mobile-item__meta {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

/* ---------- Pagination ---------- */
.data-table-card .pagination-container {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
  padding: 10px 0 0;
  overflow-x: auto;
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

  .data-table-card .card-header .is-block {
    width: 100%;
  }

  .data-table-card .toolbar {
    justify-content: stretch;
  }

  .data-table-card .toolbar__search {
    width: 100%;
  }

  .data-table-card .pagination-container {
    justify-content: center;
  }
}
</style>
