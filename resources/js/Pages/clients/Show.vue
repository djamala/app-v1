<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import debounce from 'lodash/debounce'
import { computed, ref } from 'vue'

const props = defineProps({
  client: { type: Object, required: true },
  kpis: { type: Object, required: true },
  credits: { type: Object, required: true },
  // eslint-disable-next-line vue/prop-name-casing
  ventes_impayees: { type: Array, default: () => [] },
  // eslint-disable-next-line vue/prop-name-casing
  ventes_recentes: { type: Array, default: () => [] },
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
   VISITE INERTIA (filtres + pagination)
   ============================================================== */
const visit = (extra = {}) => {
  router.get(
    route('clients.show', props.client.id),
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
      only: ['credits', 'filters', 'kpis'],
      onStart: () => (loading.value = true),
      onFinish: () => (loading.value = false)
    }
  )
}

const handleFilterChange = debounce(() => visit({ credits_page: 1 }), 250)
const applyFilters = () => visit({ credits_page: 1 })

const resetFilters = () => {
  type.value = ''
  dateDebut.value = null
  dateFin.value = null
  visit({ credits_page: 1 })
}

const handleCurrentChange = (page) => visit({ credits_page: page })

const handleSizeChange = (size) => {
  perPage.value = size
  visit({ credits_page: 1 })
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

/* ==============================================================
   LIBELLÉS DES TYPES DE TRANSACTION
   ============================================================== */
const TYPES_TRANSACTION = {
  achat_credit: { label: 'Achat à crédit', tag: 'danger', icon: 'ri:shopping-cart-line' },
  remboursement: { label: 'Remboursement', tag: 'success', icon: 'ri:money-dollar-circle-line' },
  ajustement: { label: 'Ajustement', tag: 'info', icon: 'ri:equalizer-line' }
}

const typeMeta = (t) => TYPES_TRANSACTION[t] ?? { label: t, tag: 'info', icon: 'ri:question-line' }

/* ==============================================================
   STATUT DU SOLDE
   ============================================================== */
const soldeStatus = computed(() => {
  if (props.client.est_debiteur) {
    return { label: 'Débiteur', tag: 'danger', icon: 'ri:arrow-down-line' }
  }
  if (props.client.est_crediteur) {
    return { label: 'Créditeur', tag: 'success', icon: 'ri:arrow-up-line' }
  }
  return { label: 'À jour', tag: 'info', icon: 'ri:checkbox-circle-line' }
})

/* ==============================================================
   RESPONSIVE
   ============================================================== */
const width = ref(typeof window !== 'undefined' ? window.innerWidth : 1200)
const isMobile = computed(() => width.value < 768)
if (typeof window !== 'undefined') {
  window.addEventListener('resize', () => (width.value = window.innerWidth))
}

const paginationLayout = computed(() => (isMobile.value ? 'prev, pager, next' : 'total, sizes, prev, pager, next, jumper'))
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Client — ${client.nom}`" />

  <div class="client-show">
    <!-- ============================================================
         FIL D'ARIANE
         ============================================================ -->
    <div class="breadcrumb">
      <Link
        :href="route('clients.index')"
        class="breadcrumb__back"
      >
        <AppIcon icon="ri:arrow-left-line" />
        Clients
      </Link>
      <span class="breadcrumb__sep">/</span>
      <span class="breadcrumb__current">{{ client.nom }}</span>
    </div>

    <!-- ============================================================
         CARTE CLIENT
         ============================================================ -->
    <ElCard
      shadow="never"
      class="client-card"
    >
      <div class="client-header">
        <div class="client-avatar">
          <AppIcon icon="ri:user-line" />
        </div>

        <div class="client-info">
          <div class="client-info__title">
            <h1>{{ client.nom }}</h1>
            <ElTag
              :type="soldeStatus.tag"
              effect="dark"
              round
            >
              <AppIcon
                :icon="soldeStatus.icon"
                style="margin-right: 4px"
              />
              {{ soldeStatus.label }}
            </ElTag>
          </div>

          <div class="client-info__meta">
            <span v-if="client.telephone">
              <AppIcon icon="ri:phone-line" />
              {{ client.telephone }}
            </span>
            <span v-if="client.email">
              <AppIcon icon="ri:mail-line" />
              {{ client.email }}
            </span>
            <span v-if="client.adresse">
              <AppIcon icon="ri:map-pin-line" />
              {{ client.adresse }}
            </span>
            <span v-if="client.type_client">
              <AppIcon icon="ri:price-tag-3-line" />
              {{ client.type_client }}
            </span>
          </div>

          <p
            v-if="client.notes"
            class="client-info__desc"
          >
            {{ client.notes }}
          </p>
        </div>

        <div class="client-balance">
          <span class="client-balance__label">Solde actuel</span>
          <strong
            class="client-balance__value"
            :class="{
              'is-debiteur': client.est_debiteur,
              'is-crediteur': client.est_crediteur
            }"
          >
            {{ formatPrice(Math.abs(client.solde_actuel)) }}
          </strong>
        </div>
      </div>
    </ElCard>

    <!-- ============================================================
         KPI
         ============================================================ -->
    <ElRow
      :gutter="12"
      class="kpi-row"
    >
      <ElCol
        :xs="12"
        :sm="6"
        :md="4"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Total crédit"
            :value="formatPrice(kpis.total_credit)"
            value-style="color:#f56c6c"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="6"
        :md="4"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Total remboursé"
            :value="formatPrice(kpis.total_rembourse)"
            value-style="color:#67c23a"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="6"
        :md="4"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Ventes"
            :value="kpis.nb_ventes"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="6"
        :md="4"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="Impayées"
            :value="kpis.nb_impayees"
            value-style="color:#e6a23c"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="6"
        :md="4"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <ElStatistic
            title="CA total"
            :value="formatPrice(kpis.ca_total)"
            value-style="color:#409eff"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="6"
        :md="4"
      >
        <ElCard
          shadow="never"
          class="kpi-card"
        >
          <div class="kpi-custom">
            <span class="kpi-custom__label">Dernière transaction</span>
            <strong
              v-if="kpis.derniere_transaction"
              class="kpi-custom__value"
            >
              {{ formatPrice(Math.abs(kpis.derniere_transaction.montant)) }}
            </strong>
            <span
              v-else
              class="muted"
              >Aucune</span
            >
          </div>
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- ============================================================
         VENTES IMPAYÉES
         ============================================================ -->
    <ElCard
      v-if="ventes_impayees.length"
      shadow="never"
      class="impayees-card"
    >
      <template #header>
        <div class="card-header">
          <div class="card-header__title">
            <h2>Ventes à recouvrer</h2>
            <ElTag
              type="warning"
              effect="light"
              round
            >
              {{ ventes_impayees.length }} vente(s)
            </ElTag>
          </div>
        </div>
      </template>

      <div class="impayees-list">
        <div
          v-for="v in ventes_impayees"
          :key="v.id"
          class="impayee-item"
        >
          <div class="impayee-item__info">
            <Link
              :href="route('ventes.show', v.id)"
              class="impayee-item__ref"
            >
              #{{ v.numero_recu }}
            </Link>
            <span class="impayee-item__date">{{ formatDateTime(v.created_at) }}</span>
          </div>
          <div class="impayee-item__amounts">
            <span
              >Total : <strong>{{ formatPrice(v.total) }}</strong></span
            >
            <span>Payé : {{ formatPrice(v.montant_paye) }}</span>
            <strong class="impayee-item__reste"> Reste : {{ formatPrice(v.reste_a_payer) }} </strong>
          </div>
        </div>
      </div>
    </ElCard>

    <!-- ============================================================
         HISTORIQUE DES CRÉDITS
         ============================================================ -->
    <ElCard
      shadow="never"
      class="data-table-card"
    >
      <template #header>
        <div class="card-header">
          <div class="card-header__title">
            <h2>Historique des crédits</h2>
            <span class="card-header__count">{{ credits.total }} transaction(s)</span>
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
            v-for="(meta, key) in TYPES_TRANSACTION"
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
          :data="credits.data"
          stripe
          header-cell-class-name="table-header"
        >
          <template #empty>
            <ElEmpty
              description="Aucune transaction"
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
            min-width="150"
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
            label="Montant"
            min-width="130"
            align="right"
          >
            <template #default="{ row }">
              <strong :style="{ color: row.montant >= 0 ? '#f56c6c' : '#67c23a' }"> {{ row.montant >= 0 ? '+' : '−' }} {{ formatPrice(Math.abs(row.montant)) }} </strong>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Moyen"
            min-width="130"
          >
            <template #default="{ row }">
              <span
                v-if="row.moyen_paiement"
                class="moyen-cell"
              >
                <AppIcon :icon="row.moyen_paiement.icone || 'ri:wallet-3-line'" />
                {{ row.moyen_paiement.nom }}
              </span>
              <span
                v-else
                class="muted"
                >—</span
              >
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Vente"
            min-width="120"
            align="center"
          >
            <template #default="{ row }">
              <Link
                v-if="row.vente"
                :href="route('ventes.show', row.vente.id)"
                class="source-link"
              >
                #{{ row.vente.numero_recu }}
              </Link>
              <span
                v-else
                class="muted"
                >—</span
              >
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Note"
            min-width="200"
          >
            <template #default="{ row }">
              <span class="muted">{{ row.note || '—' }}</span>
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
          v-if="!credits.data.length"
          description="Aucune transaction"
          :image-size="80"
        />

        <div
          v-for="row in credits.data"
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
            <strong :style="{ color: row.montant >= 0 ? '#f56c6c' : '#67c23a' }"> {{ row.montant >= 0 ? '+' : '−' }} {{ formatPrice(Math.abs(row.montant)) }} </strong>
          </div>
          <div class="mobile-item__meta">
            <span>{{ formatDateTime(row.created_at) }}</span>
            <span v-if="row.moyen_paiement">
              <AppIcon :icon="row.moyen_paiement.icone || 'ri:wallet-3-line'" />
              {{ row.moyen_paiement.nom }}
            </span>
          </div>
          <div class="mobile-item__meta">
            <Link
              v-if="row.vente"
              :href="route('ventes.show', row.vente.id)"
              class="source-link"
            >
              #{{ row.vente.numero_recu }}
            </Link>
            <span class="muted">{{ row.note || '—' }}</span>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="pagination-container">
        <ElPagination
          background
          :size="isMobile ? 'small' : 'default'"
          :layout="paginationLayout"
          :total="credits.total"
          :page-size="perPage"
          :current-page="credits.current_page"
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
.client-show {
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
   CARTE CLIENT
   ============================================================== */
.client-card {
  border-radius: 12px;
}
.client-header {
  display: flex;
  gap: 20px;
  align-items: flex-start;
  flex-wrap: wrap;
}
.client-avatar {
  flex: 0 0 80px;
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 36px;
}
.client-info {
  flex: 1 1 300px;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.client-info__title {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.client-info__title h1 {
  margin: 0;
  font-size: 22px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.client-info__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}
.client-info__meta span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.client-info__desc {
  margin: 0;
  font-size: 14px;
  color: var(--el-text-color-regular);
  line-height: 1.5;
}

.client-balance {
  flex: 0 0 auto;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
  padding: 12px 18px;
  border-radius: 10px;
  background: var(--el-fill-color-lighter);
  border: 1px solid var(--el-border-color-lighter);
}
.client-balance__label {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  color: var(--el-text-color-secondary);
}
.client-balance__value {
  font-size: 22px;
  font-variant-numeric: tabular-nums;
}
.client-balance__value.is-debiteur {
  color: var(--el-color-danger);
}
.client-balance__value.is-crediteur {
  color: var(--el-color-success);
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
  color: var(--el-text-color-primary);
  font-variant-numeric: tabular-nums;
}

/* ==============================================================
   IMPAYÉES
   ============================================================== */
.impayees-card {
  border-radius: 12px;
}
.impayees-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.impayee-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border-radius: 8px;
  background: var(--el-color-warning-light-9);
  border: 1px solid var(--el-color-warning-light-7);
  flex-wrap: wrap;
}
.impayee-item__info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.impayee-item__ref {
  font-weight: 600;
  color: var(--el-color-primary);
  text-decoration: none;
  font-family: 'JetBrains Mono', monospace;
}
.impayee-item__ref:hover {
  text-decoration: underline;
}
.impayee-item__date {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.impayee-item__amounts {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
  font-size: 13px;
  color: var(--el-text-color-regular);
}
.impayee-item__reste {
  color: var(--el-color-danger);
  font-size: 14px;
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

.moyen-cell {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.muted {
  color: var(--el-text-color-placeholder);
}
.source-link {
  color: var(--el-color-primary);
  text-decoration: none;
  font-family: 'JetBrains Mono', monospace;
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
  .client-avatar {
    flex: 0 0 60px;
    width: 60px;
    height: 60px;
    font-size: 28px;
  }
  .client-info__title h1 {
    font-size: 18px;
  }
  .client-balance {
    flex: 1 1 100%;
    align-items: flex-start;
  }
  .impayee-item {
    flex-direction: column;
    align-items: stretch;
  }
  .impayee-item__amounts {
    align-items: flex-start;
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
