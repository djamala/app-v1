<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import MoyenPaiementFormDialog from './MoyenPaiementFormDialog.vue'

const props = defineProps({
  moyens: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const perPage = ref(Number(props.filters?.per_page) || 25)
const sortField = ref(props.filters?.sort || 'created_at')
const sortDirection = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedMoyens = ref(props.moyens)

watch(
  () => props.moyens,
  (newVal) => {
    if (newVal?.data) displayedMoyens.value = newVal
  },
  { immediate: true }
)

/* ==============================================================
   RESPONSIVE
   ============================================================== */
const width = ref(typeof window !== 'undefined' ? window.innerWidth : 1200)
const onResize = () => (width.value = window.innerWidth)

onMounted(() => window.addEventListener('resize', onResize))
onBeforeUnmount(() => window.removeEventListener('resize', onResize))

const isMobile = computed(() => width.value < 768)
const paginationLayout = computed(() => (isMobile.value ? 'prev, pager, next' : 'total, sizes, prev, pager, next, jumper'))

/* ==============================================================
   REQUÊTE + NAVIGATION INERTIA
   ============================================================== */
const query = (extra = {}) => ({
  search: search.value || undefined,
  sort: sortField.value || 'created_at',
  direction: sortDirection.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('settings.paiement'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['moyens', 'filters'],
    onStart: () => (loading.value = true),
    onFinish: () => (loading.value = false),
    onError: (errors) => {
      console.error('Erreur filtre:', errors)
      ElMessage.error("Erreur lors de l'application des filtres")
    }
  })
}

/* ==============================================================
   HANDLERS DE FILTRES
   ============================================================== */
const handleSearch = debounce(() => visit({ page: 1 }), 300)

const resetFilters = () => {
  search.value = ''
  sortField.value = 'created_at'
  sortDirection.value = 'desc'
  visit({ page: 1 })
}

const handleCurrentChange = (page) => visit({ page })

const handleSizeChange = (size) => {
  perPage.value = size
  visit({ page: 1 })
}

const handleSortChange = ({ prop, order }) => {
  if (!order || !prop) {
    sortField.value = 'created_at'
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

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatDate = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'short',
    timeStyle: 'short'
  }).format(new Date(date))
}

/* ==============================================================
   STATUT
   ============================================================== */
const isActif = (moyen) => {
  const v = moyen?.actif
  if (typeof v === 'boolean') return v
  if (typeof v === 'number') return v === 1
  if (typeof v === 'string') return v === '1' || v.toLowerCase() === 'true'
  return false
}

const statutLabel = (moyen) => (isActif(moyen) ? 'Actif' : 'Inactif')
const statutTagType = (moyen) => (isActif(moyen) ? 'success' : 'info')

/* ==============================================================
   ACTIONS
   ============================================================== */
const dialogOpen = ref(false)
const moyenEnEdition = ref(null)

const ouvrirCreation = () => {
  moyenEnEdition.value = null
  dialogOpen.value = true
}

const ouvrirEdition = (moyen) => {
  moyenEnEdition.value = moyen
  dialogOpen.value = true
}

const supprimerMoyen = async (moyen) => {
  try {
    await ElMessageBox.confirm(
      `Supprimer le moyen de paiement « ${moyen.nom} » ?\n\n` + `Cette action est réversible (soft delete) mais le moyen ` + `n'apparaîtra plus dans les listes.`,
      'Supprimer le moyen de paiement',
      {
        confirmButtonText: 'Supprimer',
        cancelButtonText: 'Annuler',
        confirmButtonClass: 'el-button--danger',
        type: 'warning'
      }
    )
  } catch {
    return
  }

  router.delete(route('settings.paiement.destroy', moyen.id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success(`Moyen « ${moyen.nom} » supprimé.`),
    onError: (errors) => {
      ElMessage.error(Object.values(errors)[0] || 'Erreur lors de la suppression.')
    }
  })
}

const handleAction = (command, moyen) => {
  switch (command) {
    case 'edit':
      return ouvrirEdition(moyen)
    case 'delete':
      return supprimerMoyen(moyen)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Moyens de paiement" />

  <ElCard
    shadow="never"
    class="data-table-card"
  >
    <!-- ==========================================================
         EN-TÊTE
         ========================================================== -->
    <template #header>
      <div class="card-header">
        <div class="card-header__title">
          <h2>Moyens de paiement</h2>
          <span class="card-header__count"> {{ displayedMoyens.total }} moyen(s) </span>
        </div>

        <ElButton
          type="primary"
          :class="{ 'is-block': isMobile }"
          @click="ouvrirCreation"
        >
          <AppIcon
            icon="ri:add-line"
            style="margin-right: 4px"
          />
          Nouveau moyen
        </ElButton>
      </div>
    </template>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher par nom..."
        clearable
        class="filter-search"
        @input="handleSearch"
        @clear="handleSearch"
      >
        <template #prefix>
          <AppIcon icon="ri:search-line" />
        </template>
      </ElInput>

      <ElButton
        class="filter-reset"
        @click="resetFilters"
      >
        <AppIcon
          icon="ri:refresh-line"
          style="margin-right: 4px"
        />
        Réinitialiser
      </ElButton>
    </div>

    <!-- ==========================================================
         TABLEAU DESKTOP
         ========================================================== -->
    <div
      v-if="!isMobile"
      class="table-wrapper"
    >
      <ElTable
        v-loading="loading"
        :data="displayedMoyens.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucun moyen de paiement trouvé"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="id"
          label="ID"
          width="80"
          sortable="custom"
          align="center"
        >
          <template #default="{ row }">
            <span class="row-id">#{{ row.id }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="nom"
          label="Nom"
          min-width="180"
          sortable="custom"
        >
          <template #default="{ row }">
            <div class="name-cell">
              <AppIcon
                v-if="row.icone"
                :icon="row.icone"
                class="name-cell__icon"
              />
              <strong>{{ row.nom }}</strong>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="code"
          label="Code"
          min-width="140"
        >
          <template #default="{ row }">
            <ElTag
              v-if="row.code"
              effect="plain"
              round
            >
              {{ row.code }}
            </ElTag>
            <span v-else>-</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="necessite_reference"
          label="Référence"
          width="130"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="row.necessite_reference ? 'warning' : 'info'"
              effect="light"
              round
              size="small"
            >
              {{ row.necessite_reference ? 'Requise' : 'Libre' }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="actif"
          label="Statut"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="statutTagType(row)"
              effect="light"
              round
            >
              {{ statutLabel(row) }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="created_at"
          label="Créé le"
          min-width="150"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatDate(row.created_at) }}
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
              <ElButton
                size="small"
                text
              >
                <AppIcon icon="ri:more-2-line" />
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

    <!-- ==========================================================
         MOBILE
         ========================================================== -->
    <div
      v-else
      v-loading="loading"
      class="mobile-list"
    >
      <ElEmpty
        v-if="!displayedMoyens.data.length"
        description="Aucun moyen de paiement trouvé"
        :image-size="80"
      />

      <div
        v-for="moyen in displayedMoyens.data"
        :key="moyen.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>
              <AppIcon
                v-if="moyen.icone"
                :icon="moyen.icone"
                style="margin-right: 4px"
              />
              {{ moyen.nom }}
            </strong>
            <ElTag
              :type="statutTagType(moyen)"
              round
            >
              {{ statutLabel(moyen) }}
            </ElTag>
          </div>

          <span class="mobile-date">
            {{ moyen.code ? `Code : ${moyen.code}` : 'Sans code' }}
            · {{ moyen.necessite_reference ? 'Référence requise' : 'Référence libre' }}
          </span>

          <div class="mobile-item__meta">
            <span class="mobile-date">{{ formatDate(moyen.created_at) }}</span>
          </div>
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, moyen)"
        >
          <ElButton
            circle
            size="small"
          >
            <AppIcon icon="ri:more-2-fill" />
          </ElButton>

          <template #dropdown>
            <ElDropdownMenu>
              <ElDropdownItem command="edit">Modifier</ElDropdownItem>
              <ElDropdownItem
                command="delete"
                divided
                style="color: var(--el-color-danger)"
              >
                Supprimer
              </ElDropdownItem>
            </ElDropdownMenu>
          </template>
        </ElDropdown>
      </div>
    </div>

    <!-- ==========================================================
         PAGINATION
         ========================================================== -->
    <div class="pagination-container">
      <ElPagination
        background
        :size="isMobile ? 'small' : 'default'"
        :pager-count="isMobile ? 5 : 7"
        :layout="paginationLayout"
        :total="displayedMoyens.total"
        :page-size="perPage"
        :current-page="displayedMoyens.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>

  <MoyenPaiementFormDialog
    v-model="dialogOpen"
    :moyen="moyenEnEdition"
    @saved="() => visit({ page: displayedMoyens.current_page })"
  />
</template>

<style scoped>
/* ==============================================================
   CARTE PRINCIPALE
   ============================================================== */
.data-table-card {
  border-radius: 12px;
}
.data-table-card :deep(.el-card__header) {
  padding: 16px 20px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.card-header__title {
  display: flex;
  align-items: baseline;
  gap: 10px;
}
.card-header__title h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.card-header__count {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

/* ==============================================================
   FILTRES
   ============================================================== */
.filters {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}
.filters > * {
  margin: 0;
  flex: 0 0 auto;
}
.filters .filter-search {
  width: 280px;
}

/* ==============================================================
   TABLEAU
   ============================================================== */
.table-wrapper {
  width: 100%;
  overflow-x: auto;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
}
.table-wrapper :deep(.el-table) {
  min-width: 900px;
  --el-table-header-bg-color: var(--el-fill-color-light);
}
.table-wrapper :deep(.table-header) {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.row-id {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.name-cell {
  display: flex;
  align-items: center;
  gap: 6px;
}
.name-cell__icon {
  color: var(--el-color-primary);
  font-size: 16px;
}

/* ==============================================================
   MOBILE
   ============================================================== */
.mobile-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.mobile-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 10px;
}
.mobile-item__main {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
  flex: 1;
}
.mobile-item__header,
.mobile-item__meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}
.mobile-date {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

/* ==============================================================
   PAGINATION
   ============================================================== */
.pagination-container {
  display: flex;
  justify-content: flex-end;
  margin-top: 20px;
  padding-top: 10px;
  overflow-x: auto;
}

/* ==============================================================
   RESPONSIVE
   ============================================================== */
@media (max-width: 767px) {
  .data-table-card :deep(.el-card__header),
  .data-table-card :deep(.el-card__body) {
    padding: 12px;
  }
  .card-header {
    flex-direction: column;
    align-items: stretch;
  }
  .card-header .is-block {
    width: 100%;
  }
  .filters {
    flex-direction: column;
    align-items: stretch;
  }
  .filters .filter-search,
  .filters .filter-reset {
    width: 100%;
  }
  .pagination-container {
    justify-content: center;
  }
}
</style>
