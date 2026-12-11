<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  inventaires: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const statut = ref(props.filters?.statut || '')
const dateDebut = ref(props.filters?.date_debut || '')
const dateFin = ref(props.filters?.date_fin || '')
const perPage = ref(Number(props.filters?.per_page) || 25)

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedInventaires = ref(props.inventaires)

watch(
  () => props.inventaires,
  (newVal) => {
    if (newVal?.data) displayedInventaires.value = newVal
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
  statut: statut.value || undefined,
  date_debut: dateDebut.value || undefined,
  date_fin: dateFin.value || undefined,
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('inventaires.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['inventaires'],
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
  statut.value = ''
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
const formatPrice = (value) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(value || 0))

const formatDate = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(date))
}

const formatDateTime = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'short',
    timeStyle: 'short'
  }).format(new Date(date))
}

/* ==============================================================
   STATUTS
   ============================================================== */
const statutOptions = [
  { value: 'brouillon', label: 'Brouillon', type: 'info' },
  { value: 'en_cours', label: 'En cours', type: 'warning' },
  { value: 'valide', label: 'Validé', type: 'success' },
  { value: 'annule', label: 'Annulé', type: 'danger' }
]

const statutTagType = (statut) => statutOptions.find((s) => s.value === statut)?.type || 'info'

const statutLabel = (inv) => inv.libelle_statut || statutOptions.find((s) => s.value === inv.statut)?.label || inv.statut

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirInventaire = (inv) => {
  router.visit(route('inventaires.show', inv.id))
}

const ouvrirCreation = () => {
  router.visit(route('inventaires.create'))
}

const handleAction = (command, inv) => {
  if (command === 'show') return voirInventaire(inv)
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Inventaires" />

  <ElCard
    shadow="never"
    class="data-table-card"
  >
    <template #header>
      <div class="card-header">
        <div class="card-header__title">
          <h2>Inventaires</h2>
          <span class="card-header__count"> {{ displayedInventaires.total }} inventaire(s) </span>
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
          Nouvel inventaire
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
        v-model="statut"
        placeholder="Statut"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          v-for="s in statutOptions"
          :key="s.value"
          :label="s.label"
          :value="s.value"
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
        :data="displayedInventaires.data"
        stripe
        header-cell-class-name="table-header"
      >
        <template #empty>
          <ElEmpty
            description="Aucun inventaire trouvé"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="reference"
          label="Référence"
          min-width="150"
        >
          <template #default="{ row }">
            <strong>#{{ row.reference }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="date_inventaire"
          label="Date"
          width="130"
        >
          <template #default="{ row }">{{ formatDate(row.date_inventaire) }}</template>
        </ElTableColumn>

        <ElTableColumn
          prop="statut"
          label="Statut"
          width="140"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="statutTagType(row.statut)"
              effect="light"
              round
            >
              {{ statutLabel(row) }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="nb_produits"
          label="Produits"
          width="100"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              type="primary"
              effect="plain"
              round
              >{{ row.nb_produits }}</ElTag
            >
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="nb_ecarts"
          label="Écarts"
          width="100"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="Number(row.nb_ecarts) > 0 ? 'danger' : 'success'"
              effect="plain"
              round
            >
              {{ row.nb_ecarts }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="taux_ecart"
          label="Taux écart"
          width="120"
          align="center"
        >
          <template #default="{ row }"> {{ Number(row.taux_ecart || 0).toFixed(2) }} % </template>
        </ElTableColumn>

        <ElTableColumn
          prop="valeur_ecart"
          label="Valeur écart"
          width="150"
          align="right"
        >
          <template #default="{ row }">
            <span :class="{ 'text-danger': Number(row.valeur_ecart) < 0, 'text-success': Number(row.valeur_ecart) > 0 }">
              {{ formatPrice(row.valeur_ecart) }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Créé par"
          width="140"
        >
          <template #default="{ row }">{{ row.user?.name || '-' }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Validé par"
          width="140"
        >
          <template #default="{ row }">{{ row.valide_par?.name || '-' }}</template>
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
              @click="voirInventaire(row)"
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
        v-if="!displayedInventaires.data.length"
        description="Aucun inventaire trouvé"
        :image-size="80"
      />

      <div
        v-for="inv in displayedInventaires.data"
        :key="inv.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>#{{ inv.reference }}</strong>
            <ElTag
              :type="statutTagType(inv.statut)"
              effect="light"
              round
            >
              {{ statutLabel(inv) }}
            </ElTag>
          </div>
          <span class="mobile-date">{{ formatDate(inv.date_inventaire) }}</span>
          <div class="mobile-item__meta">
            <ElTag
              type="primary"
              effect="plain"
              round
              >{{ inv.nb_produits }} produits</ElTag
            >
            <ElTag
              :type="Number(inv.nb_ecarts) > 0 ? 'danger' : 'success'"
              effect="plain"
              round
            >
              {{ inv.nb_ecarts }} écarts
            </ElTag>
          </div>
        </div>
        <ElButton
          circle
          size="small"
          @click="voirInventaire(inv)"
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
        :total="displayedInventaires.total"
        :page-size="perPage"
        :current-page="displayedInventaires.current_page"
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
.text-danger {
  color: var(--el-color-danger);
  font-weight: 600;
}
.text-success {
  color: var(--el-color-success);
  font-weight: 600;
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
