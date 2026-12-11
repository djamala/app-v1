<script setup>
import { Head, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
  totaux: { type: Object, default: () => ({}) },
  topClients: { type: Array, default: () => [] },
  parType: { type: Array, default: () => [] },
  topDebiteurs: { type: Array, default: () => [] },
  balanceAgee: { type: Object, default: () => ({}) },
  remboursements: { type: Object, default: () => ({}) },
  evolutionDette: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) }
})

const dateDebut = ref(props.filters.date_debut)
const dateFin = ref(props.filters.date_fin)

const applyFilters = () => {
  router.get(
    route('rapports.clients'),
    {
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined
    },
    { preserveState: true, preserveScroll: true }
  )
}

const formatPrice = (v) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(Number(v || 0))

// Top clients
const topClientsSeries = computed(() => [{ name: "Chiffre d'affaires", data: props.topClients.map((c) => c.ca) }])
const topClientsOptions = computed(() => ({
  chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#409eff'],
  plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
  dataLabels: { enabled: false },
  xaxis: { categories: props.topClients.map((c) => c.nom), labels: { style: { fontSize: '11px' } } },
  tooltip: { y: { formatter: (v) => formatPrice(v) } }
}))

// Répartition type
const typeSeries = computed(() => props.parType.map((t) => t.ca))
const typeOptions = computed(() => ({
  chart: { type: 'donut', height: 280, fontFamily: 'inherit' },
  labels: props.parType.map((t) => (t.type === 'gros' ? 'Grossistes' : 'Détail')),
  colors: ['#409eff', '#e6a23c'],
  legend: { position: 'bottom' },
  tooltip: { y: { formatter: (v) => formatPrice(v) } }
}))

// Balance âgée
const balanceSeries = computed(() => [props.balanceAgee['0-30'] || 0, props.balanceAgee['31-60'] || 0, props.balanceAgee['61-90'] || 0, props.balanceAgee['+90'] || 0])
const balanceOptions = computed(() => ({
  chart: { type: 'bar', height: 280, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#67c23a', '#e6a23c', '#f56c6c', '#c45656'],
  plotOptions: { bar: { columnWidth: '55%', borderRadius: 6 } },
  dataLabels: { enabled: false },
  xaxis: { categories: ['0-30 j', '31-60 j', '61-90 j', '+90 j'] },
  yaxis: { labels: { formatter: (v) => formatPrice(v) } },
  tooltip: { y: { formatter: (v) => formatPrice(v) } }
}))

// Évolution dettes
const evolutionSeries = computed(() => [
  { name: 'Crédits accordés', data: props.evolutionDette.map((e) => e.credits) },
  { name: 'Remboursements', data: props.evolutionDette.map((e) => e.remboursements) }
])
const evolutionOptions = computed(() => ({
  chart: { type: 'line', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#f56c6c', '#67c23a'],
  dataLabels: { enabled: false },
  stroke: { curve: 'smooth', width: 2 },
  xaxis: { categories: props.evolutionDette.map((e) => e.jour), labels: { rotate: -45, style: { fontSize: '11px' } } },
  yaxis: { labels: { formatter: (v) => formatPrice(v) } },
  tooltip: { y: { formatter: (v) => formatPrice(v) } },
  legend: { position: 'top' }
}))
</script>

<template layout="AuthenticatedLayout">
  <Head title="Rapport clients" />

  <div style="padding: 16px">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px">
      <h2 style="margin: 0; font-size: 20px">👥 Rapport clients</h2>
      <div style="display: flex; gap: 8px">
        <ElDatePicker
          v-model="dateDebut"
          type="date"
          placeholder="Date début"
          value-format="YYYY-MM-DD"
          format="DD/MM/YYYY"
          style="width: 150px"
          @change="applyFilters"
        />
        <ElDatePicker
          v-model="dateFin"
          type="date"
          placeholder="Date fin"
          value-format="YYYY-MM-DD"
          format="DD/MM/YYYY"
          style="width: 150px"
          @change="applyFilters"
        />
      </div>
    </div>

    <!-- KPI -->
    <ElRow
      :gutter="12"
      style="margin-bottom: 16px"
    >
      <ElCol
        :xs="12"
        :sm="8"
        :md="6"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Total clients"
            :value="totaux.nb_clients || 0"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
        :md="6"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Clients actifs"
            :value="totaux.nb_clients_actifs || 0"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
        :md="6"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Débiteurs"
            :value="totaux.nb_debiteurs || 0"
            value-style="color:#f56c6c"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
        :md="6"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Total dettes"
            :value="formatPrice(totaux.total_dette)"
            value-style="color:#f56c6c"
          />
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- Top clients + Type -->
    <ElRow
      :gutter="16"
      style="margin-bottom: 16px"
    >
      <ElCol
        :xs="24"
        :md="16"
      >
        <ElCard shadow="never">
          <template #header><strong>Top 10 clients (CA)</strong></template>
          <apexchart
            v-if="topClients.length"
            type="bar"
            height="320"
            :options="topClientsOptions"
            :series="topClientsSeries"
          />
          <ElEmpty
            v-else
            description="Aucune vente sur la période"
            :image-size="80"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="24"
        :md="8"
      >
        <ElCard shadow="never">
          <template #header><strong>Répartition par type</strong></template>
          <apexchart
            v-if="parType.length"
            type="donut"
            height="280"
            :options="typeOptions"
            :series="typeSeries"
          />
          <ElEmpty
            v-else
            description="Aucune donnée"
            :image-size="80"
          />
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- Balance âgée -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header>
        <div style="display: flex; justify-content: space-between; align-items: center">
          <strong>Balance âgée des créances</strong>
          <span style="font-size: 13px; color: var(--el-text-color-secondary)"> Remboursements période : {{ formatPrice(remboursements.total) }} ({{ remboursements.nb }}) </span>
        </div>
      </template>
      <apexchart
        type="bar"
        height="280"
        :options="balanceOptions"
        :series="[{ name: 'Montant dû', data: balanceSeries }]"
      />
    </ElCard>

    <!-- Top débiteurs -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header><strong>Top 10 débiteurs</strong></template>
      <ElEmpty
        v-if="!topDebiteurs.length"
        description="Aucun débiteur 🎉"
        :image-size="80"
      />
      <ElTable
        v-else
        :data="topDebiteurs"
        stripe
      >
        <ElTableColumn
          prop="nom"
          label="Client"
          min-width="180"
        />
        <ElTableColumn
          prop="telephone"
          label="Téléphone"
          min-width="130"
        >
          <template #default="{ row }">{{ row.telephone || '—' }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="Type"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="row.type_client === 'gros' ? 'warning' : 'info'"
              size="small"
              round
            >
              {{ row.type_client === 'gros' ? 'Gros' : 'Détail' }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="Dette"
          min-width="140"
          align="right"
        >
          <template #default="{ row }">
            <strong style="color: #f56c6c">{{ formatPrice(row.dette) }}</strong>
          </template>
        </ElTableColumn>
      </ElTable>
    </ElCard>

    <!-- Évolution dettes -->
    <ElCard shadow="never">
      <template #header><strong>Évolution crédits / remboursements</strong></template>
      <apexchart
        v-if="evolutionDette.length"
        type="line"
        height="300"
        :options="evolutionOptions"
        :series="evolutionSeries"
      />
      <ElEmpty
        v-else
        description="Aucune transaction sur la période"
        :image-size="80"
      />
    </ElCard>
  </div>
</template>
