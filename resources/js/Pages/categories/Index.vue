<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import CategorieFormDialog from './CategorieFormDialog.vue'

const props = defineProps({
  categories: { type: Object, required: true },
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
const displayedCategories = ref(props.categories)

watch(
  () => props.categories,
  (newVal) => {
    if (newVal?.data) displayedCategories.value = newVal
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
  router.get(route('categories.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['categories'],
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
   STATUT DES CATÉGORIES
   ============================================================== */

/**
 * Normalise `actif` en booléen.
 * Accepte : true/false, 1/0, "1"/"0", "true"/"false", null/undefined.
 */
const isActif = (categorie) => {
  const v = categorie?.actif
  if (typeof v === 'boolean') return v
  if (typeof v === 'number') return v === 1
  if (typeof v === 'string') return v === '1' || v.toLowerCase() === 'true'
  return false
}

const statutLabel = (categorie) => (isActif(categorie) ? 'Actif' : 'Inactif')
const statutTagType = (categorie) => (isActif(categorie) ? 'success' : 'info')

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirCategorie = (categorie) => {
  router.visit(route('categories.show', categorie.id))
}

const dialogOpen = ref(false)
const categorieEnEdition = ref(null)

const ouvrirCreation = () => {
  categorieEnEdition.value = null
  dialogOpen.value = true
}

const ouvrirEdition = (categorie) => {
  categorieEnEdition.value = categorie
  dialogOpen.value = true
}

const supprimerCategorie = async (categorie) => {
  try {
    await ElMessageBox.confirm(
      `Supprimer la catégorie « ${categorie.nom} » ?\n\n` + `Cette action est réversible (soft delete) mais la catégorie ` + `n'apparaîtra plus dans les listes.`,
      'Supprimer la catégorie',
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

  router.delete(route('categories.destroy', categorie.id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success(`Catégorie « ${categorie.nom} » supprimée.`),
    onError: (errors) => {
      ElMessage.error(Object.values(errors)[0] || 'Erreur lors de la suppression.')
    }
  })
}

/* ==============================================================
   HANDLER UNIQUE DU DROPDOWN
   ============================================================== */
const handleAction = (command, categorie) => {
  switch (command) {
    case 'show':
      return voirCategorie(categorie)
    case 'edit':
      return ouvrirEdition(categorie)
    case 'delete':
      return supprimerCategorie(categorie)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Catégories" />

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
          <h2>Liste des catégories</h2>
          <span class="card-header__count"> {{ displayedCategories.total }} catégorie(s) </span>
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
          Nouvelle catégorie
        </ElButton>
      </div>
    </template>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher (nom ou référence)..."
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
        :data="displayedCategories.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucune catégorie trouvée"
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
            <span class="client-id">#{{ row.id }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="reference"
          label="Référence"
          min-width="180"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>{{ row.reference }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Nom"
          min-width="150"
        >
          <template #default="{ row }">
            {{ row.nom || '-' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Description"
          min-width="180"
        >
          <template #default="{ row }">
            {{ row.description || '-' }}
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
                  <ElDropdownItem command="show">
                    <AppIcon
                      icon="ri:eye-line"
                      style="margin-right: 8px"
                    />
                    Détails
                  </ElDropdownItem>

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
        v-if="!displayedCategories.data.length"
        description="Aucune catégorie trouvée"
        :image-size="80"
      />

      <div
        v-for="categorie in displayedCategories.data"
        :key="categorie.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>{{ categorie.reference }}</strong>
            <ElTag
              :type="statutTagType(categorie)"
              round
            >
              {{ statutLabel(categorie) }}
            </ElTag>
          </div>

          <span class="mobile-date">
            {{ categorie.nom || 'Nom non renseigné' }}
          </span>
          <span class="mobile-date">
            {{ categorie.description || 'Description non renseignée' }}
          </span>

          <div class="mobile-item__meta">
            <span class="mobile-date">{{ formatDate(categorie.created_at) }}</span>
          </div>
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, categorie)"
        >
          <ElButton
            circle
            size="small"
          >
            <AppIcon icon="ri:more-2-fill" />
          </ElButton>

          <template #dropdown>
            <ElDropdownMenu>
              <ElDropdownItem command="show">Détails</ElDropdownItem>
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
        :total="displayedCategories.total"
        :page-size="perPage"
        :current-page="displayedCategories.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>

  <CategorieFormDialog
    v-model="dialogOpen"
    :categorie="categorieEnEdition"
    @saved="() => visit({ page: displayedCategories.current_page })"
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
  width: 260px;
}
.filters .filter-select {
  width: 180px;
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
  min-width: 1050px;
  --el-table-header-bg-color: var(--el-fill-color-light);
}
.table-wrapper :deep(.table-header) {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.client-id {
  color: var(--el-text-color-secondary);
  font-size: 12px;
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
  .filters .filter-select,
  .filters .filter-reset {
    width: 100%;
  }
  .pagination-container {
    justify-content: center;
  }
}
</style>
