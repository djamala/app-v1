<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import debounce from 'lodash/debounce'
import { computed, ref } from 'vue'

const props = defineProps({
  produit: { type: Object, required: true },
  stock: { type: Object, required: true },
  kpis: { type: Object, required: true },
  mouvements: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) }
})

/* ==============================================================
   ÉTAT DES FILTRES
   ============================================================== */
const type = ref(props.filters.type || '')
const dateDebut = ref(props.filters.date_debut || null)
const dateFin = ref(props.filters.date_fin || null)
const perPage = ref(Number(props.filters.per_page) || 25)
const loading = ref(false)

/* ==============================================================
   VISITE INERTIA
   ============================================================== */
const visit = (extra = {}) => {
  router.get(
    route('produits.show', props.produit.id),
    {
      type: type.value || undefined,
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined,
      per_page: perPage.value,
      ...extra
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ['mouvements', 'kpis', 'filters'],
      onStart: () => (loading.value = true),
      onFinish: () => (loading.value = false)
    }
  )
}

const handleFilterChange = debounce(() => visit({ page: 1 }), 250)
const applyFilters = () => visit({ page: 1 })

const resetFilters = () => {
  type.value = ''
  dateDebut.value = null
  dateFin.value = null
  visit({ page: 1 })
}

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatPrice = (v) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(v || 0))

const formatDateTime = (d) =>
  d
    ? new Intl.DateTimeFormat('fr-FR', {
        dateStyle: 'short',
        timeStyle: 'short'
      }).format(new Date(d))
    : '—'

const formatDate = (d) => (d ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short' }).format(new Date(d)) : '—')

/* ==============================================================
   LIBELLÉS DES TYPES DE MOUVEMENT
   ============================================================== */
const TYPES_MOUVEMENT = {
  entree: { label: 'Entrée', tag: 'success', icon: 'ri:arrow-down-line' },
  sortie: { label: 'Sortie', tag: 'danger', icon: 'ri:arrow-up-line' },
  vente: { label: 'Vente', tag: 'primary', icon: 'ri:shopping-cart-line' },
  retour: { label: 'Retour', tag: 'warning', icon: 'ri:arrow-go-back-line' },
  ajustement: { label: 'Ajustement', tag: 'info', icon: 'ri:equalizer-line' },
  ajustement_positif: { label: 'Ajustement positif', tag: 'info', icon: 'ri:add-line' }
}

const typeMeta = (t) => TYPES_MOUVEMENT[t] ?? { label: t, tag: 'info', icon: 'ri:question-line' }

/* ==============================================================
   ÉTAT DU STOCK
   ============================================================== */
const stockStatus = computed(() => {
  if (props.stock.epuise) return { label: 'Épuisé', tag: 'danger', icon: 'ri:error-warning-line' }
  if (props.stock.est_faible) return { label: 'Stock faible', tag: 'warning', icon: 'ri:alert-line' }
  return { label: 'En stock', tag: 'success', icon: 'ri:checkbox-circle-line' }
})

/* ==============================================================
   RESPONSIVE
   ============================================================== */
const width = ref(typeof window !== 'undefined' ? window.innerWidth : 1200)
const isMobile = computed(() => width.value < 768)
if (typeof window !== 'undefined') {
  window.addEventListener('resize', () => (width.value = window.innerWidth))
}

/* ==============================================================
   PAGINATION
   ============================================================== */
const paginationLayout = computed(() => (isMobile.value ? 'prev, pager, next' : 'total, sizes, prev, pager, next, jumper'))

const handleCurrentChange = (page) => visit({ page })

const handleSizeChange = (size) => {
  perPage.value = size
  visit({ page: 1 })
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Produit — ${produit.nom}`" />

  <div class="produit-show">
    <!-- ============================================================
         FIL D'ARIANE / RETOUR
         ============================================================ -->
    <div class="breadcrumb">
      <Link
        :href="route('produits.index')"
        class="breadcrumb__back"
      >
        <AppIcon icon="ri:arrow-left-line" />
        Produits
      </Link>
      <span class="breadcrumb__sep">/</span>
      <span class="breadcrumb__current">{{ produit.nom }}</span>
    </div>

    <!-- ============================================================
         CARTE PRODUIT
         ============================================================ -->
    <ElCard
      shadow="never"
      class="product-card"
    >
      <div class="product-header">
        <!-- Image -->
        <div class="product-image">
          <img
            v-if="produit.image"
            :src="produit.image"
            :alt="produit.nom"
          />
          <div
            v-else
            class="product-image__placeholder"
          >
            <AppIcon icon="ri:image-line" />
          </div>
        </div>

        <!-- Infos -->
        <div class="product-info">
          <div class="product-info__title">
            <h1>{{ produit.nom }}</h1>
            <ElTag
              :type="stockStatus.tag"
              effect="dark"
              round
            >
              <AppIcon
                :icon="stockStatus.icon"
                style="margin-right: 4px"
              />
              {{ stockStatus.label }}
            </ElTag>
          </div>

          <div class="product-info__meta">
            <span v-if="produit.reference">
              <strong>Réf.</strong>
              <code>{{ produit.reference }}</code>
            </span>
            <span v-if="produit.categorie">
              <strong>Catégorie</strong>
              {{ produit.categorie.nom }}
            </span>
            <span v-if="produit.seuil_alerte">
              <strong>Seuil</strong>
              {{ produit.seuil_alerte }}
            </span>
          </div>

          <p
            v-if="produit.description"
            class="product-info__desc"
          >
            {{ produit.description }}
          </p>

          <!-- Prix -->
          <div class="product-prices">
            <div class="price-tag">
              <span>Achat</span>
              <strong>{{ formatPrice(produit.prix_achat) }}</strong>
            </div>
            <div class="price-tag price-tag--primary">
              <span>Vente détail</span>
              <strong>{{ formatPrice(produit.prix_vente_detail) }}</strong>
            </div>
            <div class="price-tag price-tag--info">
              <span>Vente gros</span>
              <strong>{{ formatPrice(produit.prix_vente_gros) }}</strong>
            </div>
          </div>
        </div>
      </div>
    </ElCard>

    <!-- ============================================================
         KPI / STOCK
         ============================================================ -->
    <ElRow
      :gutter="12"
      class="kpi-row"
    >
      <ElCol
        :xs="12"
        :sm="6"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Quantité en stock"
            :value="stock.quantite"
            :value-style="stock.epuise ? 'color:#f56c6c' : stock.est_faible ? 'color:#e6a23c' : 'color:#67c23a'"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="6"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Total entrées"
            :value="kpis.total_entrees"
            value-style="color:#67c23a"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="6"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Total sorties"
            :value="kpis.total_sorties"
            value-style="color:#f56c6c"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="6"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <div class="kpi-custom">
            <span class="kpi-custom__label">Valeur stock (détail)</span>
            <strong class="kpi-custom__value">{{ formatPrice(stock.valeur_detail) }}</strong>
          </div>
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- ============================================================
         DERNIER MOUVEMENT
         ============================================================ -->
    <ElCard
      v-if="kpis.dernier_mouvement"
      shadow="never"
      class="last-move-card"
    >
      <div class="last-move">
        <div
          class="last-move__icon"
          :class="`is-${kpis.dernier_mouvement.est_entree ? 'success' : 'danger'}`"
        >
          <AppIcon :icon="kpis.dernier_mouvement.est_entree ? 'ri:arrow-down-line' : 'ri:arrow-up-line'" />
        </div>
        <div class="last-move__text">
          <span>Dernier mouvement</span>
          <strong>
            {{ typeMeta(kpis.dernier_mouvement.type).label }}
            · {{ kpis.dernier_mouvement.est_entree ? '+' : '-' }}{{ kpis.dernier_mouvement.quantite }}
          </strong>
        </div>
        <span class="last-move__date">{{ formatDateTime(kpis.dernier_mouvement.created_at) }}</span>
      </div>
    </ElCard>

    <!-- ============================================================
         HISTORIQUE DES MOUVEMENTS
         ============================================================ -->
    <ElCard
      shadow="never"
      class="data-table-card"
    >
      <template #header>
        <div class="card-header">
          <div class="card-header__title">
            <h2>Historique des mouvements</h2>
            <span class="card-header__count">{{ mouvements.total }} mouvement(s)</span>
          </div>
        </div>
      </template>

      <!-- Filtres -->
      <div class="filters">
        <ElSelect
          v-model="type"
          placeholder="Type"
          clearable
          class="filter-type"
          @change="handleFilterChange"
        >
          <ElOption
            v-for="(meta, key) in TYPES_MOUVEMENT"
            :key="key"
            :label="meta.label"
            :value="key"
          />
        </ElSelect>

        <ElDatePicker
          v-model="dateDebut"
          type="date"
          placeholder="Date début"
          value-format="YYYY-MM-DD"
          format="DD/MM/YYYY"
          class="filter-date"
          @change="applyFilters"
        />
        <ElDatePicker
          v-model="dateFin"
          type="date"
          placeholder="Date fin"
          value-format="YYYY-MM-DD"
          format="DD/MM/YYYY"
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

      <!-- Tableau desktop -->
      <div
        v-if="!isMobile"
        class="table-wrapper"
      >
        <ElTable
          v-loading="loading"
          :data="mouvements.data"
          stripe
          header-cell-class-name="table-header"
        >
          <template #empty>
            <ElEmpty
              description="Aucun mouvement trouvé"
              :image-size="80"
            />
          </template>

          <ElTableColumn
            label="Date"
            min-width="150"
          >
            <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
          </ElTableColumn>

          <ElTableColumn
            label="Type"
            min-width="130"
          >
            <template #default="{ row }">
              <ElTag
                :type="typeMeta(row.type).tag"
                effect="light"
                round
              >
                <AppIcon
                  :icon="typeMeta(row.type).icon"
                  style="margin-right: 4px"
                />
                {{ typeMeta(row.type).label }}
              </ElTag>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Quantité"
            min-width="120"
            align="right"
          >
            <template #default="{ row }">
              <strong :style="{ color: row.est_entree ? '#67c23a' : '#f56c6c' }"> {{ row.est_entree ? '+' : '-' }}{{ row.quantite }} </strong>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Avant → Après"
            min-width="140"
            align="center"
          >
            <template #default="{ row }">
              <span class="qty-evolution">
                {{ row.quantite_avant }}
                <AppIcon icon="ri:arrow-right-line" />
                <strong>{{ row.quantite_apres }}</strong>
              </span>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Motif"
            min-width="180"
          >
            <template #default="{ row }">
              <span class="muted">{{ row.motif || row.source_libelle || '—' }}</span>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Source"
            min-width="150"
          >
            <template #default="{ row }">
              <a
                v-if="row.source_url"
                :href="row.source_url"
                class="source-link"
              >
                {{ row.source_reference || row.source_libelle }}
              </a>
              <span
                v-else
                class="muted"
              >
                {{ row.source_reference || row.source_libelle || '—' }}
              </span>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Par"
            min-width="120"
          >
            <template #default="{ row }">{{ row.user?.name || '—' }}</template>
          </ElTableColumn>
        </ElTable>
      </div>

      <!-- Mobile -->
      <div
        v-else
        v-loading="loading"
        class="mobile-list"
      >
        <ElEmpty
          v-if="!mouvements.data.length"
          description="Aucun mouvement trouvé"
          :image-size="80"
        />

        <div
          v-for="row in mouvements.data"
          :key="row.id"
          class="mobile-item"
        >
          <div class="mobile-item__header">
            <ElTag
              :type="typeMeta(row.type).tag"
              effect="light"
              round
            >
              {{ typeMeta(row.type).label }}
            </ElTag>
            <strong :style="{ color: row.est_entree ? '#67c23a' : '#f56c6c' }"> {{ row.est_entree ? '+' : '-' }}{{ row.quantite }} </strong>
          </div>
          <div class="mobile-item__meta">
            <span>{{ formatDateTime(row.created_at) }}</span>
            <span>Par : {{ row.user?.name || '—' }}</span>
          </div>
          <div class="mobile-item__meta">
            <span class="muted">{{ row.motif || row.source_libelle || '—' }}</span>
            <span class="qty-evolution">{{ row.quantite_avant }} → {{ row.quantite_apres }}</span>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="pagination-container">
        <ElPagination
          background
          :size="isMobile ? 'small' : 'default'"
          :layout="paginationLayout"
          :total="mouvements.total"
          :page-size="perPage"
          :current-page="mouvements.current_page"
          :page-sizes="[10, 25, 50, 100]"
          @current-change="handleCurrentChange"
          @size-change="handleSizeChange"
        />
      </div>
    </ElCard>
  </div>
</template>

<style scoped>
/* ==============================================================
   LAYOUT
   ============================================================== */
.produit-show {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* ==============================================================
   BREADCRUMB
   ============================================================== */
.breadcrumb {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
}
.breadcrumb__back {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--el-color-primary);
  text-decoration: none;
}
.breadcrumb__back:hover {
  text-decoration: underline;
}
.breadcrumb__sep {
  color: var(--el-text-color-placeholder);
}
.breadcrumb__current {
  color: var(--el-text-color-primary);
  font-weight: 500;
}

/* ==============================================================
   CARTE PRODUIT
   ============================================================== */
.product-card {
  border-radius: 12px;
}
.product-header {
  display: flex;
  gap: 20px;
  align-items: flex-start;
  flex-wrap: wrap;
}
.product-image {
  flex: 0 0 140px;
  width: 140px;
  height: 140px;
  border-radius: 12px;
  overflow: hidden;
  background: var(--el-fill-color-lighter);
  border: 1px solid var(--el-border-color-lighter);
  display: flex;
  align-items: center;
  justify-content: center;
}
.product-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.product-image__placeholder {
  font-size: 48px;
  color: var(--el-text-color-placeholder);
}

.product-info {
  flex: 1 1 300px;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.product-info__title {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.product-info__title h1 {
  margin: 0;
  font-size: 22px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.product-info__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}
.product-info__meta strong {
  color: var(--el-text-color-regular);
  margin-right: 4px;
}
.product-info__meta code {
  background: var(--el-fill-color);
  padding: 1px 6px;
  border-radius: 4px;
  font-size: 12px;
}
.product-info__desc {
  margin: 0;
  font-size: 14px;
  color: var(--el-text-color-regular);
  line-height: 1.5;
}

.product-prices {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}
.price-tag {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 8px 14px;
  border-radius: 8px;
  background: var(--el-fill-color-lighter);
  border: 1px solid var(--el-border-color-lighter);
  min-width: 120px;
}
.price-tag span {
  font-size: 11px;
  text-transform: uppercase;
  color: var(--el-text-color-secondary);
}
.price-tag strong {
  font-size: 15px;
  color: var(--el-text-color-primary);
}
.price-tag--primary {
  background: var(--el-color-primary-light-9);
  border-color: var(--el-color-primary-light-7);
}
.price-tag--info {
  background: var(--el-color-info-light-9);
  border-color: var(--el-color-info-light-7);
}

/* ==============================================================
   KPI
   ============================================================== */
.kpi-row {
  margin-bottom: 4px;
}
.kpi-card {
  border-radius: 10px;
  height: 100%;
}
.kpi-custom {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.kpi-custom__label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.kpi-custom__value {
  font-size: 20px;
  color: var(--el-color-primary);
  font-variant-numeric: tabular-nums;
}

/* ==============================================================
   DERNIER MOUVEMENT
   ============================================================== */
.last-move-card {
  border-radius: 10px;
}
.last-move {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.last-move__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: 10px;
  font-size: 20px;
}
.last-move__icon.is-success {
  background: var(--el-color-success-light-9);
  color: var(--el-color-success);
}
.last-move__icon.is-danger {
  background: var(--el-color-danger-light-9);
  color: var(--el-color-danger);
}
.last-move__text {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
}
.last-move__text span {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.last-move__date {
  margin-left: auto;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

/* ==============================================================
   TABLE / CARTE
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
.filter-type {
  width: 180px;
}
.filter-date {
  width: 150px;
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
  min-width: 900px;
  --el-table-header-bg-color: var(--el-fill-color-light);
}
.table-wrapper :deep(.table-header) {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.qty-evolution {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-variant-numeric: tabular-nums;
  color: var(--el-text-color-secondary);
}
.qty-evolution strong {
  color: var(--el-text-color-primary);
}
.muted {
  color: var(--el-text-color-placeholder);
}
.source-link {
  color: var(--el-color-primary);
  text-decoration: none;
}
.source-link:hover {
  text-decoration: underline;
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
  padding: 12px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 10px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.mobile-item__header,
.mobile-item__meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
  font-size: 13px;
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
  .product-image {
    flex: 0 0 100px;
    width: 100px;
    height: 100px;
  }
  .product-info__title h1 {
    font-size: 18px;
  }
  .last-move__date {
    margin-left: 0;
  }
  .filters {
    flex-direction: column;
    align-items: stretch;
  }
  .filters .filter-type,
  .filters .filter-date,
  .filters .filter-reset {
    width: 100%;
  }
  .pagination-container {
    justify-content: center;
  }
}
</style>
