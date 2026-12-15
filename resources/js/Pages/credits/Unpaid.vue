<script setup>
import RemboursementDialog from '@/Components/RemboursementDialog.vue'
import { Head, router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  ventes: { type: Object, required: true },
  totaux: { type: Object, default: () => ({}) },
  clients: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  moyens: { type: Array, default: () => [] }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const clientId = ref(props.filters?.client_id || null)
const dateDebut = ref(props.filters?.date_debut || null)
const dateFin = ref(props.filters?.date_fin || null)
const perPage = ref(Number(props.filters?.per_page) || 25)

const sortField = ref(props.filters?.sort || 'created_at')
const sortDir = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedVentes = ref(props.ventes)

watch(
  () => props.ventes,
  (v) => {
    if (v?.data) displayedVentes.value = v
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
  client_id: clientId.value || undefined,
  date_debut: dateDebut.value || undefined,
  date_fin: dateFin.value || undefined,
  sort: sortField.value || 'created_at',
  direction: sortDir.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('credits.unpaid'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['ventes', 'totaux', 'clients', 'filters'],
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

const reset = () => {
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

const handleSortChange = ({ prop, order }) => {
  if (!order || !prop) {
    sortField.value = 'created_at'
    sortDir.value = 'desc'
  } else {
    sortField.value = prop
    sortDir.value = order === 'ascending' ? 'asc' : 'desc'
  }
  visit({ page: 1 })
}

const defaultSort = computed(() => ({
  prop: sortField.value,
  order: sortDir.value === 'asc' ? 'ascending' : 'descending'
}))

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatPrice = (v) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(v || 0))

const formatDate = (d) => {
  if (!d) return '-'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'short',
    timeStyle: 'short'
  }).format(new Date(d))
}

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirClient = (client) => {
  if (!client?.id) return
  if (!route().has('credits.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('credits.show', client.id))
}

// const encaisser = async (vente) => {
//   if (Number(vente.reste_a_payer) <= 0) {
//     return ElMessage.info('Cette vente est déjà soldée.')
//   }

//   let montant
//   try {
//     const { value } = await ElMessageBox.prompt(
//       `Encaisser un remboursement pour le reçu ${vente.numero_recu}.\n` + `Client : ${vente.client?.nom || 'Client comptoir'}\n` + `Reste dû : ${formatPrice(vente.reste_a_payer)}`,
//       'Remboursement',
//       {
//         confirmButtonText: 'Encaisser',
//         cancelButtonText: 'Annuler',
//         inputType: 'number',
//         inputPlaceholder: `Montant (max ${vente.reste_a_payer})`,
//         inputValidator: (v) => {
//           const n = Number(v)
//           if (!n || n <= 0) return 'Montant invalide.'
//           if (n > Number(vente.reste_a_payer)) return 'Le montant dépasse le reste dû.'
//           return true
//         }
//       }
//     )
//     montant = Number(value)
//   } catch {
//     return
//   }

//   router.post(
//     route('caisse.ventes.rembourser', vente.id),
//     { montant },
//     {
//       preserveScroll: true,
//       onSuccess: () => ElMessage.success('Remboursement enregistré.'),
//       onError: (errors) => {
//         ElMessage.error(Object.values(errors)[0] || 'Erreur lors du remboursement.')
//       }
//     }
//   )
// }

/* ==============================================================
   REMBOURSEMENT (défini AVANT handleAction)
   ============================================================== */
const estAnnulee = (vente) => !!vente.annulee_at
const estPayee = (vente) => Number(vente.reste_a_payer) <= 0

const dialogRemboursement = ref(false)
const venteARembourser = ref(null)

const ouvrirRemboursement = (vente) => {
  if (estAnnulee(vente)) return ElMessage.info('Vente annulée.')
  if (estPayee(vente)) return ElMessage.info('Cette vente est déjà soldée.')

  venteARembourser.value = vente
  dialogRemboursement.value = true
}

const onRemboursementSuccess = (vente) => {
  // Inertia recharge automatiquement la page après le router.post
  // du composant. On n'a rien à faire, sauf si on veut un comportement
  // custom (logger, analytics, etc.)
  venteARembourser.value = null
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Impayés" />

  <!-- ==========================================================
       BANDEAU TOTAUX
       ========================================================== -->
  <ElRow
    :gutter="12"
    style="margin-bottom: 16px"
  >
    <ElCol
      :xs="24"
      :md="8"
    >
      <ElCard
        shadow="never"
        class="totaux-card"
      >
        <ElStatistic title="Total impayé">
          <template #default>
            <span class="totaux-value totaux-value--danger">
              {{ formatPrice(totaux.total_impaye) }}
            </span>
          </template>
        </ElStatistic>
      </ElCard>
    </ElCol>

    <ElCol
      :xs="24"
      :md="8"
    >
      <ElCard
        shadow="never"
        class="totaux-card"
      >
        <ElStatistic
          title="Ventes non soldées"
          :value="totaux.nb_ventes ?? 0"
        />
      </ElCard>
    </ElCol>

    <ElCol
      :xs="24"
      :md="8"
    >
      <ElCard
        shadow="never"
        class="totaux-card"
      >
        <ElStatistic
          title="Clients concernés"
          :value="totaux.nb_clients ?? 0"
        />
      </ElCard>
    </ElCol>
  </ElRow>

  <!-- ==========================================================
       LISTE
       ========================================================== -->
  <ElCard
    shadow="never"
    class="data-table-card"
  >
    <template #header>
      <div class="card-header">
        <div class="card-header__title">
          <h2>Ventes impayées</h2>
          <span class="card-header__count"> {{ displayedVentes.total }} vente(s) </span>
        </div>
      </div>
    </template>

    <!-- FILTRES -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher un reçu..."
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
        v-model="clientId"
        placeholder="Client"
        clearable
        filterable
        class="filter-select-wide"
        @change="applyFilters"
      >
        <ElOption
          v-for="c in clients"
          :key="c.id"
          :label="c.nom"
          :value="c.id"
        />
      </ElSelect>

      <div class="filters__dates">
        <ElDatePicker
          v-model="dateDebut"
          type="date"
          placeholder="Date début"
          value-format="YYYY-MM-DD"
          format="DD/MM/YYYY"
          class="filter-date"
          @change="applyFilters"
        />
        <span class="filters__separator">→</span>
        <ElDatePicker
          v-model="dateFin"
          type="date"
          placeholder="Date fin"
          value-format="YYYY-MM-DD"
          format="DD/MM/YYYY"
          class="filter-date"
          @change="applyFilters"
        />
      </div>

      <ElButton
        class="filter-reset"
        @click="reset"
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
        :data="displayedVentes.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucune vente impayée"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="numero_recu"
          label="N° Reçu"
          min-width="155"
          sortable="custom"
        >
          <template #default="{ row }">
            <span class="receipt-number">{{ row.numero_recu }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="created_at"
          label="Date"
          min-width="155"
          sortable="custom"
        >
          <template #default="{ row }">{{ formatDate(row.created_at) }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Client"
          min-width="180"
        >
          <template #default="{ row }">
            <span
              v-if="row.client?.id"
              class="client-link"
              @click="voirClient(row.client)"
            >
              {{ row.client.nom }}
            </span>
            <span v-else>Client comptoir</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="type_vente"
          label="Type"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="row.type_vente === 'gros' ? 'warning' : 'info'"
              effect="light"
              round
            >
              {{ row.type_vente === 'gros' ? 'Gros' : 'Détail' }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Articles"
          width="100"
          align="center"
        >
          <template #default="{ row }">{{ row.nombre_articles ?? 0 }}</template>
        </ElTableColumn>

        <ElTableColumn
          prop="total"
          label="Total"
          min-width="130"
          align="right"
        >
          <template #default="{ row }">
            <strong>{{ formatPrice(row.total) }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Payé"
          min-width="130"
          align="right"
        >
          <template #default="{ row }">
            <span class="paid-amount">{{ formatPrice(row.montant_paye) }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="reste_a_payer"
          label="Reste dû"
          min-width="140"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            <span class="remaining-amount">{{ formatPrice(row.reste_a_payer) }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Actions"
          width="140"
          align="center"
          fixed="right"
        >
          <template #default="{ row }">
            <ElButton
              v-if="Number(row.reste_a_payer) > 0"
              type="primary"
              size="small"
              @click="ouvrirRemboursement(row)"
            >
              <AppIcon
                icon="ri:money-dollar-circle-line"
                style="margin-right: 4px"
              />
              Encaisser
            </ElButton>
            <ElTag
              v-else
              type="success"
              effect="light"
              round
              >Soldée</ElTag
            >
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
        v-if="!displayedVentes.data.length"
        description="Aucune vente impayée"
        :image-size="80"
      />

      <div
        v-for="vente in displayedVentes.data"
        :key="vente.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong class="receipt-number">{{ vente.numero_recu }}</strong>
            <ElTag
              :type="vente.type_vente === 'gros' ? 'warning' : 'info'"
              round
            >
              {{ vente.type_vente === 'gros' ? 'Gros' : 'Détail' }}
            </ElTag>
          </div>

          <span class="mobile-date">{{ formatDate(vente.created_at) }}</span>

          <span
            v-if="vente.client?.id"
            class="client-link"
            @click="voirClient(vente.client)"
          >
            {{ vente.client.nom }}
          </span>
          <span v-else>Client comptoir</span>

          <div class="mobile-item__meta">
            <strong>{{ formatPrice(vente.total) }}</strong>
            <span>{{ vente.nombre_articles ?? 0 }} article(s)</span>
          </div>

          <div class="mobile-item__meta">
            <span>Payé : {{ formatPrice(vente.montant_paye) }}</span>
            <span class="remaining-amount"> Reste : {{ formatPrice(vente.reste_a_payer) }} </span>
          </div>
        </div>

        <ElButton
          v-if="Number(vente.reste_a_payer) > 0"
          type="primary"
          circle
          size="small"
          @click="encaisser(vente)"
        >
          <AppIcon icon="ri:money-dollar-circle-line" />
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
        :total="displayedVentes.total"
        :page-size="perPage"
        :current-page="displayedVentes.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>

  <!-- ============================================================
       DIALOG REMBOURSEMENT
       ============================================================ -->
  <RemboursementDialog
    v-model="dialogRemboursement"
    :vente="venteARembourser"
    :client-nom="venteARembourser?.client?.nom"
    :moyens="moyens"
    :redirect-to="route('credits.unpaid', $page.props.filters)"
    @success="onRemboursementSuccess"
  />
</template>

<style scoped>
/* ==============================================================
   BANDEAU TOTAUX
   ============================================================== */
.totaux-card :deep(.el-card__body) {
  padding: 16px 20px;
}
.totaux-value {
  font-size: 22px;
  font-weight: 700;
}
.totaux-value--danger {
  color: var(--el-color-danger);
}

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
.filters .filter-search {
  width: 240px;
}
.filters .filter-select-wide {
  width: 220px;
}

.filters__dates {
  display: flex;
  align-items: center;
  gap: 6px;
  flex: 0 0 auto;
}
.filters .filter-date {
  width: 145px;
}
.filters__separator {
  color: var(--el-text-color-secondary);
  font-size: 12px;
  user-select: none;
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

.receipt-number {
  font-weight: 600;
  color: var(--el-color-primary);
}
.client-link {
  color: var(--el-color-primary);
  cursor: pointer;
  font-weight: 500;
}
.client-link:hover {
  text-decoration: underline;
}
.paid-amount {
  color: var(--el-color-success);
  font-weight: 500;
}
.remaining-amount {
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
  .filters {
    flex-direction: column;
    align-items: stretch;
  }
  .filters .filter-search,
  .filters .filter-select-wide,
  .filters .filter-date,
  .filters .filter-reset {
    width: 100%;
  }
  .filters__dates {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .filters__separator {
    display: none;
  }
  .pagination-container {
    justify-content: center;
  }
}
</style>
