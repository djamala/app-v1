<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref } from 'vue'
import PaiementForm from './PaiementForm.vue'

const props = defineProps({
  facture: { type: Object, required: true },
  moyensPaiement: { type: Array, required: true }
})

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

const formatDateTime = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'medium',
    timeStyle: 'short'
  }).format(new Date(date))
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

const statutMeta = computed(() => statutOptions.find((s) => s.value === props.facture.statut) || statutOptions[0])

/* ==============================================================
   CALCULS
   ============================================================== */
const estPayee = computed(() => Number(props.facture.reste_a_payer) <= 0.01)
const estAnnulee = computed(() => props.facture.statut === 'annulee')
const peutPayer = computed(() => !estPayee.value && !estAnnulee.value)

const paiements = computed(() => props.facture.paiements || [])
const receptions = computed(() => props.facture.receptions || [])

/* ==============================================================
   DIALOGUE DE PAIEMENT
   ============================================================== */
const dialogPaiementVisible = ref(false)

// const formPaiement = useForm({
//   date_paiement: new Date().toISOString().slice(0, 10),
//   montant: 0,
//   moyen_paiement_id: null,
//   reference: '',
//   note: ''
// })

const ouvrirDialogPaiement = () => {
  // Pré-remplir avec le reste à payer
  // formPaiement.date_paiement = new Date().toISOString().slice(0, 10)
  // formPaiement.montant = Number(props.facture.reste_a_payer)
  // formPaiement.moyen_paiement_id = null
  // formPaiement.reference = ''
  // formPaiement.note = ''
  // formPaiement.clearErrors()
  dialogPaiementVisible.value = true
}

// const fermerDialogPaiement = () => {
//   if (formPaiement.processing) return
//   dialogPaiementVisible.value = false
// }

// const soumettrePaiement = () => {
//   formPaiement.post(route('factures-fournisseurs.paiements.store', props.facture.id), {
//     preserveScroll: true,
//     onSuccess: () => {
//       ElMessage.success('Paiement enregistré.')
//       dialogPaiementVisible.value = false
//       formPaiement.reset()
//     },
//     onError: (errors) => {
//       const first = Object.values(errors || {}).flat()[0]
//       if (first) ElMessage.error(first)
//     }
//   })
// }

/* ==============================================================
   ACTIONS
   ============================================================== */
const retour = () => {
  if (route().has('factures-fournisseurs.index')) {
    router.visit(route('factures-fournisseurs.index'))
  } else {
    router.back()
  }
}

const voirReception = (reception) => {
  if (!route().has('receptions.show')) {
    return ElMessage.warning('Page de réception non disponible.')
  }
  router.visit(route('receptions.show', reception.id))
}

const annulerFacture = async () => {
  if (Number(props.facture.montant_paye) > 0) {
    return ElMessage.warning("Impossible d'annuler une facture ayant déjà reçu des paiements.")
  }

  let motif
  try {
    const result = await ElMessageBox.prompt("Indiquez le motif d'annulation de la facture.", `Annuler la facture ${props.facture.numero_facture} ?`, {
      confirmButtonText: 'Annuler la facture',
      cancelButtonText: 'Retour',
      inputPlaceholder: 'Motif...',
      inputValidator: (value) => {
        if (!value || !value.trim()) return 'Le motif est obligatoire.'
        return true
      },
      confirmButtonClass: 'el-button--danger',
      type: 'warning'
    })
    motif = result.value
  } catch {
    return
  }

  if (!route().has('factures-fournisseurs.annuler')) {
    return ElMessage.warning("Action d'annulation non disponible.")
  }

  router.post(
    route('factures-fournisseurs.annuler', props.facture.id),
    { motif },
    {
      preserveScroll: true,
      onSuccess: () => ElMessage.success('Facture annulée.'),
      onError: (errors) => {
        ElMessage.error(Object.values(errors || {}).flat()[0] || "Erreur lors de l'annulation.")
      }
    }
  )
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Facture ${facture.numero_facture}`" />

  <!-- ==========================================================
       EN-TÊTE
       ========================================================== -->
  <div class="page-header">
    <div class="page-header__left">
      <ElButton
        text
        @click="retour"
      >
        <AppIcon
          icon="ri:arrow-left-line"
          style="margin-right: 4px"
        />
        Retour
      </ElButton>

      <div class="page-header__title">
        <h1 class="page-title">
          Facture
          <span class="page-title__sep">·</span>
          <span class="page-title__num">#{{ facture.numero_facture }}</span>
        </h1>

        <div class="page-header__meta">
          <ElTag
            :type="statutMeta.type"
            effect="light"
            round
            size="small"
          >
            <AppIcon
              :icon="statutMeta.icon"
              style="margin-right: 4px"
            />
            {{ statutMeta.label }}
          </ElTag>

          <span class="meta-item">
            <AppIcon icon="ri:calendar-line" />
            {{ formatDate(facture.date_facture) }}
          </span>

          <span
            v-if="facture.date_echeance"
            class="meta-item"
          >
            <AppIcon icon="ri:alarm-line" />
            Échéance : {{ formatDate(facture.date_echeance) }}
          </span>

          <span
            v-if="facture.en_retard"
            class="meta-item meta-item--danger"
          >
            <AppIcon icon="ri:error-warning-line" />
            En retard
          </span>
        </div>
      </div>
    </div>

    <div class="page-header__actions">
      <ElButton
        v-if="peutPayer"
        type="success"
        @click="ouvrirDialogPaiement"
      >
        <AppIcon
          icon="ri:money-euro-circle-line"
          style="margin-right: 4px"
        />
        Enregistrer un paiement
      </ElButton>

      <ElButton
        v-if="facture.statut !== 'annulee' && Number(facture.montant_paye) === 0"
        type="danger"
        plain
        @click="annulerFacture"
      >
        <AppIcon
          icon="ri:close-circle-line"
          style="margin-right: 4px"
        />
        Annuler
      </ElButton>
    </div>
  </div>

  <!-- ==========================================================
       KPI
       ========================================================== -->
  <section
    class="kpi-grid"
    aria-label="Synthèse de la facture"
  >
    <div class="kpi-card">
      <div class="kpi-card__icon kpi-card__icon--primary">
        <AppIcon icon="ri:file-text-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Montant TTC</span>
        <strong class="kpi-card__value">{{ formatPrice(facture.montant_ttc) }}</strong>
      </div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card__icon kpi-card__icon--success">
        <AppIcon icon="ri:check-double-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Montant payé</span>
        <strong class="kpi-card__value">{{ formatPrice(facture.montant_paye) }}</strong>
      </div>
    </div>

    <div
      class="kpi-card"
      :class="{ 'kpi-card--warning': Number(facture.reste_a_payer) > 0 }"
    >
      <div class="kpi-card__icon kpi-card__icon--warning">
        <AppIcon icon="ri:money-euro-circle-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Reste à payer</span>
        <strong class="kpi-card__value">{{ formatPrice(facture.reste_a_payer) }}</strong>
      </div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card__icon kpi-card__icon--info">
        <AppIcon icon="ri:file-list-3-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Réceptions liées</span>
        <strong class="kpi-card__value">{{ receptions.length }}</strong>
      </div>
    </div>
  </section>

  <!-- ==========================================================
       INFORMATIONS
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title">
        <AppIcon icon="ri:information-line" />
        <span>Informations</span>
      </div>
    </template>

    <div class="info-grid">
      <div class="info-item">
        <span class="info-item__label">Fournisseur</span>
        <span class="info-item__value">{{ facture.fournisseur?.nom || '-' }}</span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Date de facture</span>
        <span class="info-item__value">{{ formatDate(facture.date_facture) }}</span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Date d'échéance</span>
        <span
          class="info-item__value"
          :class="{ 'text-danger': facture.en_retard }"
        >
          {{ formatDate(facture.date_echeance) }}
        </span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Montant HT</span>
        <span class="info-item__value">{{ formatPrice(facture.montant_ht) }}</span>
      </div>

      <div class="info-item">
        <span class="info-item__label">TVA</span>
        <span class="info-item__value">{{ formatPrice(facture.montant_tva) }}</span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Montant TTC</span>
        <span class="info-item__value info-item__value--strong">
          {{ formatPrice(facture.montant_ttc) }}
        </span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Saisie par</span>
        <span class="info-item__value">{{ facture.user?.name || '-' }}</span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Créée le</span>
        <span class="info-item__value">{{ formatDateTime(facture.created_at) }}</span>
      </div>

      <div
        v-if="facture.note"
        class="info-item info-item--full"
      >
        <span class="info-item__label">Note</span>
        <span class="info-item__value">{{ facture.note }}</span>
      </div>
    </div>
  </ElCard>

  <!-- ==========================================================
       RÉCEPTIONS LIÉES
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title card-title--between">
        <div class="card-title__left">
          <AppIcon icon="ri:inbox-archive-line" />
          <span>Réceptions liées</span>
          <ElTag
            type="info"
            effect="plain"
            round
            size="small"
          >
            {{ receptions.length }}
          </ElTag>
        </div>
      </div>
    </template>

    <ElTable
      v-if="receptions.length"
      :data="receptions"
      stripe
      border
      header-cell-class-name="table-header"
    >
      <ElTableColumn
        label="N° réception"
        min-width="160"
      >
        <template #default="{ row }">
          <strong>#{{ row.numero_reception }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Date"
        width="140"
      >
        <template #default="{ row }">
          {{ formatDate(row.date_reception) }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Commande"
        width="150"
      >
        <template #default="{ row }">
          {{ row.commande ? `#${row.commande.numero_commande}` : '—' }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Montant"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <strong>{{ formatPrice(row.montant) }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Actions"
        width="100"
        align="center"
        fixed="right"
      >
        <template #default="{ row }">
          <ElButton
            size="small"
            text
            @click="voirReception(row)"
          >
            <AppIcon icon="ri:eye-line" />
          </ElButton>
        </template>
      </ElTableColumn>
    </ElTable>

    <ElEmpty
      v-else
      description="Aucune réception rattachée"
      :image-size="60"
    />
  </ElCard>

  <!-- ==========================================================
       PAIEMENTS
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title card-title--between">
        <div class="card-title__left">
          <AppIcon icon="ri:money-euro-circle-line" />
          <span>Paiements</span>
          <ElTag
            type="info"
            effect="plain"
            round
            size="small"
          >
            {{ paiements.length }}
          </ElTag>
        </div>

        <ElButton
          v-if="peutPayer"
          size="small"
          type="success"
          @click="ouvrirDialogPaiement"
        >
          <AppIcon
            icon="ri:add-line"
            style="margin-right: 4px"
          />
          Ajouter un paiement
        </ElButton>
      </div>
    </template>

    <ElTable
      v-if="paiements.length"
      :data="paiements"
      stripe
      border
      header-cell-class-name="table-header"
    >
      <ElTableColumn
        label="N° paiement"
        min-width="150"
      >
        <template #default="{ row }">
          <strong>#{{ row.numero_paiement }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Date"
        width="140"
      >
        <template #default="{ row }">
          {{ formatDate(row.date_paiement) }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Montant"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <strong>{{ formatPrice(row.montant) }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Moyen"
        width="150"
      >
        <template #default="{ row }">
          {{ row.moyen_paiement?.nom || '—' }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Référence"
        min-width="150"
      >
        <template #default="{ row }">
          <span v-if="row.reference">{{ row.reference }}</span>
          <span
            v-else
            class="text-muted"
            >—</span
          >
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Enregistré par"
        width="150"
      >
        <template #default="{ row }">
          {{ row.user?.name || '-' }}
        </template>
      </ElTableColumn>
    </ElTable>

    <ElEmpty
      v-else
      description="Aucun paiement enregistré"
      :image-size="60"
    />
  </ElCard>

  <!-- ==========================================================
       DIALOGUE DE PAIEMENT
       ========================================================== -->
  <PaiementForm
    v-model:visible="dialogPaiementVisible"
    :facture="props.facture"
    :moyens-paiement="props.moyensPaiement"
    @success="dialogPaiementVisible = false"
  />
</template>

<style scoped>
/* ============================================================
   HEADER
   ============================================================ */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 20px;
}

.page-header__left {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.page-header__actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.page-header__title {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.page-title {
  display: flex;
  align-items: baseline;
  gap: 6px;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.2;
  margin: 0;
}

.page-title__sep {
  color: var(--el-text-color-placeholder);
  font-weight: 400;
}

.page-title__num {
  color: var(--el-color-primary);
  font-variant-numeric: tabular-nums;
}

.page-header__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.meta-item--danger {
  color: var(--el-color-danger);
  font-weight: 600;
}

/* ============================================================
   KPI GRID
   ============================================================ */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 12px;
  margin-bottom: 20px;
}

.kpi-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px;
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 10px;
  transition:
    border-color 0.2s,
    box-shadow 0.2s;
}

.kpi-card:hover {
  border-color: var(--el-border-color);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.kpi-card--warning {
  border-color: var(--el-color-warning-light-5);
  background: var(--el-color-warning-light-9);
}

.kpi-card__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  border-radius: 10px;
  font-size: 20px;
  flex-shrink: 0;
}

.kpi-card__icon--primary {
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
}
.kpi-card__icon--info {
  background: var(--el-color-info-light-9);
  color: var(--el-color-info);
}
.kpi-card__icon--success {
  background: var(--el-color-success-light-9);
  color: var(--el-color-success);
}
.kpi-card__icon--warning {
  background: var(--el-color-warning-light-8);
  color: var(--el-color-warning);
}

.kpi-card__body {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.kpi-card__label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.4px;
}

.kpi-card__value {
  font-size: 20px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  color: var(--el-text-color-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* ============================================================
   CARDS
   ============================================================ */
.section-card {
  margin-bottom: 16px;
}

.card-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
}

.card-title--between {
  justify-content: space-between;
  width: 100%;
}

.card-title__left {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* ============================================================
   INFO GRID
   ============================================================ */
.info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.info-item--full {
  grid-column: 1 / -1;
}

.info-item__label {
  font-size: 12px;
  font-weight: 500;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.4px;
}

.info-item__value {
  font-size: 14px;
  font-weight: 500;
  color: var(--el-text-color-primary);
}

.info-item__value--strong {
  font-size: 16px;
  font-weight: 700;
  color: var(--el-color-primary);
  font-variant-numeric: tabular-nums;
}

/* ============================================================
   TABLEAU
   ============================================================ */
:deep(.table-header) {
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
   DIALOGUE
   ============================================================ */
.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.field-error {
  display: block;
  margin-top: 4px;
  font-size: 12px;
  color: var(--el-color-danger);
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 1024px) {
  .kpi-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .page-header {
    flex-direction: column;
    align-items: stretch;
  }
}

@media (max-width: 640px) {
  .kpi-grid {
    grid-template-columns: 1fr;
  }

  .page-title {
    font-size: 18px;
  }
}
</style>
