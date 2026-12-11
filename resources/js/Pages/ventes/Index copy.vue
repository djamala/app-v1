<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import debounce from 'lodash/debounce'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  ventes: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT LOCAL DES FILTRES
   ============================================================== */
const search = ref(props.filters?.search || '')
const typeVente = ref(props.filters?.type_vente || '')
const statut = ref(props.filters?.statut || '')
const dateDebut = ref(props.filters?.date_debut || null)
const dateFin = ref(props.filters?.date_fin || null)
const perPage = ref(Number(props.filters?.per_page) || 10)

const sortField = ref(props.filters?.sort || 'id')
const sortDirection = ref(props.filters?.direction || 'desc')

/* ==============================================================
   CHARGEMENT + COPIE LOCALE
   ============================================================== */
const loading = ref(false)
const displayedVentes = ref(props.ventes)

watch(
  () => props.ventes,
  (newVal) => {
    if (newVal?.data) displayedVentes.value = newVal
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
  type_vente: typeVente.value || undefined,
  statut: statut.value || undefined,
  date_debut: dateDebut.value || undefined,
  date_fin: dateFin.value || undefined,
  sort: sortField.value || 'id',
  direction: sortDirection.value || 'desc',
  per_page: perPage.value,
  ...extra
})

const visit = (extra = {}) => {
  router.get(route('ventes.index'), query(extra), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['ventes'],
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
  typeVente.value = ''
  statut.value = ''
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
    sortField.value = 'id'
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
   STATUT
   ============================================================== */
const estAnnulee = (vente) => !!vente.annulee_at
const estPayee = (vente) => Number(vente.reste_a_payer) <= 0
const estPartielle = (vente) => Number(vente.montant_paye) > 0 && Number(vente.reste_a_payer) > 0
const estImpayee = (vente) => Number(vente.montant_paye) <= 0 && Number(vente.reste_a_payer) > 0

const statutLabel = (vente) => {
  if (estAnnulee(vente)) return 'Annulée'
  if (estPayee(vente)) return 'Soldée'
  if (estPartielle(vente)) return 'Partielle'
  return 'Crédit'
}

const statutType = (vente) => {
  if (estAnnulee(vente)) return 'danger'
  if (estPayee(vente)) return 'success'
  if (estPartielle(vente)) return 'warning'
  return 'danger'
}

const rowClassName = ({ row }) => (estAnnulee(row) ? 'row-annulee' : '')

/* ==============================================================
   ACTIONS DE BASE
   ============================================================== */
const voirVente = (vente) => {
  if (!route().has('ventes.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('ventes.show', vente.id))
}

const imprimerRecu = (vente) => {
  if (!route().has('ventes.recu')) {
    return ElMessage.warning('Impression non configurée.')
  }
  window.open(route('ventes.recu', vente.id), '_blank')
}

/* ==============================================================
   ANNULATION
   ============================================================== */
const annulerVente = async (vente) => {
  if (estAnnulee(vente)) {
    return ElMessage.info('Cette vente est déjà annulée.')
  }

  let motif
  try {
    const { value } = await ElMessageBox.prompt(
      `Vente ${vente.numero_recu} — ${formatPrice(vente.total)}.\n\n` +
        `L'annulation va :\n` +
        `• restituer le stock des articles\n` +
        `• annuler la dette client si crédit\n` +
        `• conserver la trace dans l'historique\n\n` +
        `Indiquez le motif d'annulation :`,
      'Annuler la vente',
      {
        confirmButtonText: "Confirmer l'annulation",
        cancelButtonText: 'Retour',
        confirmButtonClass: 'el-button--danger',
        inputPlaceholder: "Ex: erreur de saisie, client a changé d'avis...",
        inputType: 'textarea',
        inputValidator: (v) => {
          if (!v || v.trim().length < 5) return 'Le motif doit contenir au moins 5 caractères.'
          if (v.length > 500) return 'Le motif ne peut pas dépasser 500 caractères.'
          return true
        },
        type: 'warning'
      }
    )
    motif = value.trim()
  } catch {
    return
  }

  router.post(
    route('caisse.ventes.annuler', vente.id),
    { motif },
    {
      preserveScroll: true,
      onSuccess: () => ElMessage.success(`Vente ${vente.numero_recu} annulée.`),
      onError: (errors) => {
        ElMessage.error(Object.values(errors)[0] || "Erreur lors de l'annulation.")
      }
    }
  )
}

/* ==============================================================
   REMBOURSEMENT (défini AVANT handleAction)
   ============================================================== */
const dialogRemboursement = ref(false)
const venteARembourser = ref(null)
const montantRemboursement = ref(0)
const noteRemboursement = ref('')
const enCoursRemboursement = ref(false)

const ouvrirRemboursement = (vente) => {
  if (estAnnulee(vente)) return ElMessage.info('Vente annulée.')
  if (estPayee(vente)) return ElMessage.info('Cette vente est déjà soldée.')

  venteARembourser.value = vente
  montantRemboursement.value = Number(vente.reste_a_payer)
  noteRemboursement.value = ''
  dialogRemboursement.value = true
}

const validerRemboursement = () => {
  const vente = venteARembourser.value
  if (!vente) return

  const montant = Number(montantRemboursement.value)
  if (montant <= 0) return ElMessage.warning('Montant invalide.')
  if (montant > Number(vente.reste_a_payer)) {
    return ElMessage.warning(`Le montant ne peut pas dépasser ${formatPrice(vente.reste_a_payer)}.`)
  }

  enCoursRemboursement.value = true

  router.post(
    route('caisse.ventes.rembourser', vente.id),
    {
      montant,
      note: noteRemboursement.value || null
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success(`Remboursement de ${formatPrice(montant)} enregistré.`)
        dialogRemboursement.value = false
      },
      onError: (errors) => {
        ElMessage.error(Object.values(errors)[0] || 'Erreur lors du remboursement.')
      },
      onFinish: () => (enCoursRemboursement.value = false)
    }
  )
}

/* ==============================================================
   HANDLER UNIQUE DU DROPDOWN
   ============================================================== */
const handleAction = (command, vente) => {
  switch (command) {
    case 'show':
      return voirVente(vente)
    case 'print':
      return imprimerRecu(vente)
    case 'pay':
      return ouvrirRemboursement(vente)
    case 'cancel':
      return annulerVente(vente)
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Ventes" />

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
          <h2>Historique des ventes</h2>
          <span class="card-header__count"> {{ displayedVentes.total }} vente(s) </span>
        </div>

        <ElButton
          type="primary"
          :class="{ 'is-block': isMobile }"
          @click="router.visit(route('pos'))"
        >
          <AppIcon
            icon="ri:add-line"
            style="margin-right: 4px"
          />
          Nouvelle vente
        </ElButton>
      </div>
    </template>

    <!-- ==========================================================
         FILTRES
         ========================================================== -->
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
        v-model="typeVente"
        placeholder="Type de vente"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          label="Toutes les ventes"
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

      <ElSelect
        v-model="statut"
        placeholder="Statut"
        clearable
        class="filter-select"
        @change="applyFilters"
      >
        <ElOption
          label="Toutes"
          value=""
        />
        <ElOption
          label="Soldées"
          value="payee"
        />
        <ElOption
          label="Partielles"
          value="partielle"
        />
        <ElOption
          label="Crédit total"
          value="credit"
        />
        <ElOption
          label="Non soldées (toutes)"
          value="non_soldees"
        />
        <ElOption
          label="Annulées"
          value="annulee"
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
        :data="displayedVentes.data"
        :default-sort="defaultSort"
        :row-class-name="rowClassName"
        stripe
        header-cell-class-name="table-header"
        @sort-change="handleSortChange"
      >
        <template #empty>
          <ElEmpty
            description="Aucune vente trouvée"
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
          <template #default="{ row }">
            {{ formatDate(row.created_at) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Client"
          min-width="150"
        >
          <template #default="{ row }">
            {{ row.client?.nom || 'Client comptoir' }}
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
          <template #default="{ row }">
            {{ row.nombre_articles ?? 0 }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="total"
          label="Total"
          min-width="130"
          align="right"
          sortable="custom"
        >
          <template #default="{ row }">
            <strong>{{ formatPrice(row.total) }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          prop="montant_paye"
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
          label="Reste"
          min-width="130"
          align="right"
        >
          <template #default="{ row }">
            <span :class="{ 'remaining-amount': !estPayee(row) }">
              {{ formatPrice(row.reste_a_payer) }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Paiement"
          width="115"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="statutType(row)"
              effect="light"
              round
            >
              {{ statutLabel(row) }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Vendeur"
          min-width="140"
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
                    v-if="!estAnnulee(row) && !estPayee(row)"
                    command="pay"
                    style="color: var(--el-color-primary)"
                  >
                    <AppIcon
                      icon="ri:money-dollar-circle-line"
                      style="margin-right: 8px"
                    />
                    Encaisser un remboursement
                  </ElDropdownItem>

                  <ElDropdownItem command="print">
                    <AppIcon
                      icon="ri:printer-line"
                      style="margin-right: 8px"
                    />
                    Imprimer reçu
                  </ElDropdownItem>

                  <ElDropdownItem
                    v-if="!estAnnulee(row)"
                    command="cancel"
                    divided
                    style="color: var(--el-color-danger)"
                  >
                    <AppIcon
                      icon="ri:close-circle-line"
                      style="margin-right: 8px"
                    />
                    Annuler la vente
                  </ElDropdownItem>

                  <ElDropdownItem
                    v-else
                    disabled
                    divided
                  >
                    <AppIcon
                      icon="ri:information-line"
                      style="margin-right: 8px"
                    />
                    Déjà annulée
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
        v-if="!displayedVentes.data.length"
        description="Aucune vente trouvée"
        :image-size="80"
      />

      <div
        v-for="vente in displayedVentes.data"
        :key="vente.id"
        class="mobile-item"
        :class="{ 'is-annulee': estAnnulee(vente) }"
      >
        <div class="mobile-item__main">
          <div class="mobile-item__header">
            <strong class="receipt-number">{{ vente.numero_recu }}</strong>
            <ElTag
              :type="statutType(vente)"
              round
            >
              {{ statutLabel(vente) }}
            </ElTag>
          </div>

          <span class="mobile-date">{{ formatDate(vente.created_at) }}</span>
          <span>{{ vente.client?.nom || 'Client comptoir' }}</span>

          <div class="mobile-item__meta">
            <strong>{{ formatPrice(vente.total) }}</strong>
            <span>{{ vente.nombre_articles ?? 0 }} article(s)</span>
          </div>

          <div class="mobile-item__meta">
            <span>Payé : {{ formatPrice(vente.montant_paye) }}</span>
            <span
              v-if="!estPayee(vente)"
              class="remaining-amount"
            >
              Reste : {{ formatPrice(vente.reste_a_payer) }}
            </span>
          </div>

          <div
            v-if="estAnnulee(vente)"
            class="mobile-item__motif"
          >
            <AppIcon icon="ri:information-line" />
            {{ vente.motif_annulation }}
          </div>
        </div>

        <ElDropdown
          trigger="click"
          @command="(command) => handleAction(command, vente)"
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
                v-if="!estAnnulee(vente) && !estPayee(vente)"
                command="pay"
                style="color: var(--el-color-primary)"
              >
                Encaisser
              </ElDropdownItem>

              <ElDropdownItem command="print">Imprimer reçu</ElDropdownItem>

              <ElDropdownItem
                v-if="!estAnnulee(vente)"
                command="cancel"
                divided
                style="color: var(--el-color-danger)"
              >
                Annuler la vente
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
  <ElDialog
    v-model="dialogRemboursement"
    title="Encaisser un remboursement"
    width="460px"
    :close-on-click-modal="false"
  >
    <div v-if="venteARembourser">
      <!-- Récapitulatif -->
      <div style="background: #f3f4f6; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px">
        <div style="display: flex; justify-content: space-between; margin-bottom: 6px">
          <span>Reçu</span>
          <strong>{{ venteARembourser.numero_recu }}</strong>
        </div>
        <div style="display: flex; justify-content: space-between; margin-bottom: 6px">
          <span>Client</span>
          <strong>{{ venteARembourser.client?.nom || 'Client comptoir' }}</strong>
        </div>
        <div style="display: flex; justify-content: space-between; margin-bottom: 6px">
          <span>Total vente</span>
          <strong>{{ formatPrice(venteARembourser.total) }}</strong>
        </div>
        <div style="display: flex; justify-content: space-between; margin-bottom: 6px">
          <span>Déjà payé</span>
          <span>{{ formatPrice(venteARembourser.montant_paye) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; border-top: 1px solid #d1d5db; padding-top: 8px; margin-top: 8px; color: #dc2626; font-size: 18px">
          <span>Reste à payer</span>
          <strong>{{ formatPrice(venteARembourser.reste_a_payer) }}</strong>
        </div>
      </div>

      <ElForm label-width="140px">
        <ElFormItem label="Montant reçu">
          <ElInputNumber
            v-model="montantRemboursement"
            :min="1"
            :max="Number(venteARembourser.reste_a_payer)"
            :step="500"
            style="width: 100%"
          />
        </ElFormItem>

        <ElFormItem label="Note">
          <ElInput
            v-model="noteRemboursement"
            type="textarea"
            :rows="2"
            placeholder="Ex: paiement partiel, acompte..."
          />
        </ElFormItem>

        <ElFormItem label="Nouveau reste">
          <ElText
            :type="montantRemboursement >= Number(venteARembourser.reste_a_payer) ? 'success' : 'warning'"
            size="large"
          >
            {{ formatPrice(Math.max(0, Number(venteARembourser.reste_a_payer) - Number(montantRemboursement || 0))) }}
            <span v-if="montantRemboursement >= Number(venteARembourser.reste_a_payer)"> — Vente soldée ✅ </span>
          </ElText>
        </ElFormItem>
      </ElForm>
    </div>

    <template #footer>
      <ElButton @click="dialogRemboursement = false">Annuler</ElButton>
      <ElButton
        type="primary"
        :loading="enCoursRemboursement"
        :disabled="!montantRemboursement || montantRemboursement <= 0"
        @click="validerRemboursement"
      >
        Enregistrer le remboursement
      </ElButton>
    </template>
  </ElDialog>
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
  width: 240px;
}
.filters .filter-select {
  width: 180px;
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
  line-height: 1;
  user-select: none;
}
.filters .filter-reset {
  flex: 0 0 auto;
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
  min-width: 1350px;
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
.paid-amount {
  color: var(--el-color-success);
  font-weight: 500;
}
.remaining-amount {
  color: var(--el-color-danger);
  font-weight: 600;
}

/* Ligne annulée */
:deep(.row-annulee) {
  opacity: 0.55;
}
:deep(.row-annulee td) {
  text-decoration: line-through;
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
.mobile-item.is-annulee {
  opacity: 0.7;
}
.mobile-item__motif {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: var(--el-color-danger);
  background: var(--el-color-danger-light-9);
  padding: 4px 8px;
  border-radius: 4px;
  margin-top: 6px;
  word-break: break-word;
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
