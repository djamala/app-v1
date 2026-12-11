<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  mouvements: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) },
  produits: { type: Array, default: () => [] }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const type = ref(props.filters?.type || '')
const source = ref(props.filters?.source || '')
const produitId = ref(props.filters?.produit_id || '')
const isSynced = ref(props.filters?.is_synced ?? '')
const dateDebut = ref(props.filters?.date_debut || '')
const dateFin = ref(props.filters?.date_fin || '')
const perPage = ref(Number(props.filters?.per_page) || 25)

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedMouvements = ref(props.mouvements)

watch(
  () => props.mouvements,
  (newVal) => {
    if (newVal?.data) displayedMouvements.value = newVal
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
  type: type.value || undefined,
  source: source.value || undefined,
  produit_id: produitId.value || undefined,
  is_synced: isSynced.value === '' ? undefined : isSynced.value,
  date_debut: dateDebut.value || undefined,
  date_fin: dateFin.value || undefined,
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('mouvements-stock.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['mouvements'],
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
  type.value = ''
  source.value = ''
  produitId.value = ''
  isSynced.value = ''
  dateDebut.value = ''
  dateFin.value = ''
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
const formatDate = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(date))
}
const formatDateTime = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(date))
}

/* ==============================================================
   TYPES / SOURCES
   ============================================================== */
const typeOptions = [
  { value: 'entree', label: 'Entrée', type: 'success' },
  { value: 'sortie', label: 'Sortie', type: 'warning' },
  { value: 'vente', label: 'Vente', type: 'primary' },
  { value: 'retour', label: 'Retour', type: 'success' },
  { value: 'ajustement', label: 'Ajustement (-)', type: 'danger' },
  { value: 'ajustement_positif', label: 'Ajustement (+)', type: 'success' }
]
const typeTagType = (t) => typeOptions.find((o) => o.value === t)?.type || 'info'
const typeLabel = (m) => typeOptions.find((o) => o.value === m.type)?.label || m.type

const sourceOptions = [
  { value: 'vente', label: 'Vente', icon: 'ri:shopping-cart-line' },
  { value: 'commande_fournisseur', label: 'Commande fournisseur', icon: 'ri:truck-line' },
  { value: 'inventaire', label: 'Inventaire', icon: 'ri:clipboard-line' },
  { value: 'manuel', label: 'Manuel', icon: 'ri:edit-line' }
]
const sourceTagType = (s) => ({ vente: 'primary', commande_fournisseur: 'warning', inventaire: 'info', manuel: 'info' })[s] || 'info'

/* ==============================================================
   ACTIONS
   ============================================================== */
const ouvrirCreation = () => router.visit(route('mouvements-stock.create'))
const voirMouvement = (m) => router.visit(route('mouvements-stock.show', m.id))
const ouvrirSource = (m) => {
  if (m.source_url) router.visit(m.source_url)
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Mouvements de stock" />

  <ElCard
    shadow="never"
    class="data-table-card"
  >
    <template #header>
      <div class="card-header">
        <div class="card-header__title">
          <h2>Mouvements de stock</h2>
          <span class="card-header__count"> {{ displayedMouvements.total }} mouvement(s) </span>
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
          Nouveau mouvement
        </ElButton>
      </div>
    </template>

    <!-- FILTRES -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher (référence)..."
        clearable
        class="filter-search"
        @input="handleSearch"
        @clear="handleSearch"
      >
        <template #prefix><AppIcon icon="ri:search-line" /></template>
      </ElInput>

      <ElSelect
        v-model="type"
        placeholder="Type"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          v-for="t in typeOptions"
          :key="t.value"
          :label="t.label"
          :value="t.value"
        />
      </ElSelect>

      <ElSelect
        v-model="source"
        placeholder="Source"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          v-for="s in sourceOptions"
          :key="s.value"
          :label="s.label"
          :value="s.value"
        />
      </ElSelect>

      <ElSelect
        v-model="produitId"
        placeholder="Produit"
        clearable
        filterable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          v-for="p in produits"
          :key="p.id"
          :label="p.nom"
          :value="p.id"
        />
      </ElSelect>

      <ElSelect
        v-model="isSynced"
        placeholder="Sync"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          label="Synchronisé"
          :value="1"
        />
        <ElOption
          label="Non synchronisé"
          :value="0"
        />
      </ElSelect>

      <ElDatePicker
        v-model="dateDebut"
        type="date"
        placeholder="Du"
        value-format="YYYY-MM-DD"
        class="filter-date"
        @change="applyFilters"
      />
      <ElDatePicker
        v-model="dateFin"
        type="date"
        placeholder="Au"
        value-format="YYYY-MM-DD"
        class="filter-date"
        @change="applyFilters"
      />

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

    <!-- TABLEAU DESKTOP -->
    <div
      v-if="!isMobile"
      class="table-wrapper"
    >
      <ElTable
        v-loading="loading"
        :data="displayedMouvements.data"
        stripe
        header-cell-class-name="table-header"
      >
        <template #empty>
          <ElEmpty
            description="Aucun mouvement trouvé"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="created_at"
          label="Date"
          width="150"
        >
          <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
        </ElTableColumn>

        <ElTableColumn
          prop="reference"
          label="Référence"
          min-width="150"
        >
          <template #default="{ row }">
            <strong>{{ row.reference || '-' }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Produit"
          min-width="180"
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
          label="Type"
          width="140"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="typeTagType(row.type)"
              effect="light"
              round
            >
              {{ typeLabel(row) }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Quantité"
          width="120"
          align="center"
        >
          <template #default="{ row }">
            <span
              :class="row.est_entree ? 'text-success' : 'text-danger'"
              class="qte"
            >
              {{ row.est_entree ? '+' : '−' }}{{ row.quantite }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Avant → Après"
          width="150"
          align="center"
        >
          <template #default="{ row }">
            <span class="stock-flow">
              {{ row.quantite_avant }} <AppIcon icon="ri:arrow-right-line" />
              {{ row.quantite_apres }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Source"
          width="200"
        >
          <template #default="{ row }">
            <ElTag
              v-if="row.source_type"
              :type="sourceTagType(row.source_type)"
              effect="plain"
              round
              class="source-tag"
              @click="ouvrirSource(row)"
            >
              {{ row.source_libelle }}
              <span
                v-if="row.source_reference"
                class="source-ref"
              >
                · {{ row.source_reference }}
              </span>
            </ElTag>
            <ElTag
              v-else
              type="info"
              effect="plain"
              round
              >Manuel</ElTag
            >
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Sync"
          width="90"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="row.is_synced ? 'success' : 'warning'"
              effect="plain"
              round
            >
              {{ row.is_synced ? 'Oui' : 'Non' }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Utilisateur"
          width="140"
        >
          <template #default="{ row }">{{ row.user?.name || '-' }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Actions"
          width="110"
          align="center"
          fixed="right"
        >
          <template #default="{ row }">
            <ElButton
              size="small"
              type="primary"
              text
              @click="voirMouvement(row)"
            >
              Détails
            </ElButton>
          </template>
        </ElTableColumn>
      </ElTable>
    </div>

    <!-- MOBILE -->
    <div
      v-else
      v-loading="loading"
      class="mobile-list"
    >
      <ElEmpty
        v-if="!displayedMouvements.data.length"
        description="Aucun mouvement trouvé"
        :image-size="80"
      />

      <div
        v-for="m in displayedMouvements.data"
        :key="m.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>{{ m.produit?.nom || '-' }}</strong>
            <ElTag
              :type="typeTagType(m.type)"
              effect="light"
              round
            >
              {{ typeLabel(m) }}
            </ElTag>
          </div>

          <span class="mobile-date">{{ formatDateTime(m.created_at) }}</span>

          <div class="mobile-item__meta">
            <span
              :class="m.est_entree ? 'text-success' : 'text-danger'"
              class="qte"
            >
              {{ m.est_entree ? '+' : '−' }}{{ m.quantite }}
            </span>

            <ElTag
              v-if="m.source_type"
              :type="sourceTagType(m.source_type)"
              effect="plain"
              round
              @click="ouvrirSource(m)"
            >
              {{ m.source_libelle }}
            </ElTag>
            <ElTag
              v-else
              type="info"
              effect="plain"
              round
              >Manuel</ElTag
            >
          </div>
        </div>

        <ElButton
          circle
          size="small"
          @click="voirMouvement(m)"
        >
          <AppIcon icon="ri:arrow-right-line" />
        </ElButton>
      </div>
    </div>

    <!-- PAGINATION -->
    <div class="pagination-container">
      <ElPagination
        background
        :size="isMobile ? 'small' : 'default'"
        :pager-count="isMobile ? 5 : 7"
        :layout="paginationLayout"
        :total="displayedMouvements.total"
        :page-size="perPage"
        :current-page="displayedMouvements.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>
</template>

<style scoped>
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
.filters .filter-date {
  width: 160px;
}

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
.text-success {
  color: var(--el-color-success);
}

.stock-flow {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-variant-numeric: tabular-nums;
  color: var(--el-text-color-regular);
}

.source-tag {
  cursor: pointer;
}
.source-ref {
  color: var(--el-text-color-secondary);
  font-size: 11px;
  margin-left: 2px;
}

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
  .filters .filter-date,
  .filters .filter-reset {
    width: 100%;
  }
  .pagination-container {
    justify-content: center;
  }
}
</style>
