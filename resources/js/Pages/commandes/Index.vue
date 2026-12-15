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
const isTablet = computed(() => width.value >= 768 && width.value < 1200)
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
    only: ['commandes', 'totaux', 'filters'],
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
  { value: 'brouillon', label: 'Brouillon', type: 'info', icon: 'ri:draft-line' },
  { value: 'commandee', label: 'Commandée', type: 'primary', icon: 'ri:send-plane-line' },
  { value: 'recue_partielle', label: 'Reçue partielle', type: 'warning', icon: 'ri:inbox-unarchive-line' },
  { value: 'recue', label: 'Reçue', type: 'success', icon: 'ri:inbox-archive-line' },
  { value: 'cloturee', label: 'Clôturée', type: 'info', icon: 'ri:lock-line' },
  { value: 'annulee', label: 'Annulée', type: 'danger', icon: 'ri:close-circle-line' }
]

const statutTagType = (statut) => statutOptions.find((s) => s.value === statut)?.type || 'info'

const statutLabel = (commande) => commande.libelle_statut || statutOptions.find((s) => s.value === commande.statut)?.label || commande.statut

/* ==============================================================
   ACTIONS CONTEXTUELLES PAR STATUT
   ============================================================== */
const peutReceptionner = (commande) => ['commandee', 'recue_partielle'].includes(commande.statut)
const peutCloturer = (commande) => ['recue', 'recue_partielle'].includes(commande.statut)
const peutSupprimer = (commande) => ['brouillon', 'annulee'].includes(commande.statut)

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

const ouvrirReception = (commande) => {
  if (!route().has('commandes.reception')) {
    return ElMessage.warning('Page de réception non disponible.')
  }
  router.visit(route('commandes.reception', commande.id))
}

const cloturerCommande = async (commande) => {
  const estPartielle = commande.statut === 'recue_partielle'

  const message = estPartielle
    ? `<p>Cette commande a été <strong>partiellement réceptionnée</strong>.</p>
       <p>La clôture <strong>annulera définitivement le solde restant</strong> qui ne sera plus livré.</p>
       <p>Cette action est irréversible.</p>`
    : `<p>Toutes les lignes ont été réceptionnées.</p>
       <p>La clôture libérera l'engagement budgétaire et empêchera toute modification ultérieure.</p>`

  try {
    await ElMessageBox.confirm(message, 'Clôturer la commande ?', {
      dangerouslyUseHTMLString: true,
      confirmButtonText: 'Clôturer',
      cancelButtonText: 'Annuler',
      type: 'warning'
    })
  } catch {
    return
  }

  if (!route().has('commandes.cloturer')) {
    return ElMessage.warning('Action de clôture non disponible.')
  }

  router.post(
    route('commandes.cloturer', commande.id),
    {},
    {
      preserveScroll: true,
      onSuccess: () => ElMessage.success(`Commande « ${commande.numero_commande} » clôturée.`),
      onError: (errors) => {
        ElMessage.error(Object.values(errors || {}).flat()[0] || 'Erreur lors de la clôture.')
      }
    }
  )
}

const supprimerCommande = async (commande) => {
  try {
    await ElMessageBox.confirm(`Supprimer la commande « ${commande.numero_commande} » ?\n\nCette action est irréversible.`, 'Supprimer la commande', {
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
      ElMessage.error(Object.values(errors || {}).flat()[0] || 'Erreur lors de la suppression.')
    }
  })
}

const handleAction = (command, commande) => {
  switch (command) {
    case 'show':
      return voirCommande(commande)
    case 'receptionner':
      return ouvrirReception(commande)
    case 'cloturer':
      return cloturerCommande(commande)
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
          <span class="card-header__count">{{ displayedCommandes.total }} commande(s)</span>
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
    <div
      class="totaux"
      :class="{ 'totaux--mobile': isMobile }"
    >
      <div class="totaux__item">
        <span class="totaux__label">Commandes</span>
        <span class="totaux__value">{{ totaux.total_commandes ?? 0 }}</span>
      </div>

      <div class="totaux__item">
        <span class="totaux__label">En cours</span>
        <span class="totaux__value totaux__value--warning">
          {{ totaux.en_cours ?? 0 }}
        </span>
      </div>

      <div
        v-if="totaux.recues_partiellement !== undefined"
        class="totaux__item"
      >
        <span class="totaux__label">Partielles</span>
        <span class="totaux__value totaux__value--warning">
          {{ totaux.recues_partiellement ?? 0 }}
        </span>
      </div>

      <div
        v-if="totaux.recues !== undefined"
        class="totaux__item"
      >
        <span class="totaux__label">Reçues</span>
        <span class="totaux__value totaux__value--success">
          {{ totaux.recues ?? 0 }}
        </span>
      </div>

      <div class="totaux__item">
        <span class="totaux__label">Solde dû</span>
        <span class="totaux__value totaux__value--danger">
          {{ formatPrice(totaux.total_solde_du) }}
        </span>
      </div>

      <div
        v-if="totaux.total_reste_a_recevoir !== undefined"
        class="totaux__item"
      >
        <span class="totaux__label">Unités à recevoir</span>
        <span class="totaux__value totaux__value--warning">
          {{ totaux.total_reste_a_recevoir }}
        </span>
      </div>
    </div>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
    <div
      class="filters"
      :class="{ 'filters--mobile': isMobile }"
    >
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
        :teleported="!isMobile"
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
        :teleported="!isMobile"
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
        :teleported="!isMobile"
        @change="applyFilters"
      />

      <ElDatePicker
        v-model="dateFin"
        type="date"
        placeholder="Au"
        value-format="YYYY-MM-DD"
        class="filter-date"
        :teleported="!isMobile"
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
         TABLEAU DESKTOP / TABLETTE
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
          min-width="140"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>#{{ row.numero_commande }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Fournisseur"
          min-width="160"
        >
          <template #default="{ row }">
            {{ row.fournisseur?.nom || '-' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="date_commande"
          label="Date Cde"
          width="120"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatDate(row.date_commande) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Livr. prévue"
          width="130"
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
          width="80"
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
          label="Réceptions"
          width="100"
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
          prop="reste_a_recevoir"
          label="Reste"
          width="90"
          align="center"
          sortable="custom"
        >
          <template #default="{ row }">
            <ElTag
              v-if="row.reste_a_recevoir > 0"
              type="warning"
              effect="light"
              round
            >
              {{ row.reste_a_recevoir }}
            </ElTag>
            <span
              v-else
              class="text-muted"
              >—</span
            >
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Progression"
          width="130"
        >
          <template #default="{ row }">
            <div
              v-if="row.progression !== null && row.progression !== undefined"
              class="progress-cell"
            >
              <ElProgress
                :percentage="row.progression"
                :stroke-width="6"
                :show-text="false"
                :color="row.progression === 100 ? '#67c23a' : '#e6a23c'"
              />
              <small>{{ row.progression }}%</small>
            </div>
            <span
              v-else
              class="text-muted"
              >—</span
            >
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="total"
          label="Total"
          width="130"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            {{ formatPrice(row.total) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Créée par"
          width="130"
        >
          <template #default="{ row }">
            {{ row.user?.name || '-' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Actions"
          width="110"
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
                    v-if="peutReceptionner(row)"
                    command="receptionner"
                    divided
                  >
                    <AppIcon
                      icon="ri:inbox-archive-line"
                      style="margin-right: 8px"
                    />
                    Réceptionner
                  </ElDropdownItem>
                  <ElDropdownItem
                    v-if="peutCloturer(row)"
                    command="cloturer"
                    divided
                  >
                    <AppIcon
                      icon="ri:lock-line"
                      style="margin-right: 8px"
                    />
                    Clôturer
                  </ElDropdownItem>
                  <ElDropdownItem
                    v-if="peutSupprimer(row)"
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
         MOBILE : cartes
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
            <strong class="mobile-item__num">#{{ commande.numero_commande }}</strong>
            <ElTag
              :type="statutTagType(commande.statut)"
              effect="light"
              round
              size="small"
            >
              {{ statutLabel(commande) }}
            </ElTag>
          </div>

          <span class="mobile-item__fournisseur">
            <AppIcon icon="ri:store-2-line" />
            {{ commande.fournisseur?.nom || '-' }}
          </span>

          <span class="mobile-item__date">
            <AppIcon icon="ri:calendar-line" />
            {{ formatDate(commande.date_commande) }}
            <template v-if="commande.date_livraison_prevue">
              · <AppIcon icon="ri:truck-line" />
              {{ formatDate(commande.date_livraison_prevue) }}
            </template>
          </span>

          <!-- Progression -->
          <div
            v-if="commande.progression !== null && commande.progression !== undefined"
            class="mobile-progress"
          >
            <ElProgress
              :percentage="commande.progression"
              :stroke-width="6"
              :show-text="false"
              :color="commande.progression === 100 ? '#67c23a' : '#e6a23c'"
            />
            <small>{{ commande.progression }}%</small>
          </div>

          <!-- Badges -->
          <div class="mobile-badges">
            <span
              v-if="commande.reste_a_recevoir > 0"
              class="mobile-badge mobile-badge--warning"
            >
              <AppIcon icon="ri:inbox-unarchive-line" />
              Reste : <strong>{{ commande.reste_a_recevoir }}</strong>
            </span>
            <span
              v-if="commande.receptions_count > 0"
              class="mobile-badge mobile-badge--info"
            >
              <AppIcon icon="ri:file-list-3-line" />
              {{ commande.receptions_count }} réception(s)
            </span>
          </div>

          <span class="mobile-item__total">{{ formatPrice(commande.total) }}</span>
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, commande)"
        >
          <ElButton
            circle
            size="small"
            class="mobile-item__menu"
          >
            <AppIcon icon="ri:more-2-fill" />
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
                v-if="peutReceptionner(commande)"
                command="receptionner"
                divided
              >
                <AppIcon
                  icon="ri:inbox-archive-line"
                  style="margin-right: 8px"
                />
                Réceptionner
              </ElDropdownItem>
              <ElDropdownItem
                v-if="peutCloturer(commande)"
                command="cloturer"
                divided
              >
                <AppIcon
                  icon="ri:lock-line"
                  style="margin-right: 8px"
                />
                Clôturer
              </ElDropdownItem>
              <ElDropdownItem
                v-if="peutSupprimer(commande)"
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
  min-width: 150px;
  flex: 1 1 150px;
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
  font-variant-numeric: tabular-nums;
}
.totaux__value--warning {
  color: var(--el-color-warning);
}
.totaux__value--success {
  color: var(--el-color-success);
}
.totaux__value--danger {
  color: var(--el-color-danger);
}

/* Mobile : grille 2 colonnes compacte */
.totaux--mobile {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
}
.totaux--mobile .totaux__item {
  min-width: 0;
  padding: 8px 10px;
}
.totaux--mobile .totaux__value {
  font-size: 15px;
}
.totaux--mobile .totaux__label {
  font-size: 10px;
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

.filters--mobile {
  flex-direction: column;
  align-items: stretch;
  gap: 8px;
}
.filters--mobile .filter-search,
.filters--mobile .filter-select,
.filters--mobile .filter-date,
.filters--mobile .filter-reset {
  width: 100%;
}

/* ==============================================================
   TABLEAU (desktop + tablette)
   ============================================================== */
.table-wrapper {
  width: 100%;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
}
.table-wrapper :deep(.el-table) {
  --el-table-header-bg-color: var(--el-fill-color-light);
}
.table-wrapper :deep(.table-header) {
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.progress-cell {
  display: flex;
  align-items: center;
  gap: 8px;
}
.progress-cell .el-progress {
  flex: 1;
  min-width: 60px;
}
.progress-cell small {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  font-variant-numeric: tabular-nums;
}

.text-muted {
  color: var(--el-text-color-placeholder);
}

/* ==============================================================
   MOBILE : cartes
   ============================================================== */
.mobile-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.mobile-item {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 14px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 10px;
  background: var(--el-bg-color);
}
.mobile-item__main {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
  flex: 1;
}
.mobile-item__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}
.mobile-item__num {
  font-size: 15px;
  color: var(--el-text-color-primary);
}
.mobile-item__fournisseur,
.mobile-item__date {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.mobile-progress {
  display: flex;
  align-items: center;
  gap: 8px;
}
.mobile-progress .el-progress {
  flex: 1;
  min-width: 60px;
}
.mobile-progress small {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  font-variant-numeric: tabular-nums;
}
.mobile-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 2px;
}
.mobile-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 8px;
  font-size: 11px;
  border-radius: 999px;
  font-weight: 500;
}
.mobile-badge--warning {
  background: var(--el-color-warning-light-9);
  color: var(--el-color-warning);
}
.mobile-badge--info {
  background: var(--el-color-info-light-9);
  color: var(--el-color-info);
}
.mobile-item__total {
  font-size: 15px;
  font-weight: 700;
  color: var(--el-color-primary);
  font-variant-numeric: tabular-nums;
  margin-top: 2px;
}
.mobile-item__menu {
  flex-shrink: 0;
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
  .pagination-container {
    justify-content: center;
  }
}
</style>
