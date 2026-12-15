<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed } from 'vue'

const props = defineProps({
  reception: { type: Object, required: true }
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
  { value: 'brouillon', label: 'Brouillon', type: 'info', icon: 'ri:draft-line' },
  { value: 'validee', label: 'Validée', type: 'success', icon: 'ri:check-double-line' },
  { value: 'annulee', label: 'Annulée', type: 'danger', icon: 'ri:close-circle-line' }
]

const statutMeta = computed(() => statutOptions.find((s) => s.value === props.reception.statut) || statutOptions[0])

/* ==============================================================
   CALCULS
   ============================================================== */
const lignes = computed(() => props.reception.lignes || [])

const totalQuantite = computed(() => lignes.value.reduce((sum, l) => sum + Number(l.quantite_recue || 0), 0))

const totalMontant = computed(() => lignes.value.reduce((sum, l) => sum + Number(l.sous_total || 0), 0))

const nbEcarts = computed(() => lignes.value.filter((l) => Number(l.ecart_prix) !== 0).length)

/* ==============================================================
   ACTIONS
   ============================================================== */
const retour = () => {
  if (route().has('receptions.index')) {
    router.visit(route('receptions.index'))
  } else {
    router.back()
  }
}

const voirCommande = () => {
  if (!props.reception.commande?.id || !route().has('commandes.show')) {
    return ElMessage.warning('Commande non disponible.')
  }
  router.visit(route('commandes.show', props.reception.commande.id))
}

/* ==============================================================
   GÉNÉRER UNE FACTURE
   ============================================================== */
const factureExistante = computed(() => props.reception.factures?.length > 0)

const genererFacture = () => {
  if (!route().has('factures-fournisseurs.create')) {
    return ElMessage.warning('Module facture non disponible.')
  }

  if (props.reception.factures?.length) {
    return ElMessage.info('Cette réception est déjà rattachée à une facture.')
  }

  router.visit(
    route('factures-fournisseurs.create', {
      reception_id: props.reception.id
    })
  )
}

const voirFacture = (factureId) => {
  if (!route().has('factures-fournisseurs.show')) {
    return ElMessage.warning('Page facture non disponible.')
  }
  router.visit(route('factures-fournisseurs.show', factureId))
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Réception ${reception.numero_reception}`" />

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
          Réception
          <span class="page-title__sep">·</span>
          <span class="page-title__num">#{{ reception.numero_reception }}</span>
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
            {{ formatDate(reception.date_reception) }}
          </span>

          <span
            v-if="reception.commande"
            class="meta-item"
          >
            <AppIcon icon="ri:file-list-3-line" />
            Commande #{{ reception.commande.numero_commande }}
          </span>
        </div>
      </div>
    </div>

    <div class="page-header__actions">
      <ElButton
        v-if="reception.commande"
        type="primary"
        plain
        @click="voirCommande"
      >
        <AppIcon
          icon="ri:file-list-3-line"
          style="margin-right: 4px"
        />
        Voir la commande
      </ElButton>

      <!-- 🆕 Bouton Générer la facture -->
      <ElButton
        v-if="!factureExistante"
        type="success"
        @click="genererFacture"
      >
        <AppIcon
          icon="ri:bill-line"
          style="margin-right: 4px"
        />
        Générer la facture
      </ElButton>

      <!-- 🆕 Si une facture existe déjà, bouton Voir la facture -->
      <ElButton
        v-if="factureExistante"
        type="info"
        plain
        @click="voirFacture(reception.factures[0].id)"
      >
        <AppIcon
          icon="ri:bill-line"
          style="margin-right: 4px"
        />
        Voir la facture
      </ElButton>
    </div>
  </div>

  <!-- ==========================================================
       KPI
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
        <span class="kpi-card__label">Lignes</span>
        <strong class="kpi-card__value">{{ lignes.length }}</strong>
      </div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card__icon kpi-card__icon--info">
        <AppIcon icon="ri:archive-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Unités reçues</span>
        <strong class="kpi-card__value">{{ totalQuantite }}</strong>
      </div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card__icon kpi-card__icon--success">
        <AppIcon icon="ri:money-euro-circle-line" />
      </div>
      <div class="kpi-card__body">
        <span class="kpi-card__label">Montant total</span>
        <strong class="kpi-card__value">{{ formatPrice(totalMontant) }}</strong>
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
        <span class="info-item__value">
          {{ reception.fournisseur?.nom || reception.commande?.fournisseur?.nom || '-' }}
        </span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Commande</span>
        <span class="info-item__value">
          {{ reception.commande ? `#${reception.commande.numero_commande}` : '-' }}
        </span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Date de réception</span>
        <span class="info-item__value">{{ formatDate(reception.date_reception) }}</span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Réceptionné par</span>
        <span class="info-item__value">{{ reception.user?.name || '-' }}</span>
      </div>

      <div class="info-item">
        <span class="info-item__label">Créée le</span>
        <span class="info-item__value">{{ formatDateTime(reception.created_at) }}</span>
      </div>

      <div
        v-if="reception.note"
        class="info-item info-item--full"
      >
        <span class="info-item__label">Note</span>
        <span class="info-item__value">{{ reception.note }}</span>
      </div>
    </div>
  </ElCard>

  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title">
        <AppIcon icon="ri:bill-line" />
        <span>Facture liée</span>
      </div>
    </template>

    <template v-if="reception.factures?.length">
      <div
        v-for="facture in reception.factures"
        :key="facture.id"
        class="facture-line"
      >
        <div class="facture-line__main">
          <strong>{{ facture.numero_facture }}</strong>
          <ElTag
            :type="facture.statut === 'payee' ? 'success' : 'info'"
            effect="light"
            round
            size="small"
          >
            {{ facture.statut }}
          </ElTag>
        </div>
        <div class="facture-line__amounts">
          <span>{{ formatPrice(facture.montant_ttc) }}</span>
        </div>
        <ElButton
          text
          size="small"
          @click="voirFacture(facture.id)"
        >
          <AppIcon icon="ri:eye-line" />
        </ElButton>
      </div>
    </template>

    <ElEmpty
      v-else
      description="Aucune facture liée à cette réception"
      :image-size="60"
    />
  </ElCard>

  <!-- ==========================================================
       LIGNES
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title card-title--between">
        <div class="card-title__left">
          <AppIcon icon="ri:file-list-3-line" />
          <span>Lignes réceptionnées</span>
          <ElTag
            type="info"
            effect="plain"
            round
            size="small"
          >
            {{ lignes.length }}
          </ElTag>
        </div>
      </div>
    </template>

    <ElAlert
      v-if="nbEcarts > 0"
      :title="`${nbEcarts} ligne(s) avec un écart de prix`"
      description="Le motif de chaque écart est indiqué dans la colonne « Note »."
      type="warning"
      :closable="false"
      show-icon
      style="margin-bottom: 16px"
    />

    <div class="table-wrapper">
      <ElTable
        :data="lignes"
        stripe
        border
        header-cell-class-name="table-header"
        :row-class-name="({ row }) => (Number(row.ecart_prix) !== 0 ? 'row--warning' : '')"
      >
        <template #empty>
          <ElEmpty
            description="Aucune ligne"
            :image-size="60"
          />
        </template>

        <ElTableColumn
          label="Produit"
          min-width="220"
          fixed="left"
        >
          <template #default="{ row }">
            <div class="cell-product">
              <div class="cell-product__name">
                <strong>{{ row.produit?.nom || row.commande_ligne?.produit?.nom || '—' }}</strong>
                <small
                  v-if="row.produit?.unite?.symbole || row.produit?.unite?.nom || row.commande_ligne?.produit?.unite?.nom"
                  class="cell-product__unit"
                >
                  ({{ row.produit?.unite?.symbole || row.produit?.unite?.nom || row.commande_ligne?.produit?.unite?.nom }})
                </small>
              </div>
              <span class="cell-product__cat">
                {{ row.produit?.categorie?.nom || row.commande_ligne?.produit?.categorie?.nom || '—' }}
              </span>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Quantité reçue"
          width="140"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              type="primary"
              effect="light"
              round
            >
              {{ row.quantite_recue }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Restant avant"
          width="140"
          align="center"
        >
          <template #default="{ row }">
            <span class="text-muted">{{ row.quantite_restante_avant }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Prix unitaire réel"
          width="170"
          align="right"
        >
          <template #default="{ row }">
            {{ formatPrice(row.prix_unitaire_reel) }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Écart"
          width="120"
          align="center"
        >
          <template #default="{ row }">
            <span
              v-if="Number(row.ecart_prix) === 0"
              class="ecart ecart--none"
              >—</span
            >
            <span
              v-else
              class="ecart"
              :class="Number(row.ecart_prix) > 0 ? 'ecart--up' : 'ecart--down'"
            >
              {{ Number(row.ecart_prix) > 0 ? '+' : '' }}{{ formatPrice(row.ecart_prix) }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Note sur l'écart"
          min-width="220"
        >
          <template #default="{ row }">
            <span v-if="row.note_ecart">{{ row.note_ecart }}</span>
            <span
              v-else
              class="text-muted"
              >—</span
            >
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Sous-total"
          width="150"
          align="right"
        >
          <template #default="{ row }">
            <strong>{{ formatPrice(row.sous_total) }}</strong>
          </template>
        </ElTableColumn>
      </ElTable>

      <div class="total-row">
        <span class="total-label">Total de la réception</span>
        <span class="total-value">{{ formatPrice(totalMontant) }}</span>
      </div>
    </div>
  </ElCard>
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

.table-wrapper :deep(.row--warning) {
  background-color: var(--el-color-warning-light-9) !important;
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
   UTILITAIRES
   ============================================================ */
.text-muted {
  color: var(--el-text-color-placeholder);
}

/* ============================================================
   FACTURES
   ============================================================ */

.facture-line {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 0;
  border-bottom: 1px solid var(--el-border-color-lighter);
}

.facture-line:last-child {
  border-bottom: none;
}

.facture-line__main {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 8px;
}

.facture-line__amounts {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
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
