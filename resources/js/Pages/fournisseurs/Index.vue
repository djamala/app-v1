<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import FournisseurFormDialog from './FournisseurFormDialog.vue'

const props = defineProps({
  fournisseurs: { type: Object, required: true },
  totaux: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const parseActif = (value) => {
  if (value === true || value === 1 || value === '1') return true
  if (value === false || value === 0 || value === '0') return false
  return null
}

const search = ref(props.filters?.search || '')
const actif = ref(parseActif(props.filters?.actif))
const perPage = ref(Number(props.filters?.per_page) || 25)

const sortField = ref(props.filters?.sort || 'nom')
const sortDirection = ref(props.filters?.direction || 'asc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedFournisseurs = ref(props.fournisseurs)

watch(
  () => props.fournisseurs,
  (newVal) => {
    if (newVal?.data) displayedFournisseurs.value = newVal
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
  actif: actif.value === null ? undefined : actif.value ? 1 : 0,
  sort: sortField.value || 'nom',
  direction: sortDirection.value || 'asc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('fournisseurs.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    // ⚠️ Inclure 'totaux' sinon le total ne se met pas à jour après filtrage
    only: ['fournisseurs', 'totaux'],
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
  actif.value = null
  // ⚠️ Réinitialiser aussi le tri
  sortField.value = 'nom'
  sortDirection.value = 'asc'
  visit({ page: 1 })
}

const handleCurrentChange = (page) => visit({ page })

const handleSizeChange = (size) => {
  perPage.value = size
  visit({ page: 1 })
}

const handleSortChange = ({ prop, order }) => {
  if (!order || !prop) {
    sortField.value = 'nom'
    sortDirection.value = 'asc'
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
   STATUT / SOLDE
   ============================================================== */
const aSoldeDu = (fournisseur) => Number(fournisseur.solde_du) > 0

const soldeTagType = (fournisseur) => (aSoldeDu(fournisseur) ? 'danger' : 'success')

const soldeLabel = (fournisseur) => (aSoldeDu(fournisseur) ? `Dû : ${formatPrice(fournisseur.solde_du)}` : 'À jour')

/* ==============================================================
   ACTIONS
   ============================================================== */
const voirFournisseur = (fournisseur) => {
  if (!route().has('fournisseurs.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('fournisseurs.show', fournisseur.id))
}

const dialogOpen = ref(false)
const fournisseurEnEdition = ref(null)

const ouvrirCreation = () => {
  fournisseurEnEdition.value = null
  dialogOpen.value = true
}

const ouvrirEdition = (fournisseur) => {
  fournisseurEnEdition.value = fournisseur
  dialogOpen.value = true
}

const supprimerFournisseur = async (fournisseur) => {
  try {
    await ElMessageBox.confirm(
      `Supprimer le fournisseur « ${fournisseur.nom} » ?\n\nCette action est réversible (soft delete) mais le fournisseur n'apparaîtra plus dans les listes.`,
      'Supprimer le fournisseur',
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

  router.delete(route('fournisseurs.destroy', fournisseur.id), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success(`Fournisseur « ${fournisseur.nom} » supprimé.`),
    onError: (errors) => {
      ElMessage.error(Object.values(errors)[0] || 'Erreur lors de la suppression.')
    }
  })
}

/* ==============================================================
   HANDLER UNIQUE DU DROPDOWN
   ============================================================== */
const handleAction = (command, fournisseur) => {
  switch (command) {
    case 'show':
      return voirFournisseur(fournisseur)
    case 'edit':
      return ouvrirEdition(fournisseur)
    case 'delete':
      return supprimerFournisseur(fournisseur)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Fournisseurs" />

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
          <h2>Liste des fournisseurs</h2>
          <span class="card-header__count"> {{ displayedFournisseurs.total }} fournisseur(s) </span>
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
          Nouveau fournisseur
        </ElButton>
      </div>
    </template>

    <!-- ==========================================================
         TOTAUX
         ========================================================== -->
    <div class="totaux">
      <div class="totaux__item">
        <span class="totaux__label">Fournisseurs actifs</span>
        <span class="totaux__value">{{ totaux.total_fournisseurs ?? 0 }}</span>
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
        v-model="actif"
        placeholder="Statut"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          label="Tous les statuts"
          :value="null"
        />
        <ElOption
          label="Actifs"
          :value="true"
        />
        <ElOption
          label="Inactifs"
          :value="false"
        />
      </ElSelect>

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
        :data="displayedFournisseurs.data"
        :default-sort="defaultSort"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucun fournisseur trouvé"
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
            <span class="fournisseur-id">#{{ row.id }}</span>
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
          label="Contact"
          min-width="150"
        >
          <template #default="{ row }">
            {{ row.contact || '-' }}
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
          label="Email"
          min-width="180"
        >
          <template #default="{ row }">
            {{ row.email || '-' }}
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
          prop="actif"
          label="Statut"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="row.actif ? 'success' : 'info'"
              effect="light"
              round
            >
              {{ row.actif ? 'Actif' : 'Inactif' }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Commandes"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              type="primary"
              effect="plain"
              round
            >
              {{ row.commandes_count }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Paiements"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              type="success"
              effect="plain"
              round
            >
              {{ row.paiements_count }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="solde_du"
          label="Solde dû"
          min-width="150"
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
        v-if="!displayedFournisseurs.data.length"
        description="Aucun fournisseur trouvé"
        :image-size="80"
      />

      <div
        v-for="fournisseur in displayedFournisseurs.data"
        :key="fournisseur.id"
        class="mobile-item"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong>{{ fournisseur.nom }}</strong>
            <ElTag
              :type="fournisseur.actif ? 'success' : 'info'"
              round
            >
              {{ fournisseur.actif ? 'Actif' : 'Inactif' }}
            </ElTag>
          </div>

          <span class="mobile-date">
            {{ fournisseur.telephone || 'Téléphone non renseigné' }}
          </span>
          <span
            v-if="fournisseur.email"
            class="mobile-date"
          >
            {{ fournisseur.email }}
          </span>
          <span
            v-if="fournisseur.adresse"
            class="mobile-date"
          >
            {{ fournisseur.adresse }}
          </span>

          <div class="mobile-item__meta">
            <ElTag
              :type="soldeTagType(fournisseur)"
              effect="light"
              round
            >
              {{ soldeLabel(fournisseur) }}
            </ElTag>
            <span class="mobile-date"> {{ fournisseur.commandes_count }} cmd · {{ fournisseur.paiements_count }} paie. </span>
          </div>
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, fournisseur)"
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
        :total="displayedFournisseurs.total"
        :page-size="perPage"
        :current-page="displayedFournisseurs.current_page"
        :page-sizes="[10, 25, 50, 100]"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </ElCard>

  <FournisseurFormDialog
    v-model="dialogOpen"
    :fournisseur="fournisseurEnEdition"
    @saved="() => visit({ page: displayedFournisseurs.current_page })"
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
  min-width: 160px;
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
  min-width: 1200px;
  --el-table-header-bg-color: var(--el-fill-color-light);
}
.table-wrapper :deep(.table-header) {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.fournisseur-id {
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
