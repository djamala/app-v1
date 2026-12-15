<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import ClientFormDialog from './ClientFormDialog.vue'

const props = defineProps({
  clients: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const typeClient = ref(props.filters?.type_client || '')
const avecDette = ref(!!props.filters?.avec_dette)
const perPage = ref(Number(props.filters?.per_page) || 25)

const sortField = ref(props.filters?.sort || 'created_at')
const sortDirection = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedClients = ref(props.clients)

watch(
  () => props.clients,
  (newVal) => {
    if (newVal?.data) displayedClients.value = newVal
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
  type_client: typeClient.value || undefined,
  avec_dette: avecDette.value ? 1 : undefined,
  sort: sortField.value || 'created_at',
  direction: sortDirection.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('clients.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['clients'],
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
  typeClient.value = ''
  avecDette.value = false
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

/* ==============================================================
   STATUT / DETTE
   ============================================================== */
const aDette = (client) => Number(client.solde_actuel) > 0
const estGrossiste = (client) => client.type_client === 'gros'

const soldeTagType = (client) => {
  if (!aDette(client)) return 'success'
  return Number(client.solde_actuel) > 0 ? 'danger' : 'info'
}

const soldeLabel = (client) => (aDette(client) ? `Dette : ${formatPrice(client.solde_actuel)}` : 'À jour')

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirClient = (client) => {
  if (!route().has('clients.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('clients.show', client))
}

const dialogOpen = ref(false)
const clientEnEdition = ref(null)

const ouvrirCreation = () => {
  clientEnEdition.value = null
  dialogOpen.value = true
}

const ouvrirEdition = (client) => {
  clientEnEdition.value = client
  dialogOpen.value = true
}

const supprimerClient = async (client) => {
  try {
    await ElMessageBox.confirm(
      `Supprimer le client « ${client.nom} » ?\n\n` + `Cette action est réversible (soft delete) mais le client ` + `n'apparaîtra plus dans les listes.`,
      'Supprimer le client',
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

  router.delete(route('clients.destroy', client.id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success(`Client « ${client.nom} » supprimé.`),
    onError: (errors) => {
      ElMessage.error(Object.values(errors)[0] || 'Erreur lors de la suppression.')
    }
  })
}

/* ==============================================================
   HANDLER UNIQUE DU DROPDOWN
   ============================================================== */
const handleAction = (command, client) => {
  switch (command) {
    case 'show':
      return voirClient(client)
    case 'edit':
      return ouvrirEdition(client)
    case 'delete':
      return supprimerClient(client)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Clients" />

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
          <h2>Liste des clients</h2>
          <span class="card-header__count"> {{ displayedClients.total }} client(s) </span>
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
          Nouveau client
        </ElButton>
      </div>
    </template>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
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
        v-model="typeClient"
        placeholder="Type de client"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          label="Tous les clients"
          value=""
        />
        <ElOption
          label="Détail"
          value="detail"
        />
        <ElOption
          label="Gros"
          value="gros"
        />
      </ElSelect>

      <ElCheckbox
        v-model="avecDette"
        @change="applyFilters"
      >
        Uniquement les clients endettés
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
          sortable="custom"
          align="center"
        >
          <template #default="{ row }">
            <span class="client-id">#{{ row.id }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="nom"
          label="Nom"
          min-width="180"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>{{ row.nom }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Téléphone"
          min-width="150"
        >
          <template #default="{ row }">
            {{ row.telephone || '-' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Adresse"
          min-width="180"
        >
          <template #default="{ row }">
            {{ row.adresse || '-' }}
          </template>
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
          prop="solde_actuel"
          label="Solde"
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
          <span
            v-if="client.adresse"
            class="mobile-date"
          >
            {{ client.adresse }}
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
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, client)"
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
        :total="displayedClients.total"
        :page-size="perPage"
        :current-page="displayedClients.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>

  <ClientFormDialog
    v-model="dialogOpen"
    :client="clientEnEdition"
    @saved="() => visit({ page: displayedClients.current_page })"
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
