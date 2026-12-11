<script setup>
import AjustementStockDialog from '@/Components/Stock/AjustementStockDialog.vue'
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, reactive, ref } from 'vue'

const props = defineProps({
  produit: { type: Object, required: true },
  stock: { type: Object, required: true },
  kpis: { type: Object, required: true },
  mouvements: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatPrice = (v) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(v || 0))

const formatNumber = (v) => new Intl.NumberFormat('fr-FR').format(Number(v || 0))

const formatDateTime = (d) => (d ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(d)) : '-')

/* ==============================================================
   ÉTAT STOCK
   ============================================================== */
const niveauStock = computed(() => {
  if (props.stock.epuise) return { label: 'Épuisé', type: 'danger', pct: 0 }
  if (props.stock.est_faible) return { label: 'Stock faible', type: 'warning', pct: 33 }
  return { label: 'Normal', type: 'success', pct: 100 }
})

const pctStock = computed(() => {
  if (!props.produit.seuil_alerte) return props.stock.quantite > 0 ? 100 : 0
  const ratio = props.stock.quantite / (props.produit.seuil_alerte * 3)
  return Math.min(100, Math.round(ratio * 100))
})

/* ==============================================================
   FILTRES MOUVEMENTS
   ============================================================== */
const type = ref(props.filters?.type || '')
const dateDebut = ref(props.filters?.date_debut || '')
const dateFin = ref(props.filters?.date_fin || '')

const typeOptions = [
  { value: 'entree', label: 'Entrée', type: 'success' },
  { value: 'sortie', label: 'Sortie', type: 'warning' },
  { value: 'vente', label: 'Vente', type: 'primary' },
  { value: 'retour', label: 'Retour', type: 'success' },
  { value: 'ajustement', label: 'Ajustement (-)', type: 'danger' },
  { value: 'ajustement_positif', label: 'Ajustement (+)', type: 'success' }
]
const typeTagType = (t) => typeOptions.find((o) => o.value === t)?.type || 'info'
const typeLabel = (m) => typeOptions.find((o) => o.value === m.type)?.label || m.type

const visit = (extra = {}) => {
  router.get(
    route('stocks.show', props.produit.id),
    {
      type: type.value || undefined,
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined,
      ...extra
    },
    {
      preserveState: true,
      preserveScroll: true,
      only: ['mouvements', 'filters']
    }
  )
}

const applyFilters = () => visit({ page: 1 })
const resetFilters = () => {
  type.value = ''
  dateDebut.value = ''
  dateFin.value = ''
  visit({ page: 1 })
}
const handleCurrentChange = (page) => visit({ page })

/* ==============================================================
   AJUSTEMENT
   ============================================================== */

const dialogAjuster = ref(false)
const ajustement = reactive({
  type: 'ajustement_positif',
  quantite: 1,
  motif: ''
})

const ouvrirAjuster = () => {
  ajustement.type = 'ajustement_positif'
  ajustement.quantite = 1
  ajustement.motif = ''
  dialogAjuster.value = true
}

const validerAjustement = () => {
  if (!ajustement.quantite || ajustement.quantite <= 0) {
    return ElMessage.warning('Quantité invalide.')
  }
  router.post(route('stocks.ajuster', props.produit.id), ajustement, {
    preserveScroll: true,
    onSuccess: () => {
      ElMessage.success('Stock ajusté.')
      dialogAjuster.value = false
    },
    onError: (errors) => ElMessage.error(Object.values(errors)[0] || 'Erreur.')
  })
}

/* ==============================================================
   ACTIONS
   ============================================================== */
const retour = () => router.visit(route('stocks.index'))
const voirVente = (m) => {
  if (m.source_type === 'vente' && m.source_url) router.visit(m.source_url)
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Stock — ${produit.nom}`" />

  <div class="stock-show">
    <!-- ============================================================
         HEADER PRODUIT
         ============================================================ -->
    <ElCard
      shadow="never"
      class="header-card"
    >
      <div class="header">
        <div class="header-left">
          <div class="product-thumb">
            <img
              v-if="produit.image"
              :src="produit.image"
              :alt="produit.nom"
            />
            <AppIcon
              v-else
              icon="ri:box-3-line"
            />
          </div>
          <div class="header-info">
            <div class="header-title">
              {{ produit.nom }}
              <ElTag
                :type="niveauStock.type"
                effect="dark"
                round
                class="statut-tag"
              >
                {{ niveauStock.label }}
              </ElTag>
            </div>
            <div class="header-meta">
              <span
                v-if="produit.reference"
                class="mono"
                >{{ produit.reference }}</span
              >
              <span
                v-if="produit.categorie"
                class="dot"
                >·</span
              >
              <span v-if="produit.categorie">{{ produit.categorie.nom }}</span>
            </div>
            <p
              v-if="produit.description"
              class="header-desc"
            >
              {{ produit.description }}
            </p>
          </div>
        </div>

        <div class="header-actions">
          <ElButton @click="retour">
            <AppIcon
              icon="ri:arrow-left-line"
              style="margin-right: 4px"
            />
            Retour
          </ElButton>
          <ElButton
            type="primary"
            @click="ouvrirAjuster"
          >
            <AppIcon
              icon="ri:equalizer-line"
              style="margin-right: 4px"
            />
            Ajuster le stock
          </ElButton>
        </div>
      </div>
    </ElCard>

    <!-- ============================================================
         CARTES : STOCK + VALEURS
         ============================================================ -->
    <div class="grid-2">
      <!-- Stock actuel -->
      <ElCard
        shadow="never"
        class="section-card"
      >
        <template #header>
          <div class="section-header">
            <AppIcon icon="ri:archive-line" />
            <span>Stock actuel</span>
          </div>
        </template>

        <div class="stock-display">
          <div
            class="stock-qty"
            :class="`is-${niveauStock.type}`"
          >
            {{ formatNumber(stock.quantite) }}
          </div>
          <span class="stock-unit">unités disponibles</span>
        </div>

        <ElProgress
          :percentage="pctStock"
          :status="niveauStock.type === 'success' ? 'success' : niveauStock.type === 'warning' ? 'warning' : 'exception'"
          :stroke-width="14"
          style="margin-top: 14px"
        />

        <div class="seuil-block">
          <span>Seuil d'alerte</span>
          <strong>{{ formatNumber(produit.seuil_alerte) }}</strong>
        </div>
      </ElCard>

      <!-- Valeur du stock -->
      <ElCard
        shadow="never"
        class="section-card"
      >
        <template #header>
          <div class="section-header">
            <AppIcon icon="ri:money-dollar-circle-line" />
            <span>Valeur du stock</span>
          </div>
        </template>

        <div class="finance-block">
          <div class="finance-row">
            <span>Prix d'achat</span>
            <strong>{{ formatPrice(produit.prix_achat) }}</strong>
          </div>
          <div class="finance-row">
            <span>Prix vente détail</span>
            <strong>{{ formatPrice(produit.prix_vente_detail) }}</strong>
          </div>
          <div class="finance-row">
            <span>Prix vente gros</span>
            <strong>{{ formatPrice(produit.prix_vente_gros) }}</strong>
          </div>
          <ElDivider style="margin: 8px 0" />
          <div class="finance-row text-primary">
            <span>Valeur d'achat</span>
            <strong>{{ formatPrice(stock.valeur_achat) }}</strong>
          </div>
          <div class="finance-row text-success">
            <span>Valeur (détail)</span>
            <strong>{{ formatPrice(stock.valeur_detail) }}</strong>
          </div>
          <div class="finance-row text-success">
            <span>Valeur (gros)</span>
            <strong>{{ formatPrice(stock.valeur_gros) }}</strong>
          </div>
        </div>
      </ElCard>
    </div>

    <!-- ============================================================
         KPIs
         ============================================================ -->
    <div class="stats-grid">
      <ElCard
        shadow="never"
        class="stat-card"
      >
        <div class="stat-card__body">
          <div class="stat-card__icon is-success">
            <AppIcon icon="ri:arrow-down-line" />
          </div>
          <div>
            <span class="stat-label">Total entrées</span>
            <strong class="stat-value">{{ formatNumber(kpis.total_entrees) }}</strong>
          </div>
        </div>
      </ElCard>

      <ElCard
        shadow="never"
        class="stat-card"
      >
        <div class="stat-card__body">
          <div class="stat-card__icon is-danger">
            <AppIcon icon="ri:arrow-up-line" />
          </div>
          <div>
            <span class="stat-label">Total sorties</span>
            <strong class="stat-value">{{ formatNumber(kpis.total_sorties) }}</strong>
          </div>
        </div>
      </ElCard>

      <ElCard
        v-if="kpis.dernier_mouvement"
        shadow="never"
        class="stat-card"
      >
        <div class="stat-card__body">
          <div class="stat-card__icon is-info">
            <AppIcon icon="ri:history-line" />
          </div>
          <div>
            <span class="stat-label">Dernier mouvement</span>
            <strong class="stat-value">
              <span :class="kpis.dernier_mouvement.est_entree ? 'text-success' : 'text-danger'">
                {{ kpis.dernier_mouvement.est_entree ? '+' : '−' }}{{ kpis.dernier_mouvement.quantite }}
              </span>
            </strong>
            <span class="stat-sub">{{ formatDateTime(kpis.dernier_mouvement.created_at) }}</span>
          </div>
        </div>
      </ElCard>
    </div>

    <!-- ============================================================
         MOUVEMENTS
         ============================================================ -->
    <ElCard
      shadow="never"
      class="section-card"
    >
      <template #header>
        <div class="section-header">
          <AppIcon icon="ri:arrow-left-right-line" />
          <span>Historique des mouvements</span>
          <ElTag
            type="info"
            effect="plain"
            round
            style="margin-left: auto"
          >
            {{ mouvements.total }} mouvement(s)
          </ElTag>
        </div>
      </template>

      <!-- Filtres -->
      <div class="filters">
        <ElSelect
          v-model="type"
          placeholder="Type"
          clearable
          class="filter-select"
          @change="applyFilters"
        >
          <ElOption
            v-for="t in typeOptions"
            :key="t.value"
            :label="t.label"
            :value="t.value"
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

        <ElButton @click="resetFilters">
          <AppIcon
            icon="ri:refresh-line"
            style="margin-right: 4px"
          />
          Réinitialiser
        </ElButton>
      </div>

      <ElTable
        v-loading="false"
        :data="mouvements.data"
        stripe
        header-cell-class-name="table-header"
      >
        <template #empty>
          <ElEmpty
            description="Aucun mouvement"
            :image-size="80"
          />
        </template>

        <ElTableColumn
          label="Date"
          width="150"
        >
          <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Type"
          width="140"
        >
          <template #default="{ row }">
            <ElTag
              :type="typeTagType(row.type)"
              effect="light"
              round
            >
              {{ typeLabel(row) }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Quantité"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <span
              :class="row.est_entree ? 'text-success' : 'text-danger'"
              class="qte"
            >
              {{ row.est_entree ? '+' : '−' }}{{ row.quantite }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Avant → Après"
          width="150"
          align="center"
        >
          <template #default="{ row }">
            <span class="stock-flow">
              {{ row.quantite_avant }}
              <AppIcon icon="ri:arrow-right-line" />
              {{ row.quantite_apres }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Source"
          min-width="180"
        >
          <template #default="{ row }">
            <ElTag
              v-if="row.source_type"
              effect="plain"
              round
              class="source-tag"
              @click="voirVente(row)"
            >
              {{ row.source_libelle }}
              <span
                v-if="row.source_reference"
                class="source-ref"
              >
                · {{ row.source_reference }}
              </span>
            </ElTag>
            <ElTag
              v-else
              type="info"
              effect="plain"
              round
              >Manuel</ElTag
            >
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Utilisateur"
          width="140"
        >
          <template #default="{ row }">{{ row.user?.name || '-' }}</template>
        </ElTableColumn>

        <ElTableColumn
          prop="motif"
          label="Motif"
          min-width="160"
        />
      </ElTable>

      <div class="pagination-container">
        <ElPagination
          background
          layout="total, prev, pager, next"
          :total="mouvements.total"
          :page-size="mouvements.per_page"
          :current-page="mouvements.current_page"
          @current-change="handleCurrentChange"
        />
      </div>
    </ElCard>
  </div>

  <!-- ============================================================
       DIALOG AJUSTEMENT
       ============================================================ -->
  <AjustementStockDialog
    v-model="dialogAjuster"
    :produit="produit"
    :stock="stock"
    route-name="stocks.ajuster"
  />
</template>

<style scoped>
/* ==============================================================
   LAYOUT
   ============================================================== */
.stock-show {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

/* ==============================================================
   HEADER
   ============================================================== */
.header-card {
  border-radius: 12px;
  background: linear-gradient(135deg, var(--el-color-primary-light-9), var(--el-bg-color));
}
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}
.header-left {
  display: flex;
  align-items: center;
  gap: 16px;
}
.product-thumb {
  width: 64px;
  height: 64px;
  border-radius: 12px;
  background: var(--el-color-primary-light-8);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  color: var(--el-color-primary);
  font-size: 28px;
}
.product-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.header-title {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 20px;
  font-weight: 600;
  flex-wrap: wrap;
}
.statut-tag {
  font-weight: 600;
}
.header-meta {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
  margin-top: 4px;
}
.header-meta .mono {
  font-family: 'JetBrains Mono', monospace;
  color: var(--el-color-primary);
}
.header-meta .dot {
  opacity: 0.5;
}
.header-desc {
  margin: 6px 0 0;
  font-size: 13px;
  color: var(--el-text-color-regular);
  max-width: 600px;
}
.header-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

/* ==============================================================
   SECTIONS
   ============================================================== */
.section-card {
  border-radius: 12px;
}
.section-header {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
}
.section-header :deep(svg) {
  color: var(--el-color-primary);
  font-size: 18px;
}

/* ==============================================================
   STOCK
   ============================================================== */
.stock-display {
  display: flex;
  align-items: baseline;
  gap: 8px;
}
.stock-qty {
  font-size: 42px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  line-height: 1;
}
.stock-qty.is-success {
  color: var(--el-color-success);
}
.stock-qty.is-warning {
  color: var(--el-color-warning);
}
.stock-qty.is-danger {
  color: var(--el-color-danger);
}
.stock-unit {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.seuil-block {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 14px;
  padding: 10px 14px;
  border-radius: 8px;
  background: var(--el-fill-color-lighter);
}
.seuil-block span {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}
.seuil-block strong {
  font-variant-numeric: tabular-nums;
}

/* ==============================================================
   FINANCE
   ============================================================== */
.finance-block {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.finance-row {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  padding-bottom: 6px;
  border-bottom: 1px dashed var(--el-border-color-lighter);
}
.finance-row:last-child {
  border-bottom: none;
}
.finance-row strong {
  font-variant-numeric: tabular-nums;
}
.text-primary {
  color: var(--el-color-primary);
}
.text-success {
  color: var(--el-color-success);
}
.text-danger {
  color: var(--el-color-danger);
}

/* ==============================================================
   STATS
   ============================================================== */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 12px;
}
.stat-card {
  border-radius: 12px;
}
.stat-card__body {
  display: flex;
  align-items: center;
  gap: 12px;
}
.stat-card__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 10px;
  font-size: 20px;
}
.stat-card__icon.is-success {
  background: var(--el-color-success-light-9);
  color: var(--el-color-success);
}
.stat-card__icon.is-danger {
  background: var(--el-color-danger-light-9);
  color: var(--el-color-danger);
}
.stat-card__icon.is-info {
  background: var(--el-color-info-light-9);
  color: var(--el-color-info);
}
.stat-label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.stat-value {
  display: block;
  font-size: 20px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.stat-sub {
  font-size: 11px;
  color: var(--el-text-color-secondary);
}

/* ==============================================================
   FILTRES / TABLEAUX
   ============================================================== */
.filters {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}
.filters .filter-select {
  width: 180px;
}
.filters .filter-date {
  width: 160px;
}

.table-header {
  font-weight: 600;
}
.qte {
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.stock-flow {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-variant-numeric: tabular-nums;
}
.source-tag {
  cursor: pointer;
}
.source-ref {
  color: var(--el-text-color-secondary);
  font-size: 11px;
  margin-left: 2px;
}

.pagination-container {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

/* ==============================================================
   RESPONSIVE
   ============================================================== */
@media (max-width: 767px) {
  .grid-2 {
    grid-template-columns: 1fr;
  }
  .header {
    flex-direction: column;
    align-items: stretch;
  }
  .header-actions > * {
    flex: 1;
  }
  .filters {
    flex-direction: column;
    align-items: stretch;
  }
  .filters > * {
    width: 100%;
  }
  .stock-qty {
    font-size: 34px;
  }
}
</style>
