<script setup>
import { Head, router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { debounce } from 'lodash'
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import UserForm from './UserForm.vue'

const props = defineProps({
  users: Object,
  roles: Array,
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
  router.get(route('users.index'), query(extra), {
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

/* ---------- Modal CRUD ---------- */
const dialogVisible = ref(false)
const editingUser = ref(null) // null = création
const formRef = ref(null)

const openCreate = () => {
  editingUser.value = null
  dialogVisible.value = true
  nextTick(() => formRef.value?.form?.reset?.())
}

const openEdit = (row) => {
  editingUser.value = row
  dialogVisible.value = true
}

const closeDialog = () => {
  dialogVisible.value = false
  // reset après animation de fermeture
  setTimeout(() => {
    editingUser.value = null
    formRef.value?.form?.reset?.()
    formRef.value?.form?.clearErrors?.()
  }, 200)
}

const onSuccess = () => {
  dialogVisible.value = false
  ElMessage.success(editingUser.value ? 'Utilisateur mis à jour' : 'Utilisateur créé avec succès')
  setTimeout(() => {
    editingUser.value = null
    formRef.value?.form?.reset?.()
    formRef.value?.form?.clearErrors?.()
  }, 200)
}

// Soumission déclenchée depuis le footer du dialog
const submitFromDialog = () => {
  formRef.value?.submit?.()
}

/* ---------- Actions ---------- */
const deleteUser = async (id) => {
  try {
    await ElMessageBox.alert('Cette action est irréversible. Voulez-vous vraiment supprimer cet utilisateur ?', 'Confirmation', {
      confirmButtonText: 'Supprimer',
      cancelButtonText: 'Annuler',
      type: 'warning'
    })
  } catch {
    return
  }

  router.delete(route('users.destroy', id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success('Utilisateur supprimé avec succès'),
    onError: () => ElMessage.error('Impossible de supprimer cet utilisateur')
  })
}

const handleAction = (command, row) => {
  if (command === 'edit') openEdit(row)
  else if (command === 'delete') deleteUser(row.id)
}

/* ---------- Avatar helpers ---------- */
const initials = (name) =>
  (name || '')
    .split(' ')
    .map((p) => p[0])
    .filter(Boolean)
    .slice(0, 2)
    .join('')
    .toUpperCase()

const avatarColor = (name) => {
  const colors = ['#409eff', '#67c23a', '#e6a23c', '#f56c6c', '#909399', '#8e44ad', '#16a085']
  let hash = 0
  for (const ch of name || '') hash = (hash * 31 + ch.charCodeAt(0)) >>> 0
  return colors[hash % colors.length]
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Utilisateurs" />

  <ElCard
    shadow="never"
    class="data-table-card"
  >
    <template #header>
      <div class="card-header">
        <div class="card-header__title">
          <h2>Liste des utilisateurs</h2>
          <span class="card-header__count">{{ users.total }} au total</span>
        </div>
        <ElButton
          type="primary"
          :class="{ 'is-block': isMobile }"
          @click="openCreate"
        >
          <AppIcon
            icon="ri:user-add-line"
            style="margin-right: 4px"
          />
          Nouvel utilisateur
        </ElButton>
      </div>
    </template>

    <div class="toolbar">
      <ElInput
        v-model="search"
        placeholder="Rechercher par nom ou email..."
        class="toolbar__search"
        clearable
        @input="handleSearch"
        @clear="handleSearch"
      >
        <template #prefix><AppIcon icon="ri:search-line" /></template>
      </ElInput>
    </div>

    <!-- Desktop -->
    <div
      v-if="!isMobile"
      class="table-wrapper"
    >
      <ElTable
        v-loading="loading"
        :data="users.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucun utilisateur trouvé"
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
          min-width="220"
          sortable="custom"
        >
          <template #default="{ row }">
            <div class="user-cell">
              <div
                class="user-avatar"
                :style="{ background: avatarColor(row.name) }"
              >
                {{ initials(row.name) }}
              </div>
              <span class="user-name">{{ row.name }}</span>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="email"
          label="Email"
          min-width="240"
          sortable="custom"
        >
          <template #default="{ row }">
            <span class="user-email">{{ row.email }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Rôles"
          min-width="200"
        >
          <template #default="{ row }">
            <div class="roles-tags">
              <ElTag
                v-for="role in row.roles"
                :key="role.id"
                size="small"
                type="primary"
                effect="light"
                round
                >{{ role.name }}</ElTag
              >
              <span
                v-if="!row.roles?.length"
                class="muted"
                >Aucun rôle</span
              >
            </div>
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
              @command="(c) => handleAction(c, row)"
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

    <!-- Mobile -->
    <div
      v-else
      v-loading="loading"
      class="mobile-list"
    >
      <ElEmpty
        v-if="!users.data.length"
        description="Aucun utilisateur trouvé"
        :image-size="80"
      />
      <div
        v-for="row in users.data"
        :key="row.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="user-cell">
            <div
              class="user-avatar"
              :style="{ background: avatarColor(row.name) }"
            >
              {{ initials(row.name) }}
            </div>
            <div class="user-cell__info">
              <span class="user-name">{{ row.name }}</span>
              <span class="user-email">{{ row.email }}</span>
            </div>
          </div>
          <div class="mobile-item__meta">
            <span>#{{ row.id }}</span>
            <ElTag
              v-for="role in row.roles"
              :key="role.id"
              size="small"
              type="primary"
              effect="light"
              round
              >{{ role.name }}</ElTag
            >
          </div>
        </div>
        <ElDropdown
          trigger="click"
          @command="(c) => handleAction(c, row)"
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
        :total="users.total"
        :page-size="perPage"
        :current-page="users.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>

  <!-- ================= MODAL CRUD ================= -->
  <ElDialog
    v-model="dialogVisible"
    :title="editingUser ? `Éditer ${editingUser.name}` : 'Nouvel utilisateur'"
    :width="isMobile ? '95%' : '720px'"
    :close-on-click-modal="false"
    :close-on-press-escape="!formRef?.form?.processing"
    :show-close="!formRef?.form?.processing"
    destroy-on-close
    class="user-dialog"
    @closed="closeDialog"
  >
    <UserForm
      ref="formRef"
      :user="editingUser"
      :roles="roles"
      hide-actions
      @success="onSuccess"
    />

    <template #footer>
      <div class="dialog-footer">
        <ElButton
          :disabled="formRef?.form?.processing"
          @click="dialogVisible = false"
        >
          Annuler
        </ElButton>
        <ElButton
          type="primary"
          :loading="formRef?.form?.processing"
          @click="submitFromDialog"
        >
          <AppIcon
            :icon="editingUser ? 'ri:save-line' : 'ri:user-add-line'"
            style="margin-right: 6px"
          />
          {{ editingUser ? 'Enregistrer' : "Créer l'utilisateur" }}
        </ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<style scoped>
/* ... (garde exactement les styles de ton Index Permissions + les ajouts Users) ... */
.data-table-card {
  border-radius: 12px;
}
.data-table-card .el-card__header {
  padding: 16px 20px;
}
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

.data-table-card .toolbar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 16px;
}
.data-table-card .toolbar__search {
  width: 280px;
}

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
.data-table-card .table-wrapper::-webkit-scrollbar {
  height: 8px;
}
.data-table-card .table-wrapper::-webkit-scrollbar-thumb {
  background: var(--el-border-color);
  border-radius: 4px;
}
.data-table-card .table-wrapper .el-table {
  --el-table-header-bg-color: var(--el-fill-color-light);
  min-width: 880px !important;
}
.data-table-card .table-wrapper .el-table th.el-table__cell {
  white-space: nowrap;
}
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

.user-cell {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}
.user-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  color: #fff;
  font-size: 12px;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.user-cell__info {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.user-name {
  font-weight: 500;
  color: var(--el-text-color-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.user-email {
  font-size: 13px;
  color: var(--el-text-color-secondary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.roles-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}
.muted {
  color: var(--el-text-color-secondary);
  font-size: 12px;
  font-style: italic;
}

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
  gap: 8px;
  min-width: 0;
  flex: 1;
}
.data-table-card .mobile-item__meta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.data-table-card .pagination-container {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
  padding: 10px 0 0;
  overflow-x: auto;
}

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

/* ================= Dialog footer ================= */
.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}
@media (max-width: 767px) {
  .dialog-footer {
    flex-direction: column-reverse;
  }
  .dialog-footer .el-button {
    width: 100%;
    margin-left: 0;
  }
}
</style>
