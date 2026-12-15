<script setup>
import { Head, router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  remboursements: { type: Object, required: true },
  totaux: { type: Object, default: () => ({}) },
  clients: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters.search || '')
const clientId = ref(props.filters.client_id || null)
const dateDebut = ref(props.filters.date_debut || null)
const dateFin = ref(props.filters.date_fin || null)
const perPage = ref(Number(props.filters.per_page) || 25)

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedRemboursements = ref(props.remboursements)

watch(
  () => props.remboursements,
  (newVal) => {
    if (newVal?.data) displayedRemboursements.value = newVal
  },
  { immediate: true }
)

watch(
  () => props.filters,
  (f) => {
    if (!f) return
    search.value = f.search || ''
    clientId.value = f.client_id || null
    dateDebut.value = f.date_debut || null
    dateFin.value = f.date_fin || null
    perPage.value = Number(f.per_page) || 25
  }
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
  client_id: clientId.value || undefined,
  date_debut: dateDebut.value || undefined,
  date_fin: dateFin.value || undefined,
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('remboursements.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['remboursements', 'totaux', 'filters'],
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
const applyFilters = () => visit({ page: 1 })

const resetFilters = () => {
  search.value = ''
  clientId.value = null
  dateDebut.value = null
  dateFin.value = null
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

const formatDate = (d) =>
  d
    ? new Intl.DateTimeFormat('fr-FR', {
        dateStyle: 'short',
        timeStyle: 'short'
      }).format(new Date(d))
    : '—'

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirVente = (vente) => {
  if (vente?.id) router.visit(route('ventes.show', vente.id))
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Remboursements" />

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
          <h2>💵 Journal des remboursements</h2>
          <span class="card-header__count"> {{ displayedRemboursements.total }} remboursement(s) </span>
        </div>
      </div>
    </template>

    <!-- ==========================================================
         KPI
         ========================================================== -->
    <ElRow
      :gutter="12"
      class="kpi-row"
    >
      <ElCol
        :xs="12"
        :sm="8"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Total période"
            :value="formatPrice(totaux.total)"
            value-style="color:#67c23a"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Nb remboursements"
            :value="totaux.nb || 0"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Aujourd'hui"
            :value="formatPrice(totaux.aujourdhui)"
          />
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher (note, client...)"
        clearable
        class="filter-search"
        @input="handleSearch"
        @clear="handleSearch"
      >
        <template #prefix><AppIcon icon="ri:search-line" /></template>
      </ElInput>

      <ElSelect
        v-model="clientId"
        placeholder="Client"
        clearable
        filterable
        class="filter-client"
        @change="applyFilters"
      >
        <ElOption
          v-for="c in clients"
          :key="c.id"
          :label="c.nom"
          :value="c.id"
        />
      </ElSelect>

      <ElDatePicker
        v-model="dateDebut"
        type="date"
        placeholder="Date début"
        value-format="YYYY-MM-DD"
        format="DD/MM/YYYY"
        class="filter-date"
        @change="applyFilters"
      />
      <ElDatePicker
        v-model="dateFin"
        type="date"
        placeholder="Date fin"
        value-format="YYYY-MM-DD"
        format="DD/MM/YYYY"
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

    <!-- ==========================================================
         TABLEAU DESKTOP
         ========================================================== -->
    <div
      v-if="!isMobile"
      class="table-wrapper"
    >
      <ElTable
        v-loading="loading"
        :data="displayedRemboursements.data"
        stripe
        header-cell-class-name="table-header"
      >
        <template #empty>
          <ElEmpty
            description="Aucun remboursement sur la période"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          label="Date"
          min-width="150"
        >
          <template #default="{ row }">{{ formatDate(row.created_at) }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Client"
          min-width="180"
        >
          <template #default="{ row }">
            {{ row.client?.nom || '—' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Montant"
          min-width="140"
          align="right"
        >
          <template #default="{ row }">
            <strong style="color: #67c23a">+ {{ formatPrice(row.montant) }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Vente liée"
          min-width="150"
          align="center"
        >
          <template #default="{ row }">
            <ElButton
              v-if="row.vente"
              size="small"
              text
              type="primary"
              @click="voirVente(row.vente)"
            >
              {{ row.vente.numero_recu }}
            </ElButton>
            <span
              v-else
              class="muted"
              >—</span
            >
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Encaissé par"
          min-width="140"
        >
          <template #default="{ row }">{{ row.user?.name || '—' }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Note"
          min-width="200"
        >
          <template #default="{ row }">
            <span class="note-cell">{{ row.note || '—' }}</span>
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
        v-if="!displayedRemboursements.data.length"
        description="Aucun remboursement sur la période"
        :image-size="80"
      />

      <div
        v-for="row in displayedRemboursements.data"
        :key="row.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>{{ row.client?.nom || '—' }}</strong>
            <strong style="color: #67c23a">+ {{ formatPrice(row.montant) }}</strong>
          </div>

          <span class="mobile-date">{{ formatDate(row.created_at) }}</span>

          <div class="mobile-item__meta">
            <span class="mobile-date"> Par : {{ row.user?.name || '—' }} </span>
            <ElButton
              v-if="row.vente"
              size="small"
              text
              type="primary"
              @click="voirVente(row.vente)"
            >
              {{ row.vente.numero_recu }}
            </ElButton>
          </div>

          <span
            v-if="row.note"
            class="mobile-note"
          >
            {{ row.note }}
          </span>
        </div>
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
        :total="displayedRemboursements.total"
        :page-size="perPage"
        :current-page="displayedRemboursements.current_page"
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
   KPI
   ============================================================== */
.kpi-row {
  margin-bottom: 16px;
}
.kpi-card {
  border-radius: 10px;
  height: 100%;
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
.filter-search {
  width: 240px;
}
.filter-client {
  width: 200px;
}
.filter-date {
  width: 150px;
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

.muted {
  color: var(--el-text-color-placeholder);
}
.note-cell {
  color: var(--el-text-color-regular);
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
  padding: 14px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 10px;
}
.mobile-item__main {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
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
.mobile-note {
  font-size: 13px;
  color: var(--el-text-color-regular);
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
  .filters {
    flex-direction: column;
    align-items: stretch;
  }
  .filters .filter-search,
  .filters .filter-client,
  .filters .filter-date,
  .filters .filter-reset {
    width: 100%;
  }
  .pagination-container {
    justify-content: center;
  }
}
</style>
