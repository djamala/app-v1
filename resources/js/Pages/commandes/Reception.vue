<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, reactive, ref } from 'vue'

const props = defineProps({
  // commande avec uniquement les lignes restant à réceptionner
  commande: { type: Object, required: true }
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

const today = () => new Date().toISOString().slice(0, 10)

/* ==============================================================
   FORMULAIRE
   ============================================================== */
const form = reactive({
  date_reception: today(),
  mettre_a_jour_prix: false,
  receptions: props.commande.lignes.map((l) => ({
    ligne_id: l.id,
    produit_nom: l.produit?.nom ?? '—',
    categorie: l.produit?.categorie ?? '',
    unite: l.produit?.unite ?? '',
    quantite_commandee: Number(l.quantite_commandee),
    quantite_recue: Number(l.quantite_recue),
    quantite_restante: Number(l.quantite_restante),
    quantite: Number(l.quantite_restante), // pré-remplissage
    prix_unitaire: Number(l.prix_unitaire), // prix commandé (référence)
    prix_unitaire_reel: Number(l.prix_unitaire_reel ?? l.prix_unitaire),
    note_ecart: l.note_ecart ?? ''
  }))
})

const saving = ref(false)
const serverErrors = ref([])

/* ==============================================================
   CALCULS
   ============================================================== */
const ecartPrix = (r) => (Number(r.prix_unitaire_reel) || 0) - (Number(r.prix_unitaire) || 0)

const sousTotal = (r) => (Number(r.quantite) || 0) * (Number(r.prix_unitaire_reel) || 0)

const totalQuantite = computed(() => form.receptions.reduce((s, r) => s + Number(r.quantite || 0), 0))

const totalARecevoir = computed(() => form.receptions.reduce((s, r) => s + sousTotal(r), 0))

const nbEcarts = computed(() => form.receptions.filter((r) => Number(r.quantite) > 0 && ecartPrix(r) !== 0).length)

/* ==============================================================
   ACTIONS
   ============================================================== */
const toutRemplir = () => {
  form.receptions.forEach((r) => (r.quantite = r.quantite_restante))
}

const toutVider = () => {
  form.receptions.forEach((r) => (r.quantite = 0))
}

const retour = () => router.visit(route('commandes.show', props.commande.id))

const annuler = async () => {
  try {
    await ElMessageBox.confirm('Quitter sans enregistrer la réception ?', 'Annuler', {
      confirmButtonText: 'Quitter',
      cancelButtonText: 'Rester',
      type: 'warning'
    })
  } catch {
    return
  }
  retour()
}

const enregistrer = () => {
  serverErrors.value = []

  const lignes = form.receptions.filter((r) => Number(r.quantite) > 0)

  if (!lignes.length) {
    return ElMessage.warning('Saisissez au moins une quantité à réceptionner.')
  }

  // Motif obligatoire si le prix diffère du prix commandé
  const sansMotif = lignes.some((r) => ecartPrix(r) !== 0 && !r.note_ecart?.trim())
  if (sansMotif) {
    return ElMessage.warning("Renseignez le motif de l'écart pour les prix modifiés.")
  }

  const receptions = lignes.map((r) => ({
    ligne_id: r.ligne_id,
    quantite: Number(r.quantite),
    prix_unitaire_reel: Number(r.prix_unitaire_reel),
    note_ecart: r.note_ecart?.trim() || null
  }))

  router.post(
    route('commandes.receptionner', props.commande.id),
    {
      date_reception: form.date_reception || null,
      mettre_a_jour_prix: form.mettre_a_jour_prix,
      receptions
    },
    {
      onStart: () => (saving.value = true),
      onSuccess: () => ElMessage.success('Réception enregistrée.'),
      onError: (errors) => {
        serverErrors.value = Object.values(errors || {})
        ElMessage.error(serverErrors.value[0] || 'Erreur lors de la réception.')
      },
      onFinish: () => (saving.value = false)
    }
  )
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Réception ${commande.numero_commande}`" />

  <!-- ==========================================================
       EN-TÊTE
       ========================================================== -->
  <header class="page-header">
    <div class="page-header__left">
      <ElButton
        text
        :disabled="saving"
        aria-label="Retour"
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
          Réception
          <span class="page-title__sep">·</span>
          <span class="page-title__num">#{{ commande.numero_commande }}</span>
        </h1>
        <div class="page-header__meta">
          <ElTag
            type="warning"
            effect="light"
            round
            size="small"
          >
            {{ commande.libelle_statut }}
          </ElTag>
          <span class="meta-item">
            <AppIcon icon="ri:truck-line" />
            {{ commande.fournisseur?.nom || '—' }}
          </span>
          <span class="meta-item">
            <AppIcon icon="ri:calendar-line" />
            Prévue le {{ formatDate(commande.date_livraison_prevue) }}
          </span>
        </div>
      </div>
    </div>
  </header>

  <!-- ==========================================================
       KPI DE SYNTHÈSE
       ========================================================== -->
  <section
    class="kpi-grid"
    aria-label="Synthèse de la réception"
  >
    <div class="kpi-card">
      <div class="kpi-card__icon kpi-card__icon--primary">
        <AppIcon icon="ri:file-list-3-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Lignes à traiter</span>
        <strong class="kpi-card__value">{{ form.receptions.length }}</strong>
      </div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card__icon kpi-card__icon--info">
        <AppIcon icon="ri:archive-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Unités à réceptionner</span>
        <strong class="kpi-card__value">{{ totalQuantite }}</strong>
      </div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card__icon kpi-card__icon--success">
        <AppIcon icon="ri:money-euro-circle-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Montant total</span>
        <strong class="kpi-card__value">{{ formatPrice(totalARecevoir) }}</strong>
      </div>
    </div>

    <div
      v-if="nbEcarts > 0"
      class="kpi-card kpi-card--warning"
    >
      <div class="kpi-card__icon kpi-card__icon--warning">
        <AppIcon icon="ri:error-warning-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Écarts de prix</span>
        <strong class="kpi-card__value">{{ nbEcarts }}</strong>
      </div>
    </div>
  </section>

  <!-- ==========================================================
       INFORMATIONS + DATE
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title">
        <AppIcon icon="ri:information-line" />
        <span>Informations de la commande</span>
      </div>
    </template>

    <div class="info-grid">
      <div class="info-item">
        <span class="info-item__label">Fournisseur</span>
        <span class="info-item__value">{{ commande.fournisseur?.nom || '-' }}</span>
      </div>
      <div class="info-item">
        <span class="info-item__label">Date de commande</span>
        <span class="info-item__value">{{ formatDate(commande.date_commande) }}</span>
      </div>
      <div class="info-item">
        <span class="info-item__label">Livraison prévue</span>
        <span class="info-item__value">{{ formatDate(commande.date_livraison_prevue) }}</span>
      </div>
      <div class="info-item info-item--field">
        <label
          class="info-item__label"
          for="date-reception"
          >Date de réception</label
        >
        <ElDatePicker
          id="date-reception"
          v-model="form.date_reception"
          type="date"
          value-format="YYYY-MM-DD"
          placeholder="Sélectionner une date"
          style="width: 100%"
        />
      </div>
    </div>
  </ElCard>

  <!-- ==========================================================
       LIGNES À RÉCEPTIONNER
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title card-title--between">
        <div class="card-title__left">
          <AppIcon icon="ri:file-list-3-line" />
          <span>Lignes à réceptionner</span>
          <ElTag
            type="info"
            effect="plain"
            round
            size="small"
          >
            {{ form.receptions.length }}
          </ElTag>
        </div>

        <div class="card-title__actions">
          <ElButton
            size="small"
            @click="toutRemplir"
          >
            <AppIcon
              icon="ri:check-double-line"
              style="margin-right: 4px"
            />
            Tout réceptionner
          </ElButton>
          <ElButton
            size="small"
            @click="toutVider"
          >
            <AppIcon
              icon="ri:eraser-line"
              style="margin-right: 4px"
            />
            Tout vider
          </ElButton>
        </div>
      </div>
    </template>

    <ElAlert
      v-if="serverErrors.length"
      type="error"
      :closable="false"
      show-icon
      style="margin-bottom: 16px"
      title="Impossible d'enregistrer la réception"
    >
      <ul style="margin: 0; padding-left: 18px">
        <li
          v-for="(e, i) in serverErrors"
          :key="i"
        >
          {{ e }}
        </li>
      </ul>
    </ElAlert>

    <div class="table-wrapper">
      <ElTable
        :data="form.receptions"
        stripe
        border
        header-cell-class-name="table-header"
        :row-class-name="rowClassName"
      >
        <ElTableColumn
          label="Produit"
          min-width="220"
          fixed="left"
        >
          <template #default="{ row }">
            <div class="cell-product">
              <div class="cell-product__name">
                <strong>{{ row.produit_nom }}</strong>
                <small
                  v-if="row.unite"
                  class="cell-product__unit"
                >
                  ({{ row.unite }})
                </small>
              </div>
              <span class="cell-product__cat">{{ row.categorie || '—' }}</span>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Cde"
          width="100"
          align="center"
        >
          <template #default="{ row }">{{ row.quantite_commandee }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Déjà reçue"
          width="100"
          align="center"
        >
          <template #default="{ row }">{{ row.quantite_recue }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Restante"
          width="100"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              type="warning"
              effect="plain"
              round
              size="small"
            >
              {{ row.quantite_restante }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="À réceptionner"
          width="150"
          align="center"
        >
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.quantite"
              :min="0"
              :max="row.quantite_restante"
              :step="1"
              :precision="0"
              controls-position="right"
              style="width: 100%"
            />
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Prix commandé"
          width="130"
          align="right"
        >
          <template #default="{ row }">{{ formatPrice(row.prix_unitaire) }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Prix réel"
          width="160"
        >
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.prix_unitaire_reel"
              :min="0"
              :precision="2"
              :step="100"
              controls-position="right"
              style="width: 100%"
            />
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Écart"
          width="120"
          align="center"
        >
          <template #default="{ row }">
            <span
              v-if="ecartPrix(row) === 0"
              class="ecart ecart--none"
              >—</span
            >
            <span
              v-else
              class="ecart"
              :class="ecartPrix(row) > 0 ? 'ecart--up' : 'ecart--down'"
            >
              {{ ecartPrix(row) > 0 ? '+' : '' }}{{ formatPrice(ecartPrix(row)) }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Note sur l'écart"
          min-width="240"
        >
          <template #default="{ row }">
            <ElInput
              v-model="row.note_ecart"
              :placeholder="ecartPrix(row) !== 0 ? 'Motif obligatoire…' : 'Motif de l\'écart…'"
              :class="{
                'is-error': ecartPrix(row) !== 0 && Number(row.quantite) > 0 && !row.note_ecart?.trim()
              }"
              maxlength="255"
              show-word-limit
            />
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Sous-total"
          width="140"
          align="right"
        >
          <template #default="{ row }">
            <strong>{{ formatPrice(sousTotal(row)) }}</strong>
          </template>
        </ElTableColumn>
      </ElTable>

      <div class="total-row">
        <span class="total-label">Total à réceptionner</span>
        <span class="total-value">{{ formatPrice(totalARecevoir) }}</span>
      </div>
    </div>

    <ElDivider />

    <div class="options-block">
      <ElCheckbox v-model="form.mettre_a_jour_prix"> Mettre à jour le prix d'achat du produit avec le prix réel de réception </ElCheckbox>

      <ElAlert
        v-if="form.mettre_a_jour_prix"
        title="Mise à jour des prix activée"
        description="Les prix d'achat des produits seront actualisés après validation de la réception."
        type="info"
        :closable="false"
        show-icon
        style="margin-top: 12px"
      />

      <ElAlert
        v-if="nbEcarts > 0"
        :title="`${nbEcarts} ligne(s) avec un écart de prix`"
        description="Un motif est requis pour chacune d'elles."
        type="warning"
        :closable="false"
        show-icon
        style="margin-top: 12px"
      />
    </div>
  </ElCard>

  <!-- ==========================================================
       BARRE D'ACTIONS FLOTTANTE
       ========================================================== -->
  <div class="reception-actions">
    <div class="reception-actions__info">
      <div class="reception-actions__stat">
        <span class="stat-label">Unités</span>
        <strong class="stat-value">{{ totalQuantite }}</strong>
      </div>
      <div class="reception-actions__divider" />
      <div class="reception-actions__stat">
        <span class="stat-label">Total</span>
        <strong class="stat-value stat-value--primary">
          {{ formatPrice(totalARecevoir) }}
        </strong>
      </div>
    </div>

    <div class="reception-actions__buttons">
      <ElButton
        :disabled="saving"
        @click="annuler"
        >Annuler</ElButton
      >
      <ElButton
        type="success"
        size="large"
        :loading="saving"
        :disabled="totalQuantite <= 0"
        @click="enregistrer"
      >
        <AppIcon
          icon="ri:check-line"
          style="margin-right: 6px"
        />
        Enregistrer la réception
      </ElButton>
    </div>
  </div>
</template>

<style scoped>
/* ============================================================
   HEADER
   ============================================================ */
.page-header {
  margin-bottom: 20px;
}

.page-header__left {
  display: flex;
  align-items: flex-start;
  gap: 12px;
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
   CARDS & INFO GRID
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

.card-title__actions {
  display: flex;
  gap: 8px;
}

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

.info-item--field {
  min-width: 220px;
}

/* ============================================================
   TABLEAU
   ============================================================ */
.table-wrapper {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  overflow: hidden;
}

.table-wrapper :deep(.el-table) {
  --el-table-border-color: var(--el-border-color-lighter);
}

.table-wrapper :deep(.table-header) {
  background: var(--el-fill-color-light) !important;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.cell-product {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.cell-product__name {
  display: flex;
  align-items: baseline;
  gap: 6px;
}

.cell-product__unit {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.cell-product__cat {
  font-size: 12px;
  color: var(--el-text-color-placeholder);
}

.ecart {
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.ecart--none {
  color: var(--el-text-color-placeholder);
  font-weight: 400;
}
.ecart--up {
  color: var(--el-color-danger);
}
.ecart--down {
  color: var(--el-color-success);
}

/* ============================================================
   TOTAL ROW
   ============================================================ */
.total-row {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 24px;
  padding: 14px 20px;
  background: var(--el-fill-color-light);
  border-top: 1px solid var(--el-border-color-lighter);
}

.total-label {
  font-size: 13px;
  font-weight: 500;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.4px;
}

.total-value {
  font-size: 18px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  color: var(--el-color-primary);
}

/* ============================================================
   OPTIONS
   ============================================================ */
.options-block {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

/* ============================================================
   BARRE D'ACTIONS FLOTTANTE
   ============================================================ */
.reception-actions {
  position: sticky;
  bottom: 0;
  z-index: 10;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 12px 16px;
  margin-top: 16px;
  background: var(--el-bg-color);
  border-top: 1px solid var(--el-border-color-light);
  box-shadow: 0 -4px 12px rgba(0, 0, 0, 0.04);
  backdrop-filter: blur(8px);
}

.reception-actions__info {
  display: flex;
  align-items: center;
  gap: 16px;
}

.reception-actions__stat {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.reception-actions__stat .stat-label {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  color: var(--el-text-color-secondary);
}

.reception-actions__stat .stat-value {
  font-size: 16px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  color: var(--el-text-color-primary);
}

.reception-actions__stat .stat-value--primary {
  color: var(--el-color-primary);
  font-size: 18px;
}

.reception-actions__divider {
  width: 1px;
  height: 32px;
  background: var(--el-border-color-lighter);
}

.reception-actions__buttons {
  display: flex;
  gap: 8px;
  align-items: center;
}

/* ============================================================
   ERREUR INPUT
   ============================================================ */
.is-error :deep(.el-input__wrapper) {
  box-shadow: 0 0 0 1px var(--el-color-danger) inset;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 1024px) {
  .kpi-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .reception-actions {
    flex-direction: column;
    align-items: stretch;
  }

  .reception-actions__info {
    justify-content: space-between;
  }

  .reception-actions__buttons {
    justify-content: flex-end;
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
