<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  produits: { type: Object, required: true },
  categories: { type: Array, default: () => [] },
  unites: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const categorieId = ref(props.filters?.categorie_id || '')
const uniteId = ref(props.filters?.unite_id || '')
const actif = ref(props.filters?.actif ?? '')
const perPage = ref(Number(props.filters?.per_page) || 10)

const sortField = ref(props.filters?.sort || 'id')
const sortDirection = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedProduits = ref(props.produits)

watch(
  () => props.produits,
  (newVal) => {
    if (newVal?.data) displayedProduits.value = newVal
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
   OPTIONS DES SELECTS
   ============================================================== */
const categorieOptions = computed(() => (props.categories || []).map((c) => ({ value: c.id, label: c.nom })))

const uniteOptions = computed(() =>
  (props.unites || []).map((u) => ({
    value: u.id,
    label: u.symbole ? `${u.nom} (${u.symbole})` : u.nom
  }))
)

/* ==============================================================
   REQUÊTE + NAVIGATION INERTIA
   ============================================================== */
const query = (extra = {}) => ({
  search: search.value || undefined,
  categorie_id: categorieId.value || undefined,
  unite_id: uniteId.value || undefined,
  actif: actif.value === '' || actif.value === null ? undefined : actif.value,
  sort: sortField.value || 'id',
  direction: sortDirection.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('produits.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['produits', 'filters'],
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
  categorieId.value = ''
  uniteId.value = ''
  actif.value = ''
  sortField.value = 'id'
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

/* Réactivité automatique sur les selects (catégorie / unité / statut) */
watch([categorieId, uniteId, actif], () => visit({ page: 1 }))

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatPrice = (value) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(value || 0))

const formatDate = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'short',
    timeStyle: 'short'
  }).format(new Date(date))
}

const formatStock = (produit) => {
  const q = produit?.stock?.quantite
  if (q === null || q === undefined) return '-'
  return `${q} ${produit?.unite?.symbole || ''}`.trim()
}

/* ==============================================================
   STATUT
   ============================================================== */
const isActif = (produit) => {
  const v = produit?.actif
  if (typeof v === 'boolean') return v
  if (typeof v === 'number') return v === 1
  if (typeof v === 'string') return v === '1' || v.toLowerCase() === 'true'
  return false
}

const statutLabel = (produit) => (isActif(produit) ? 'Actif' : 'Inactif')
const statutTagType = (produit) => (isActif(produit) ? 'success' : 'info')

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirProduit = (produit) => {
  router.visit(route('produits.show', produit.id))
}

const dialogOpen = ref(false)
const produitEnEdition = ref(null)

const ouvrirCreation = () => {
  produitEnEdition.value = null
  dialogOpen.value = true
}

const ouvrirEdition = (produit) => {
  produitEnEdition.value = produit
  dialogOpen.value = true
}

const supprimerProduit = async (produit) => {
  try {
    await ElMessageBox.confirm(
      `Supprimer le produit « ${produit.nom} » ?\n\n` + `Cette action est réversible (soft delete) mais le produit ` + `n'apparaîtra plus dans les listes.`,
      'Supprimer le produit',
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

  router.delete(route('produits.destroy', produit.id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success(`Produit « ${produit.nom} » supprimé.`),
    onError: (errors) => {
      ElMessage.error(Object.values(errors)[0] || 'Erreur lors de la suppression.')
    }
  })
}

const handleAction = (command, produit) => {
  switch (command) {
    case 'show':
      return router.visit(route('produits.show', produit.id))
    case 'edit':
      return router.visit(route('produits.edit', produit.id))
    case 'delete':
      return supprimerProduit(produit) // delete → confirmation + DELETE puis redirect
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Produits" />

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
          <h2>Liste des produits</h2>
          <span class="card-header__count"> {{ displayedProduits.total }} produit(s) </span>
        </div>

        <ElButton
          type="primary"
          :class="{ 'is-block': isMobile }"
          @click="router.visit(route('produits.create'))"
        >
          <AppIcon
            icon="ri:add-line"
            style="margin-right: 4px"
          />
          Nouveau produit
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

      <ElSelect
        v-model="categorieId"
        placeholder="Toutes les catégories"
        clearable
        filterable
        class="filter-select"
      >
        <ElOption
          v-for="item in categorieOptions"
          :key="item.value"
          :label="item.label"
          :value="item.value"
        />
      </ElSelect>

      <ElSelect
        v-model="uniteId"
        placeholder="Toutes les unités"
        clearable
        filterable
        class="filter-select"
      >
        <ElOption
          v-for="item in uniteOptions"
          :key="item.value"
          :label="item.label"
          :value="item.value"
        />
      </ElSelect>

      <ElSelect
        v-model="actif"
        placeholder="Tous les statuts"
        clearable
        class="filter-select"
      >
        <ElOption
          label="Actif"
          value="1"
        />
        <ElOption
          label="Inactif"
          value="0"
        />
      </ElSelect>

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
        :data="displayedProduits.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucun produit trouvé"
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
            <span class="product-id">#{{ row.id }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="reference"
          label="Référence"
          min-width="150"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>{{ row.reference }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="nom"
          label="Nom"
          min-width="180"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ row.nom || '-' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Catégorie"
          min-width="140"
        >
          <template #default="{ row }">
            <ElTag
              v-if="row.categorie"
              effect="plain"
              round
            >
              {{ row.categorie.nom }}
            </ElTag>
            <span v-else>-</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Unité"
          min-width="120"
        >
          <template #default="{ row }">
            {{ row.unite?.symbole || row.unite?.nom || '-' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="prix_achat"
          label="Prix achat"
          min-width="130"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatPrice(row.prix_achat) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="prix_vente_detail"
          label="Prix détail"
          min-width="130"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatPrice(row.prix_vente_detail) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Stock"
          min-width="110"
          align="center"
        >
          <template #default="{ row }">
            {{ formatStock(row) }}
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
        v-if="!displayedProduits.data.length"
        description="Aucun produit trouvé"
        :image-size="80"
      />

      <div
        v-for="produit in displayedProduits.data"
        :key="produit.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>{{ produit.reference }} — {{ produit.nom }}</strong>
            <ElTag
              :type="statutTagType(produit)"
              round
            >
              {{ statutLabel(produit) }}
            </ElTag>
          </div>

          <span class="mobile-date">
            {{ produit.categorie?.nom || 'Sans catégorie' }}
            · {{ produit.unite?.symbole || produit.unite?.nom || 'Sans unité' }}
          </span>

          <div class="mobile-item__meta">
            <span class="mobile-price">{{ formatPrice(produit.prix_vente_detail) }}</span>
            <span class="mobile-date">Stock : {{ formatStock(produit) }}</span>
          </div>

          <div class="mobile-item__meta">
            <span class="mobile-date">{{ formatDate(produit.created_at) }}</span>
          </div>
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, produit)"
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
        :total="displayedProduits.total"
        :page-size="perPage"
        :current-page="displayedProduits.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>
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
  width: 200px;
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
  min-width: 1200px;
  --el-table-header-bg-color: var(--el-fill-color-light);
}
.table-wrapper :deep(.table-header) {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.product-id {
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
.mobile-price {
  font-weight: 600;
  color: var(--el-color-primary);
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
