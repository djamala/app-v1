<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  factures: { type: Object, required: true },
  totaux: { type: Object, default: () => ({}) },
  fournisseurs: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const fournisseurId = ref(props.filters?.fournisseur_id || null)
const statut = ref(props.filters?.statut || '')
const enRetard = ref(Boolean(props.filters?.en_retard))
const dateDebut = ref(props.filters?.date_debut || '')
const dateFin = ref(props.filters?.date_fin || '')
const perPage = ref(Number(props.filters?.per_page) || 25)

const sortField = ref(props.filters?.sort || 'date_facture')
const sortDirection = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedFactures = ref(props.factures)

watch(
  () => props.factures,
  (newVal) => {
    if (newVal?.data) displayedFactures.value = newVal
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
  fournisseur_id: fournisseurId.value || undefined,
  statut: statut.value || undefined,
  en_retard: enRetard.value || undefined,
  date_debut: dateDebut.value || undefined,
  date_fin: dateFin.value || undefined,
  sort: sortField.value || 'date_facture',
  direction: sortDirection.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('factures-fournisseurs.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['factures', 'totaux', 'filters'],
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
  fournisseurId.value = null
  statut.value = ''
  enRetard.value = false
  dateDebut.value = ''
  dateFin.value = ''
  visit({ page: 1 })
}

const handleCurrentChange = (page) => visit({ page })

const handleSizeChange = (size) => {
  perPage.value = size
  visit({ page: 1 })
}

const handleSortChange = ({ prop, order }) => {
  if (!order || !prop) {
    sortField.value = 'date_facture'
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

/* ==============================================================
   STATUTS
   ============================================================== */
const statutOptions = [
  { value: 'en_attente', label: 'En attente', type: 'info', icon: 'ri:time-line' },
  { value: 'rapprochee', label: 'Rapprochée', type: 'primary', icon: 'ri:link' },
  { value: 'payee', label: 'Payée', type: 'success', icon: 'ri:check-double-line' },
  { value: 'annulee', label: 'Annulée', type: 'danger', icon: 'ri:close-circle-line' }
]

const statutTagType = (statut) => statutOptions.find((s) => s.value === statut)?.type || 'info'

const statutLabel = (facture) => statutOptions.find((s) => s.value === facture.statut)?.label || facture.statut

const statutIcon = (statut) => statutOptions.find((s) => s.value === statut)?.icon || 'ri:question-line'

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirFacture = (facture) => {
  if (!route().has('factures-fournisseurs.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('factures-fournisseurs.show', facture.id))
}

const ouvrirCreation = () => {
  if (!route().has('factures-fournisseurs.create')) {
    return ElMessage.warning('Page de création non disponible.')
  }
  router.visit(route('factures-fournisseurs.create'))
}

const handleAction = (command, facture) => {
  switch (command) {
    case 'show':
      return voirFacture(facture)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Factures fournisseurs" />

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
          <h2>Factures fournisseurs</h2>
          <span class="card-header__count"> {{ displayedFactures.total }} facture(s) </span>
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
          Nouvelle facture
        </ElButton>
      </div>
    </template>

    <!-- ==========================================================
         TOTAUX
         ========================================================== -->
    <div class="totaux">
      <div class="totaux__item">
        <span class="totaux__label">Total factures</span>
        <span class="totaux__value">{{ totaux.total_factures ?? 0 }}</span>
      </div>

      <div
        v-if="totaux.en_attente !== undefined"
        class="totaux__item"
      >
        <span class="totaux__label">En attente</span>
        <span class="totaux__value totaux__value--warning">
          {{ totaux.en_attente ?? 0 }}
        </span>
      </div>

      <div
        v-if="totaux.en_retard !== undefined"
        class="totaux__item"
      >
        <span class="totaux__label">En retard</span>
        <span class="totaux__value totaux__value--danger">
          {{ totaux.en_retard ?? 0 }}
        </span>
      </div>

      <div class="totaux__item">
        <span class="totaux__label">Montant dû</span>
        <span class="totaux__value totaux__value--danger">
          {{ formatPrice(totaux.montant_du) }}
        </span>
      </div>
    </div>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher (n° facture, fournisseur)..."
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
        v-model="fournisseurId"
        placeholder="Fournisseur"
        clearable
        filterable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          v-for="f in fournisseurs"
          :key="f.id"
          :label="f.nom"
          :value="f.id"
        />
      </ElSelect>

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

      <ElCheckbox
        v-model="enRetard"
        @change="applyFilters"
      >
        En retard uniquement
      </ElCheckbox>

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
        :data="displayedFactures.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucune facture trouvée"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="numero_facture"
          label="N° facture"
          min-width="160"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>#{{ row.numero_facture }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Fournisseur"
          min-width="180"
        >
          <template #default="{ row }">
            {{ row.fournisseur?.nom || '-' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="date_facture"
          label="Date"
          width="140"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatDate(row.date_facture) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Échéance"
          width="150"
        >
          <template #default="{ row }">
            <span :class="{ 'text-danger': row.en_retard }">
              {{ formatDate(row.date_echeance) }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="statut"
          label="Statut"
          width="150"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="statutTagType(row.statut)"
              effect="light"
              round
            >
              <AppIcon
                :icon="statutIcon(row.statut)"
                style="margin-right: 4px"
              />
              {{ statutLabel(row) }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Réceptions"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              v-if="row.receptions_count > 0"
              type="info"
              effect="plain"
              round
            >
              {{ row.receptions_count }}
            </ElTag>
            <span
              v-else
              class="text-muted"
              >—</span
            >
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="montant_ttc"
          label="Montant TTC"
          width="150"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>{{ formatPrice(row.montant_ttc) }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="montant_paye"
          label="Payé"
          width="140"
          align="right"
        >
          <template #default="{ row }">
            {{ formatPrice(row.montant_paye) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="reste_a_payer"
          label="Reste à payer"
          width="150"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            <span :class="{ 'text-danger': Number(row.reste_a_payer) > 0 }">
              {{ formatPrice(row.reste_a_payer) }}
            </span>
          </template>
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
                </ElDropdownMenu>
              </template>
            </ElDropdown>
          </template>
        </ElTableColumn>
      </ElTable>

      <!-- Alerte en retard global -->
      <ElAlert
        v-if="(totaux.en_retard ?? 0) > 0"
        type="error"
        :closable="false"
        show-icon
        style="margin-top: 16px"
        :title="`${totaux.en_retard} facture(s) en retard`"
        description="Ces factures sont échues et impayées. Cliquez sur le filtre « En retard uniquement » pour les afficher."
      />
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
        v-if="!displayedFactures.data.length"
        description="Aucune facture trouvée"
        :image-size="80"
      />

      <div
        v-for="facture in displayedFactures.data"
        :key="facture.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>#{{ facture.numero_facture }}</strong>
            <ElTag
              :type="statutTagType(facture.statut)"
              effect="light"
              round
            >
              {{ statutLabel(facture) }}
            </ElTag>
          </div>

          <span class="mobile-date">
            {{ facture.fournisseur?.nom || '-' }}
          </span>

          <span class="mobile-date">
            {{ formatDate(facture.date_facture) }}
            <template v-if="facture.date_echeance"> · Échéance : {{ formatDate(facture.date_echeance) }} </template>
          </span>

          <div class="mobile-item__meta">
            <strong>{{ formatPrice(facture.montant_ttc) }}</strong>
            <ElTag
              v-if="Number(facture.reste_a_payer) > 0"
              type="danger"
              effect="light"
              round
            >
              Dû : {{ formatPrice(facture.reste_a_payer) }}
            </ElTag>
            <ElTag
              v-else
              type="success"
              effect="light"
              round
            >
              Payée
            </ElTag>
          </div>

          <div
            v-if="facture.en_retard"
            class="mobile-retard"
          >
            <AppIcon icon="ri:error-warning-line" />
            En retard
          </div>
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, facture)"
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
        :total="displayedFactures.total"
        :page-size="perPage"
        :current-page="displayedFactures.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>
</template>

<style scoped>
/* ============================================================
   EN-TÊTE
   ============================================================ */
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
  gap: 12px;
}

.card-header__title h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
}

.card-header__count {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

/* ============================================================
   TOTAUX
   ============================================================ */
.totaux {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 12px;
  margin-bottom: 16px;
  padding: 16px;
  background: var(--el-fill-color-light);
  border-radius: 8px;
}

.totaux__item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.totaux__label {
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  color: var(--el-text-color-secondary);
}

.totaux__value {
  font-size: 18px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  color: var(--el-text-color-primary);
}

.totaux__value--warning {
  color: var(--el-color-warning);
}
.totaux__value--danger {
  color: var(--el-color-danger);
}
.totaux__value--success {
  color: var(--el-color-success);
}
.totaux__value--primary {
  color: var(--el-color-primary);
}

/* ============================================================
   FILTRES
   ============================================================ */
.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}

.filter-search {
  width: 280px;
}
.filter-select {
  width: 180px;
}
.filter-date {
  width: 160px;
}

/* ============================================================
   TABLEAU
   ============================================================ */
.table-wrapper {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  overflow: hidden;
}

.table-wrapper :deep(.table-header) {
  background: var(--el-fill-color-light) !important;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.text-danger {
  color: var(--el-color-danger);
}
.text-muted {
  color: var(--el-text-color-placeholder);
}

/* ============================================================
   MOBILE
   ============================================================ */
.mobile-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.mobile-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px;
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
}

.mobile-item__main {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.mobile-item__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;
}

.mobile-date {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.mobile-item__meta {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 6px;
  font-size: 14px;
}

.mobile-retard {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-top: 6px;
  font-size: 12px;
  color: var(--el-color-danger);
  font-weight: 600;
}

/* ============================================================
   PAGINATION
   ============================================================ */
.pagination-container {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 768px) {
  .totaux {
    grid-template-columns: repeat(2, 1fr);
  }
  .filter-search,
  .filter-select,
  .filter-date {
    width: 100%;
  }
  .card-header {
    flex-direction: column;
    align-items: stretch;
  }
  .is-block {
    width: 100%;
  }
}
</style>
