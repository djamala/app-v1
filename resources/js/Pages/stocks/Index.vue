<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  stocks: { type: Object, required: true },
  stats: { type: Object, required: true },
  categories: { type: Array, default: () => [] },
  unites: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const etat = ref(props.filters?.etat || '')
const categorieId = ref(props.filters?.categorie_id || '')
const uniteId = ref(props.filters?.unite_id || '')
const tri = ref(props.filters?.tri || 'nom')
const perPage = ref(Number(props.filters?.per_page) || 25)

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedStocks = ref(props.stocks)

watch(
  () => props.stocks,
  (newVal) => {
    if (newVal?.data) displayedStocks.value = newVal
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
   REQUÊTE
   ============================================================== */
const query = (extra = {}) => ({
  search: search.value || undefined,
  etat: etat.value || undefined,
  categorie_id: categorieId.value || undefined,
  unite_id: uniteId.value || undefined,
  tri: tri.value || undefined,
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('stocks.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['stocks', 'filters'],
    onStart: () => (loading.value = true),
    onFinish: () => (loading.value = false),
    onError: (errors) => {
      console.error('Erreur filtre:', errors)
      ElMessage.error("Erreur lors de l'application des filtres")
    }
  })
}

/* ==============================================================
   HANDLERS
   ============================================================== */
const handleSearch = debounce(() => visit({ page: 1 }), 300)
const applyFilters = () => visit({ page: 1 })

const resetFilters = () => {
  search.value = ''
  etat.value = ''
  categorieId.value = ''
  uniteId.value = ''
  tri.value = 'nom'
  visit({ page: 1 })
}

const handleCurrentChange = (page) => visit({ page })
const handleSizeChange = (size) => {
  perPage.value = size
  visit({ page: 1 })
}

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatPrice = (v) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(v || 0))

const formatNumber = (v) => new Intl.NumberFormat('fr-FR').format(Number(v || 0))

/* ==============================================================
   OPTIONS
   ============================================================== */
const etatOptions = [
  { value: 'epuise', label: 'Épuisé', type: 'danger' },
  { value: 'faible', label: 'Stock faible', type: 'warning' },
  { value: 'normal', label: 'Normal', type: 'success' }
]

const triOptions = [
  { value: 'nom', label: 'Nom (A-Z)' },
  { value: 'quantite_asc', label: 'Quantité (croissante)' },
  { value: 'quantite_desc', label: 'Quantité (décroissante)' }
]

const etatTagType = (s) => {
  if (s.epuise) return 'danger'
  if (s.est_faible) return 'warning'
  return 'success'
}
const etatLabel = (s) => {
  if (s.epuise) return 'Épuisé'
  if (s.est_faible) return 'Faible'
  return 'Normal'
}

/* ==============================================================
   ACTIONS
   ============================================================== */

const handleAction = (command, row) => {
  switch (command) {
    case 'produit':
      return voirProduit(row)
    case 'mouvements':
      return voirMouvements(row)
    case 'ajuster':
      return ouvrirAjusterPour(row) // si vous avez un ajustement par ligne
    default:
      ElMessage.warning('Action inconnue.')
  }
}
// ✅ Ouvre la fiche produit
const voirProduit = (s) => {
  router.visit(route('produits.show', s.produit_id))
}

// ✅ Ouvre la page stock/show (détail + historique des mouvements)
const voirMouvements = (s) => {
  router.visit(route('stocks.show', s.produit_id))
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Stocks" />

  <div class="stocks-page">
    <!-- ============================================================
         CARTES STATISTIQUES
         ============================================================ -->
    <div class="stats-grid">
      <ElCard
        shadow="never"
        class="stat-card"
      >
        <div class="stat-card__body">
          <div class="stat-card__icon is-primary">
            <AppIcon icon="ri:box-3-line" />
          </div>
          <div>
            <span class="stat-label">Produits suivis</span>
            <strong class="stat-value">{{ formatNumber(stats.total_produits) }}</strong>
          </div>
        </div>
      </ElCard>

      <ElCard
        shadow="never"
        class="stat-card"
      >
        <div class="stat-card__body">
          <div class="stat-card__icon is-info">
            <AppIcon icon="ri:archive-line" />
          </div>
          <div>
            <span class="stat-label">Quantité totale</span>
            <strong class="stat-value">{{ formatNumber(stats.total_quantite) }}</strong>
          </div>
        </div>
      </ElCard>

      <ElCard
        shadow="never"
        class="stat-card"
      >
        <div class="stat-card__body">
          <div class="stat-card__icon is-danger">
            <AppIcon icon="ri:error-warning-line" />
          </div>
          <div>
            <span class="stat-label">Épuisés</span>
            <strong class="stat-value">{{ formatNumber(stats.nb_epuises) }}</strong>
          </div>
        </div>
      </ElCard>

      <ElCard
        shadow="never"
        class="stat-card"
      >
        <div class="stat-card__body">
          <div class="stat-card__icon is-warning">
            <AppIcon icon="ri:alert-line" />
          </div>
          <div>
            <span class="stat-label">Stock faible</span>
            <strong class="stat-value">{{ formatNumber(stats.nb_faibles) }}</strong>
          </div>
        </div>
      </ElCard>

      <ElCard
        shadow="never"
        class="stat-card"
      >
        <div class="stat-card__body">
          <div class="stat-card__icon is-success">
            <AppIcon icon="ri:money-dollar-circle-line" />
          </div>
          <div>
            <span class="stat-label">Valeur du stock</span>
            <strong class="stat-value">{{ formatPrice(stats.valeur_totale) }}</strong>
          </div>
        </div>
      </ElCard>
    </div>

    <!-- ============================================================
         TABLEAU
         ============================================================ -->
    <ElCard
      shadow="never"
      class="data-table-card"
    >
      <template #header>
        <div class="card-header">
          <div class="card-header__title">
            <h2>État des stocks</h2>
            <span class="card-header__count">{{ displayedStocks.total }} produit(s)</span>
          </div>
        </div>
      </template>

      <!-- Filtres -->
      <div class="filters">
        <ElInput
          v-model="search"
          placeholder="Rechercher (nom ou référence)..."
          clearable
          class="filter-search"
          @input="handleSearch"
          @clear="handleSearch"
        >
          <template #prefix><AppIcon icon="ri:search-line" /></template>
        </ElInput>

        <ElSelect
          v-model="etat"
          placeholder="État"
          clearable
          class="filter-select"
          @change="applyFilters"
        >
          <ElOption
            v-for="e in etatOptions"
            :key="e.value"
            :label="e.label"
            :value="e.value"
          />
        </ElSelect>

        <ElSelect
          v-model="categorieId"
          placeholder="Catégorie"
          clearable
          filterable
          class="filter-select"
          @change="applyFilters"
        >
          <ElOption
            v-for="c in categories"
            :key="c.id"
            :label="c.nom"
            :value="c.id"
          />
        </ElSelect>

        <ElSelect
          v-model="uniteId"
          placeholder="Unité"
          clearable
          filterable
          class="filter-select"
          @change="applyFilters"
        >
          <ElOption
            v-for="c in unites"
            :key="c.id"
            :label="c.nom"
            :value="c.id"
          />
        </ElSelect>

        <ElSelect
          v-model="tri"
          class="filter-select"
          @change="applyFilters"
        >
          <ElOption
            v-for="t in triOptions"
            :key="t.value"
            :label="t.label"
            :value="t.value"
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

      <!-- Tableau desktop -->
      <div
        v-if="!isMobile"
        class="table-wrapper"
      >
        <ElTable
          v-loading="loading"
          :data="displayedStocks.data"
          stripe
          header-cell-class-name="table-header"
        >
          <template #empty>
            <ElEmpty
              description="Aucun stock trouvé"
              :image-size="80"
            />
          </template>

          <ElTableColumn
            label="Produit"
            min-width="220"
          >
            <template #default="{ row }">
              <div class="cell-produit">
                <strong>{{ row.produit?.nom || '-' }}</strong>
                <span
                  v-if="row.produit?.reference"
                  class="cell-produit__ref"
                >
                  {{ row.produit.reference }}
                </span>
              </div>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Unité"
            width="160"
          >
            <template #default="{ row }">
              <ElTag
                v-if="row.unite"
                effect="plain"
                round
                size="small"
              >
                {{ row.unite.nom }}
              </ElTag>
              <span
                v-else
                class="text-muted"
                >—</span
              >
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Catégorie"
            width="160"
          >
            <template #default="{ row }">
              <ElTag
                v-if="row.categorie"
                effect="plain"
                round
                size="small"
              >
                {{ row.categorie.nom }}
              </ElTag>
              <span
                v-else
                class="text-muted"
                >—</span
              >
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Quantité"
            width="120"
            align="center"
          >
            <template #default="{ row }">
              <span
                class="qte"
                :class="etatTagType(row) === 'danger' ? 'text-danger' : etatTagType(row) === 'warning' ? 'text-warning' : ''"
              >
                {{ formatNumber(row.quantite) }}
              </span>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Seuil"
            width="100"
            align="center"
          >
            <template #default="{ row }">{{ row.seuil_alerte }}</template>
          </ElTableColumn>

          <ElTableColumn
            label="État"
            width="120"
            align="center"
          >
            <template #default="{ row }">
              <ElTag
                :type="etatTagType(row)"
                effect="light"
                round
              >
                {{ etatLabel(row) }}
              </ElTag>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Valeur stock"
            width="150"
            align="right"
          >
            <template #default="{ row }">{{ formatPrice(row.valeur_stock) }}</template>
          </ElTableColumn>

          <ElTableColumn
            label="Actions"
            width="120"
            align="center"
            fixed="right"
          >
            <template #default="{ row }">
              <ElDropdown
                trigger="click"
                placement="bottom-end"
                @command="(cmd) => handleAction(cmd, row)"
              >
                <ElButton
                  size="small"
                  text
                >
                  <AppIcon icon="ri:more-2-line" />
                </ElButton>

                <template #dropdown>
                  <ElDropdownMenu>
                    <ElDropdownItem command="produit">
                      <AppIcon
                        icon="ri:box-3-line"
                        style="margin-right: 6px"
                      />
                      Voir le produit
                    </ElDropdownItem>
                    <ElDropdownItem command="mouvements">
                      <AppIcon
                        icon="ri:arrow-left-right-line"
                        style="margin-right: 6px"
                      />
                      Mouvements
                    </ElDropdownItem>
                    <ElDropdownItem
                      command="ajuster"
                      divided
                    >
                      <AppIcon
                        icon="ri:equalizer-line"
                        style="margin-right: 6px"
                      />
                      Ajuster le stock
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
          v-if="!displayedStocks.data.length"
          description="Aucun stock trouvé"
          :image-size="80"
        />

        <div
          v-for="s in displayedStocks.data"
          :key="s.id"
          class="mobile-item"
        >
          <div class="mobile-item__main">
            <div class="mobile-item__header">
              <strong>{{ s.produit?.nom || '-' }}</strong>
              <ElTag
                :type="etatTagType(s)"
                effect="light"
                round
              >
                {{ etatLabel(s) }}
              </ElTag>
            </div>
            <span class="mobile-ref">{{ s.produit?.reference }}</span>
            <div class="mobile-item__meta">
              <span class="qte">{{ formatNumber(s.quantite) }} en stock</span>
              <span class="text-muted">{{ formatPrice(s.valeur_stock) }}</span>
            </div>
          </div>
          <ElButton
            circle
            size="small"
            @click="voirProduit(s)"
          >
            <AppIcon icon="ri:arrow-right-line" />
          </ElButton>
        </div>
      </div>

      <!-- Pagination -->
      <div class="pagination-container">
        <ElPagination
          background
          :size="isMobile ? 'small' : 'default'"
          :pager-count="isMobile ? 5 : 7"
          :layout="paginationLayout"
          :total="displayedStocks.total"
          :page-size="perPage"
          :current-page="displayedStocks.current_page"
          :page-sizes="[10, 25, 50, 100]"
          @current-change="handleCurrentChange"
          @size-change="handleSizeChange"
        />
      </div>
    </ElCard>
  </div>
</template>

<style scoped>
.stocks-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* ==============================================================
   STATS
   ============================================================== */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
  gap: 12px;
}
.stat-card {
  border-radius: 12px;
}
.stat-card__body {
  display: flex;
  align-items: center;
  gap: 12px;
}
.stat-card__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 10px;
  font-size: 20px;
}
.stat-card__icon.is-primary {
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
}
.stat-card__icon.is-info {
  background: var(--el-color-info-light-9);
  color: var(--el-color-info);
}
.stat-card__icon.is-danger {
  background: var(--el-color-danger-light-9);
  color: var(--el-color-danger);
}
.stat-card__icon.is-warning {
  background: var(--el-color-warning-light-9);
  color: var(--el-color-warning);
}
.stat-card__icon.is-success {
  background: var(--el-color-success-light-9);
  color: var(--el-color-success);
}
.stat-label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.stat-value {
  display: block;
  font-size: 20px;
  font-weight: 600;
  color: var(--el-text-color-primary);
  font-variant-numeric: tabular-nums;
}

/* ==============================================================
   TABLEAU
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
}
.card-header__count {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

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
  width: 240px;
}
.filters .filter-select {
  width: 180px;
}

.table-wrapper {
  width: 100%;
  overflow-x: auto;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
}
.table-wrapper :deep(.el-table) {
  min-width: 1000px;
  --el-table-header-bg-color: var(--el-fill-color-light);
}
.table-wrapper :deep(.table-header) {
  font-weight: 600;
}

.cell-produit {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}
.cell-produit__ref {
  font-size: 11px;
  color: var(--el-text-color-secondary);
}
.qte {
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.text-danger {
  color: var(--el-color-danger);
}
.text-warning {
  color: var(--el-color-warning);
}
.text-muted {
  color: var(--el-text-color-secondary);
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
  gap: 6px;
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
.mobile-ref {
  font-size: 11px;
  color: var(--el-text-color-secondary);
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

@media (max-width: 767px) {
  .data-table-card :deep(.el-card__header),
  .data-table-card :deep(.el-card__body) {
    padding: 12px;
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
