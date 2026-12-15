<script setup>
import { Head, router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  clients: { type: Object, required: true },
  totaux: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const statut = ref(props.filters?.statut || '')
const perPage = ref(Number(props.filters?.per_page) || 25)
const sortField = ref(props.filters?.sort || 'solde_actuel')
const sortDir = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedClients = ref(props.clients)

watch(
  () => props.clients,
  (v) => {
    if (v?.data) displayedClients.value = v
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
  statut: statut.value || undefined,
  sort: sortField.value || 'solde_actuel',
  direction: sortDir.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('credits.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['clients', 'totaux', 'filters'],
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
  statut.value = ''
  visit({ page: 1 })
}

const handleCurrentChange = (page) => visit({ page })
const handleSizeChange = (size) => {
  perPage.value = size
  visit({ page: 1 })
}

const handleSortChange = ({ prop, order }) => {
  if (!order || !prop) {
    sortField.value = 'solde_actuel'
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
   STATUT / DETTE
   ============================================================== */
const aDette = (c) => Number(c.solde_actuel) > 0
const estGrossiste = (c) => c.type_client === 'gros'
const soldeTagType = (c) => (aDette(c) ? 'danger' : 'success')
const soldeLabel = (c) => (aDette(c) ? formatPrice(c.solde_actuel) : 'À jour')

/* ==============================================================
   MODAL CREATE / EDIT
   ============================================================== */
// const dialogOpen = ref(false)
// const clientEnEdition = ref(null)

// const ouvrirCreation = () => {
//   clientEnEdition.value = null
//   dialogOpen.value = true
// }
// const ouvrirEdition = (c) => {
//   clientEnEdition.value = c
//   dialogOpen.value = true
// }

// const onSaved = () => visit({ page: displayedClients.value.current_page })

const handleAction = (command, client) => {
  switch (command) {
    case 'show':
      return voirClient(client.id)
    // case 'edit':
    //   return ouvrirEdition(client)
  }
}

/* ==============================================================
   ACTIONS DE BASE
   ============================================================== */
const voirClient = (id) => {
  if (!route().has('credits.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('credits.show', id))
}

const voirImpayesClient = (client) => {
  if (!route().has('credits.unpaid')) {
    return ElMessage.warning('Page des impayés non disponible.')
  }
  router.get(
    route('credits.unpaid'),
    { client_id: client.id },
    {
      preserveState: true,
      preserveScroll: true
    }
  )
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Crédits clients" />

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
        <ElStatistic title="Total dû">
          <template #default>
            <span class="totaux-value totaux-value--danger">
              {{ formatPrice(totaux.total_dette) }}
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
          title="Clients débiteurs"
          :value="totaux.nb_debiteurs ?? 0"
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
        <ElStatistic title="Ventes à crédit">
          <template #default>
            <span class="totaux-value totaux-value--warning">
              {{ formatPrice(totaux.total_ventes_credit) }}
            </span>
          </template>
        </ElStatistic>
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
          <h2>Crédits clients</h2>
          <span class="card-header__count"> {{ displayedClients.total }} client(s) </span>
        </div>

        <!-- <ElButton
          type="primary"
          :class="{ 'is-block': isMobile }"
          @click="ouvrirCreation"
        >
          <AppIcon
            icon="ri:add-line"
            style="margin-right: 4px"
          />
          Nouveau client
        </ElButton> -->
      </div>
    </template>

    <!-- FILTRES -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher (nom ou téléphone)..."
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
        v-model="statut"
        placeholder="Statut"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          label="Tous"
          value=""
        />
        <ElOption
          label="Débiteurs"
          value="debiteurs"
        />
        <ElOption
          label="Sans dette"
          value="sans_dette"
        />
      </ElSelect>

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
        :data="displayedClients.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucun client trouvé"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="id"
          label="ID"
          width="80"
          align="center"
        >
          <template #default="{ row }">
            <span class="client-id">#{{ row.id }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="nom"
          label="Client"
          min-width="180"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>{{ row.nom }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Téléphone"
          min-width="140"
        >
          <template #default="{ row }">{{ row.telephone || '-' }}</template>
        </ElTableColumn>

        <ElTableColumn
          prop="type_client"
          label="Type"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="estGrossiste(row) ? 'warning' : 'info'"
              effect="light"
              round
            >
              {{ estGrossiste(row) ? 'Gros' : 'Détail' }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Ventes"
          width="100"
          align="center"
        >
          <template #default="{ row }">{{ row.ventes_count ?? 0 }}</template>
        </ElTableColumn>

        <ElTableColumn
          prop="solde_actuel"
          label="Solde dû"
          min-width="140"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            <ElTag
              :type="soldeTagType(row)"
              effect="light"
              round
            >
              {{ soldeLabel(row) }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Crédit en cours"
          min-width="150"
          align="right"
        >
          <template #default="{ row }">
            <span :class="{ 'remaining-amount': Number(row.total_credit) > 0 }">
              {{ formatPrice(row.total_credit) }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="created_at"
          label="Créé le"
          min-width="150"
          sortable="custom"
        >
          <template #default="{ row }">{{ formatDate(row.created_at) }}</template>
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
                  <ElDropdownItem command="show">
                    <AppIcon
                      icon="ri:eye-line"
                      style="margin-right: 8px"
                    />
                    Détails crédit
                  </ElDropdownItem>

                  <!-- <ElDropdownItem command="edit">
                    <AppIcon
                      icon="ri:edit-line"
                      style="margin-right: 8px"
                    />
                    Modifier le client
                  </ElDropdownItem> -->

                  <ElDropdownItem
                    divided
                    @click="voirImpayesClient(row)"
                  >
                    <AppIcon
                      icon="ri:error-warning-line"
                      style="margin-right: 8px"
                    />
                    Voir les impayés
                  </ElDropdownItem>
                </ElDropdownMenu>
              </template>
            </ElDropdown>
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
        v-if="!displayedClients.data.length"
        description="Aucun client trouvé"
        :image-size="80"
      />

      <div
        v-for="client in displayedClients.data"
        :key="client.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>{{ client.nom }}</strong>
            <ElTag
              :type="estGrossiste(client) ? 'warning' : 'info'"
              round
            >
              {{ estGrossiste(client) ? 'Gros' : 'Détail' }}
            </ElTag>
          </div>

          <span class="mobile-date">
            {{ client.telephone || 'Téléphone non renseigné' }}
          </span>

          <div class="mobile-item__meta">
            <ElTag
              :type="soldeTagType(client)"
              effect="light"
              round
            >
              {{ soldeLabel(client) }}
            </ElTag>
            <span class="mobile-date">{{ formatDate(client.created_at) }}</span>
          </div>

          <div class="mobile-item__meta">
            <span>{{ client.ventes_count ?? 0 }} vente(s)</span>
            <span :class="{ 'remaining-amount': Number(client.total_credit) > 0 }"> Crédit : {{ formatPrice(client.total_credit) }} </span>
          </div>
        </div>

        <ElDropdown
          trigger="click"
          @command="(cmd) => handleAction(cmd, client)"
        >
          <ElButton
            circle
            size="small"
          >
            <AppIcon icon="ri:more-2-fill" />
          </ElButton>

          <template #dropdown>
            <ElDropdownMenu>
              <ElDropdownItem command="show">Détails crédit</ElDropdownItem>
              <!-- <ElDropdownItem command="edit">Modifier le client</ElDropdownItem> -->
              <ElDropdownItem
                divided
                @click="voirImpayesClient(client)"
              >
                Voir les impayés
              </ElDropdownItem>
            </ElDropdownMenu>
          </template>
        </ElDropdown>
      </div>
    </div>

    <!-- PAGINATION -->
    <div class="pagination-container">
      <ElPagination
        background
        :size="isMobile ? 'small' : 'default'"
        :pager-count="isMobile ? 5 : 7"
        :layout="paginationLayout"
        :total="displayedClients.total"
        :page-size="perPage"
        :current-page="displayedClients.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>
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
.totaux-value--warning {
  color: var(--el-color-warning);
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
  min-width: 1150px;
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
