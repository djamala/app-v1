<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  receptions: { type: Object, required: true },
  totaux: { type: Object, default: () => ({}) },
  fournisseurs: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const fournisseurId = ref(props.filters?.fournisseur_id || null)
const dateDebut = ref(props.filters?.date_debut || '')
const dateFin = ref(props.filters?.date_fin || '')
const facturation = ref(props.filters?.facturation || null)
const perPage = ref(Number(props.filters?.per_page) || 25)

const sortField = ref(props.filters?.sort || 'date_reception')
const sortDirection = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedReceptions = ref(props.receptions)

watch(
  () => props.receptions,
  (newVal) => {
    if (newVal?.data) displayedReceptions.value = newVal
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
  date_debut: dateDebut.value || undefined,
  date_fin: dateFin.value || undefined,
  facturation: facturation.value || undefined,
  sort: sortField.value || 'date_reception',
  direction: sortDirection.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('receptions.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['receptions', 'totaux', 'filters'],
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
  dateDebut.value = ''
  dateFin.value = ''
  facturation.value = null
  visit({ page: 1 })
}

const handleCurrentChange = (page) => visit({ page })

const handleSizeChange = (size) => {
  perPage.value = size
  visit({ page: 1 })
}

const handleSortChange = ({ prop, order }) => {
  if (!order || !prop) {
    sortField.value = 'date_reception'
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
   STATUTS DE RÉCEPTION
   ============================================================== */
const statutOptions = [
  { value: 'brouillon', label: 'Brouillon', type: 'info' },
  { value: 'validee', label: 'Validée', type: 'success' },
  { value: 'annulee', label: 'Annulée', type: 'danger' }
]

const statutTagType = (statut) => statutOptions.find((s) => s.value === statut)?.type || 'info'

const statutLabel = (reception) =>
  reception.statut === 'validee' ? 'Validée' : reception.statut === 'brouillon' ? 'Brouillon' : reception.statut === 'annulee' ? 'Annulée' : reception.statut

/* ==============================================================
   STATUTS DE FACTURATION
   ============================================================== */
const facturationOptions = [
  { value: 'non_facturee', label: 'À facturer', type: 'danger' },
  { value: 'partielle', label: 'Partiellement facturée', type: 'warning' },
  { value: 'facturee', label: 'Facturée', type: 'success' }
]

const facturationTagType = (s) => facturationOptions.find((o) => o.value === s)?.type || 'info'
const facturationLabel = (s) => facturationOptions.find((o) => o.value === s)?.label || '-'

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirReception = (reception) => {
  if (!route().has('receptions.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('receptions.show', reception.id))
}

const voirCommande = (reception) => {
  if (!route().has('commandes.show') || !reception.commande?.id) {
    return ElMessage.warning('Commande non disponible.')
  }
  router.visit(route('commandes.show', reception.commande.id))
}

const handleAction = (command, reception) => {
  switch (command) {
    case 'show':
      return voirReception(reception)
    case 'commande':
      return voirCommande(reception)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Réceptions" />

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
          <h2>Réceptions</h2>
          <span class="card-header__count"> {{ displayedReceptions.total }} réception(s) </span>
        </div>

        <ElButton
          v-if="route().has('commandes-fournisseurs.index')"
          :class="{ 'is-block': isMobile }"
          @click="router.visit(route('commandes-fournisseurs.index'))"
        >
          <AppIcon
            icon="ri:arrow-left-line"
            style="margin-right: 4px"
          />
          Voir les commandes
        </ElButton>
      </div>
    </template>

    <!-- ==========================================================
         TOTAUX
         ========================================================== -->
    <div class="totaux">
      <div class="totaux__item">
        <span class="totaux__label">Total réceptions</span>
        <span class="totaux__value">{{ totaux.total_receptions ?? 0 }}</span>
      </div>

      <div
        v-if="totaux.ce_mois !== undefined"
        class="totaux__item"
      >
        <span class="totaux__label">Ce mois</span>
        <span class="totaux__value totaux__value--primary">
          {{ totaux.ce_mois ?? 0 }}
        </span>
      </div>

      <div
        v-if="totaux.montant_total !== undefined"
        class="totaux__item"
      >
        <span class="totaux__label">Montant total</span>
        <span class="totaux__value totaux__value--success">
          {{ formatPrice(totaux.montant_total) }}
        </span>
      </div>
    </div>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher (n° réception)..."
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
        v-model="facturation"
        placeholder="Facturation"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          v-for="o in facturationOptions"
          :key="o.value"
          :label="o.label"
          :value="o.value"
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

    <!-- ==========================================================
         TABLEAU DESKTOP
         ========================================================== -->
    <div
      v-if="!isMobile"
      class="table-wrapper"
    >
      <ElTable
        v-loading="loading"
        :data="displayedReceptions.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucune réception trouvée"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="numero_reception"
          label="N° réception"
          min-width="160"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>#{{ row.numero_reception }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Commande"
          min-width="150"
        >
          <template #default="{ row }">
            <span v-if="row.commande"> #{{ row.commande.numero_commande }} </span>
            <span
              v-else
              class="text-muted"
              >—</span
            >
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
          prop="date_reception"
          label="Date"
          width="140"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatDate(row.date_reception) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="statut"
          label="Statut"
          width="120"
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
          prop="lignes_count"
          label="Lignes"
          width="90"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              type="primary"
              effect="plain"
              round
            >
              {{ row.lignes_count }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="montant_total"
          label="Montant"
          width="150"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>{{ formatPrice(row.montant_total) }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Facturation"
          width="190"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="facturationTagType(row.statut_facturation)"
              effect="light"
              round
            >
              {{ facturationLabel(row.statut_facturation) }}
            </ElTag>
            <div
              v-if="row.statut_facturation === 'partielle'"
              class="text-muted"
              style="font-size: 12px"
            >
              {{ formatPrice(row.montant_facture) }} / {{ formatPrice(row.montant_total) }}
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Réceptionné par"
          width="160"
        >
          <template #default="{ row }">
            {{ row.user?.name || '-' }}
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

                  <ElDropdownItem
                    v-if="row.commande"
                    command="commande"
                    divided
                  >
                    <AppIcon
                      icon="ri:file-list-3-line"
                      style="margin-right: 8px"
                    />
                    Voir la commande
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
        v-if="!displayedReceptions.data.length"
        description="Aucune réception trouvée"
        :image-size="80"
      />

      <div
        v-for="reception in displayedReceptions.data"
        :key="reception.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>#{{ reception.numero_reception }}</strong>
            <ElTag
              :type="statutTagType(reception.statut)"
              effect="light"
              round
            >
              {{ statutLabel(reception) }}
            </ElTag>
          </div>

          <span class="mobile-date">
            {{ reception.fournisseur?.nom || '-' }}
          </span>

          <span class="mobile-date">
            {{ formatDate(reception.date_reception) }}
            <template v-if="reception.commande"> · Cmd #{{ reception.commande.numero_commande }} </template>
          </span>

          <div class="mobile-item__meta">
            <strong>{{ formatPrice(reception.montant_total) }}</strong>
            <ElTag
              :type="facturationTagType(reception.statut_facturation)"
              effect="light"
              round
            >
              {{ facturationLabel(reception.statut_facturation) }}
            </ElTag>
            <ElTag
              type="primary"
              effect="plain"
              round
            >
              {{ reception.lignes_count }} ligne(s)
            </ElTag>
          </div>

          <div
            v-if="reception.user"
            class="mobile-receptions"
          >
            <AppIcon icon="ri:user-line" />
            {{ reception.user.name }}
          </div>
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, reception)"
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
              <ElDropdownItem
                v-if="reception.commande"
                command="commande"
                divided
              >
                Voir la commande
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
        :total="displayedReceptions.total"
        :page-size="perPage"
        :current-page="displayedReceptions.current_page"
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
   TOTAUX
   ============================================================== */
.totaux {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}
.totaux__item {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 10px 16px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  background: var(--el-fill-color-lighter);
  min-width: 180px;
}
.totaux__label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}
.totaux__value {
  font-size: 18px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.totaux__value--warning {
  color: var(--el-color-warning);
}
.totaux__value--danger {
  color: var(--el-color-danger);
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
  width: 240px;
}
.filters .filter-select {
  width: 180px;
}
.filters .filter-date {
  width: 160px;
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
  min-width: 1400px;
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
  .filters .filter-date,
  .filters .filter-reset {
    width: 100%;
  }
  .totaux {
    flex-direction: column;
  }
  .totaux__item {
    width: 100%;
  }
  .pagination-container {
    justify-content: center;
  }
}
</style>
