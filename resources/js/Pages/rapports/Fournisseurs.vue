<script setup>
import { router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
  synthese: { type: Object, required: true },
  topDus: { type: Array, default: () => [] },
  evolutionMensuelle: { type: Array, default: () => [] },
  parFournisseur: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) }
})

const dateDebut = ref(props.filters?.date_debut || '')
const dateFin = ref(props.filters?.date_fin || '')

const applyFilters = () => {
  router.get(
    route('rapports.fournisseurs'),
    {
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined
    },
    { preserveState: true, preserveScroll: true, replace: true }
  )
}

const handlePageChange = (newPage) => {
  router.get(
    route('rapports.fournisseurs'),
    {
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined,
      page: newPage
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ['parFournisseur']
    }
  )
}

const handleSizeChange = (size) => {
  router.get(
    route('rapports.fournisseurs'),
    {
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined,
      per_page: size,
      page: 1
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ['parFournisseur']
    }
  )
}

const formatPrice = (v) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(v || 0))

const formatMonth = (m) => {
  if (!m) return '-'
  const [y, mo] = m.split('-')
  return new Intl.DateTimeFormat('fr-FR', {
    month: 'short',
    year: '2-digit'
  }).format(new Date(Number(y), Number(mo) - 1, 1))
}

const hasDettes = computed(() => Number(props.synthese.total_du) > 0)
</script>

<template layout="AuthenticatedLayout">
  <Head title="Rapport fournisseurs" />

  <div class="rapport">
    <!-- EN-TÊTE -->
    <div class="rapport__header">
      <h1>Rapport fournisseurs</h1>
      <div class="rapport__filters">
        <ElDatePicker
          v-model="dateDebut"
          type="date"
          placeholder="Date début"
          value-format="YYYY-MM-DD"
        />
        <ElDatePicker
          v-model="dateFin"
          type="date"
          placeholder="Date fin"
          value-format="YYYY-MM-DD"
        />
        <ElButton
          type="primary"
          @click="applyFilters"
        >
          Appliquer
        </ElButton>
      </div>
    </div>

    <!-- SYNTHÈSE -->
    <div class="synthese">
      <ElCard shadow="never">
        <div class="synthese__item">
          <span class="synthese__label">Total facturé (période)</span>
          <span class="synthese__value">{{ formatPrice(synthese.total_facture) }}</span>
        </div>
      </ElCard>
      <ElCard shadow="never">
        <div class="synthese__item">
          <span class="synthese__label">Total payé (période)</span>
          <span class="synthese__value">{{ formatPrice(synthese.total_paye) }}</span>
        </div>
      </ElCard>
      <ElCard
        shadow="never"
        :class="{ 'is-danger': hasDettes }"
      >
        <div class="synthese__item">
          <span class="synthese__label">Dû actuel (toutes périodes)</span>
          <span
            class="synthese__value"
            :class="{ 'is-danger': hasDettes }"
          >
            {{ formatPrice(synthese.total_du) }}
          </span>
        </div>
      </ElCard>
      <ElCard shadow="never">
        <div class="synthese__item">
          <span class="synthese__label">Fournisseurs actifs</span>
          <span class="synthese__value">{{ synthese.nb_fournisseurs }}</span>
        </div>
      </ElCard>
    </div>

    <!-- TOP 10 -->
    <ElCard
      shadow="never"
      class="bloc"
    >
      <template #header><h2>Top 10 fournisseurs par dû</h2></template>
      <ElTable
        :data="topDus"
        stripe
      >
        <ElTableColumn
          prop="nom"
          label="Fournisseur"
        />
        <ElTableColumn
          prop="nb_factures"
          label="Factures"
          width="120"
          align="center"
        />
        <ElTableColumn
          label="Solde dû"
          align="right"
        >
          <template #default="{ row }">
            <ElTag
              type="danger"
              effect="light"
              round
            >
              {{ formatPrice(row.solde_du) }}
            </ElTag>
          </template>
        </ElTableColumn>
      </ElTable>
    </ElCard>

    <!-- ÉVOLUTION MENSUELLE -->
    <ElCard
      shadow="never"
      class="bloc"
    >
      <template #header><h2>Évolution mensuelle</h2></template>
      <ElTable
        :data="evolutionMensuelle"
        stripe
      >
        <ElTableColumn label="Mois">
          <template #default="{ row }">{{ formatMonth(row.mois) }}</template>
        </ElTableColumn>
        <ElTableColumn
          prop="nb_factures"
          label="Factures"
          width="120"
          align="center"
        />
        <ElTableColumn
          label="Facturé"
          align="right"
        >
          <template #default="{ row }">{{ formatPrice(row.facture) }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="Payé"
          align="right"
        >
          <template #default="{ row }">{{ formatPrice(row.paye) }}</template>
        </ElTableColumn>
      </ElTable>
    </ElCard>

    <!-- DÉTAIL PAR FOURNISSEUR -->
    <ElCard
      shadow="never"
      class="bloc"
    >
      <template #header><h2>Détail par fournisseur</h2></template>
      <ElTable
        :data="parFournisseur.data"
        stripe
      >
        <ElTableColumn
          prop="nom"
          label="Fournisseur"
        />
        <ElTableColumn
          prop="telephone"
          label="Téléphone"
        />
        <ElTableColumn
          label="Facturé (période)"
          align="right"
        >
          <template #default="{ row }">{{ formatPrice(row.facture_periode) }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="Payé (période)"
          align="right"
        >
          <template #default="{ row }">{{ formatPrice(row.paye_periode) }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="Solde dû"
          align="right"
        >
          <template #default="{ row }">
            <ElTag
              :type="row.solde_du > 0 ? 'danger' : 'success'"
              round
            >
              {{ row.solde_du > 0 ? formatPrice(row.solde_du) : 'À jour' }}
            </ElTag>
          </template>
        </ElTableColumn>
      </ElTable>
      <div class="pagination">
        <ElPagination
          background
          layout="total, sizes, prev, pager, next"
          :total="parFournisseur.total"
          :current-page="parFournisseur.current_page"
          :page-size="parFournisseur.per_page ?? 25"
          :page-sizes="[10, 25, 50, 100]"
          @current-change="handlePageChange"
          @size-change="handleSizeChange"
        />
      </div>
    </ElCard>
  </div>
</template>

<style scoped>
.rapport {
  padding: 20px;
}

.rapport__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  gap: 12px;
  flex-wrap: wrap;
}

.rapport__header h1 {
  margin: 0;
  font-size: 22px;
}

.rapport__filters {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.synthese {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 12px;
  margin-bottom: 20px;
}

.synthese__item {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.synthese__label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
}

.synthese__value {
  font-size: 22px;
  font-weight: 600;
}

.synthese__value.is-danger,
.is-danger .synthese__value {
  color: var(--el-color-danger);
}

.bloc {
  margin-bottom: 20px;
}

.bloc h2 {
  margin: 0;
  font-size: 16px;
}

.pagination {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
}

/* Responsive */
@media (max-width: 767px) {
  .rapport {
    padding: 12px;
  }

  .rapport__header {
    flex-direction: column;
    align-items: stretch;
  }

  .rapport__filters {
    flex-direction: column;
  }

  .rapport__filters > * {
    width: 100%;
  }

  .synthese {
    grid-template-columns: 1fr;
  }

  .pagination {
    justify-content: center;
  }
}
</style>
