<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  commandes: { type: Object, required: true },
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
const dateDebut = ref(props.filters?.date_debut || '')
const dateFin = ref(props.filters?.date_fin || '')
const perPage = ref(Number(props.filters?.per_page) || 25)

const sortField = ref(props.filters?.sort || 'date_commande')
const sortDirection = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedCommandes = ref(props.commandes)

watch(
  () => props.commandes,
  (newVal) => {
    if (newVal?.data) displayedCommandes.value = newVal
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
  date_debut: dateDebut.value || undefined,
  date_fin: dateFin.value || undefined,
  sort: sortField.value || 'date_commande',
  direction: sortDirection.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('commandes-fournisseurs.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['commandes'],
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
    sortField.value = 'date_commande'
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
  { value: 'brouillon', label: 'Brouillon', type: 'info' },
  { value: 'commandee', label: 'Commandée', type: 'primary' },
  { value: 'recue_partielle', label: 'Reçue partielle', type: 'warning' },
  { value: 'recue', label: 'Reçue', type: 'success' },
  { value: 'annulee', label: 'Annulée', type: 'danger' }
]

const statutTagType = (statut) => statutOptions.find((s) => s.value === statut)?.type || 'info'

const statutLabel = (commande) => commande.libelle_statut || statutOptions.find((s) => s.value === commande.statut)?.label || commande.statut

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirCommande = (commande) => {
  if (!route().has('commandes.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('commandes.show', commande.id))
}

const ouvrirCreation = () => {
  if (!route().has('commandes.create')) {
    return ElMessage.warning('Page de création non disponible.')
  }
  router.visit(route('commandes.create'))
}

const supprimerCommande = async (commande) => {
  try {
    await ElMessageBox.confirm(`Supprimer la commande « ${commande.numero_commande} » ?\n\n` + `Cette action est irréversible.`, 'Supprimer la commande', {
      confirmButtonText: 'Supprimer',
      cancelButtonText: 'Annuler',
      confirmButtonClass: 'el-button--danger',
      type: 'warning'
    })
  } catch {
    return
  }

  router.delete(route('commandes.destroy', commande.id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success(`Commande « ${commande.numero_commande} » supprimée.`),
    onError: (errors) => {
      ElMessage.error(Object.values(errors)[0] || 'Erreur lors de la suppression.')
    }
  })
}

const handleAction = (command, commande) => {
  switch (command) {
    case 'show':
      return voirCommande(commande)
    case 'delete':
      return supprimerCommande(commande)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Commandes fournisseurs" />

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
          <h2>Commandes fournisseurs</h2>
          <span class="card-header__count"> {{ displayedCommandes.total }} commande(s) </span>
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
          Nouvelle commande
        </ElButton>
      </div>
    </template>

    <!-- ==========================================================
         TOTAUX
         ========================================================== -->
    <div class="totaux">
      <div class="totaux__item">
        <span class="totaux__label">Commandes (hors annulées)</span>
        <span class="totaux__value">{{ totaux.total_commandes ?? 0 }}</span>
      </div>
      <div class="totaux__item">
        <span class="totaux__label">En cours</span>
        <span class="totaux__value totaux__value--warning">
          {{ totaux.en_cours ?? 0 }}
        </span>
      </div>
      <div class="totaux__item">
        <span class="totaux__label">Solde dû total</span>
        <span class="totaux__value totaux__value--danger">
          {{ formatPrice(totaux.total_solde_du) }}
        </span>
      </div>
    </div>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
    <div class="filters">
      <ElInput
        v-model="search"
        placeholder="Rechercher (n° commande)..."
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
        :data="displayedCommandes.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucune commande trouvée"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          prop="numero_commande"
          label="N° commande"
          min-width="150"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>#{{ row.numero_commande }}</strong>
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
          prop="date_commande"
          label="Date commande"
          width="140"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatDate(row.date_commande) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Livraison prévue"
          width="150"
        >
          <template #default="{ row }">
            {{ formatDate(row.date_livraison_prevue) }}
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
          prop="total"
          label="Total"
          width="140"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatPrice(row.total) }}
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
          label="Créée par"
          width="140"
        >
          <template #default="{ row }">
            {{ row.user?.name || '-' }}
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
              <ElButton size="small">
                Actions
                <AppIcon icon="ri:arrow-down-s-line" />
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
        v-if="!displayedCommandes.data.length"
        description="Aucune commande trouvée"
        :image-size="80"
      />

      <div
        v-for="commande in displayedCommandes.data"
        :key="commande.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>#{{ commande.numero_commande }}</strong>
            <ElTag
              :type="statutTagType(commande.statut)"
              effect="light"
              round
            >
              {{ statutLabel(commande) }}
            </ElTag>
          </div>

          <span class="mobile-date">
            {{ commande.fournisseur?.nom || '-' }}
          </span>
          <span class="mobile-date">
            {{ formatDate(commande.date_commande) }}
            <template v-if="commande.date_livraison_prevue"> · Livraison : {{ formatDate(commande.date_livraison_prevue) }} </template>
          </span>

          <div class="mobile-item__meta">
            <span>{{ formatPrice(commande.total) }}</span>
            <ElTag
              v-if="Number(commande.reste_a_payer) > 0"
              type="danger"
              effect="light"
              round
            >
              Dû : {{ formatPrice(commande.reste_a_payer) }}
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
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, commande)"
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
        :total="displayedCommandes.total"
        :page-size="perPage"
        :current-page="displayedCommandes.current_page"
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
