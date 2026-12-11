<script setup>
import ExportButton from '@/Components/ExportButton.vue'
import { Head, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
  totaux: { type: Object, default: () => ({}) },
  evolution: { type: Array, default: () => [] },
  parType: { type: Array, default: () => [] },
  parMode: { type: Array, default: () => [] },
  topProduits: { type: Array, default: () => [] },
  parVendeur: { type: Array, default: () => [] },
  vendeurs: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) }
})

const dateDebut = ref(props.filters.date_debut)
const dateFin = ref(props.filters.date_fin)
const vendeurId = ref(props.filters.vendeur_id || null)
const typeVente = ref(props.filters.type_vente || null)

const applyFilters = () => {
  router.get(
    route('rapports.ventes'),
    {
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined,
      vendeur_id: vendeurId.value || undefined,
      type_vente: typeVente.value || undefined
    },
    { preserveState: true, preserveScroll: true }
  )
}

const formatPrice = (v) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(Number(v || 0))

// ============================================================
// GRAPHIQUE ÉVOLUTION
// ============================================================
const evolutionSeries = computed(() => [{ name: "Chiffre d'affaires", data: props.evolution.map((e) => e.ca) }])
const evolutionOptions = computed(() => ({
  chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#409eff'],
  dataLabels: { enabled: false },
  stroke: { curve: 'smooth', width: 2 },
  fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05 } },
  xaxis: {
    categories: props.evolution.map((e) => e.jour),
    labels: { rotate: -45, style: { fontSize: '11px' } }
  },
  yaxis: { labels: { formatter: (v) => formatPrice(v) } },
  tooltip: { y: { formatter: (v) => formatPrice(v) } },
  grid: { borderColor: '#e5e7eb' }
}))

// ============================================================
// GRAPHIQUE RÉPARTITION TYPE (donut)
// ============================================================
const typeSeries = computed(() => props.parType.map((t) => t.ca))
const typeOptions = computed(() => ({
  chart: { type: 'donut', height: 280, fontFamily: 'inherit' },
  labels: props.parType.map((t) => (t.type === 'gros' ? 'Gros' : 'Détail')),
  colors: ['#409eff', '#e6a23c'],
  legend: { position: 'bottom' },
  tooltip: { y: { formatter: (v) => formatPrice(v) } }
}))

// ============================================================
// GRAPHIQUE MODES DE PAIEMENT (barres)
// ============================================================
const modeSeries = computed(() => [{ name: "Chiffre d'affaires", data: props.parMode.map((m) => m.ca) }])
const modeOptions = computed(() => ({
  chart: { type: 'bar', height: 280, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#67c23a'],
  plotOptions: { bar: { horizontal: false, columnWidth: '50%', borderRadius: 6 } },
  dataLabels: { enabled: false },
  xaxis: { categories: props.parMode.map((m) => m.mode) },
  yaxis: { labels: { formatter: (v) => formatPrice(v) } },
  tooltip: { y: { formatter: (v) => formatPrice(v) } }
}))

// ============================================================
// GRAPHIQUE TOP PRODUITS (barres horizontales)
// ============================================================
const topProduitsSeries = computed(() => [{ name: "Chiffre d'affaires", data: props.topProduits.map((p) => p.ca) }])
const topProduitsOptions = computed(() => ({
  chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#409eff'],
  plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
  dataLabels: { enabled: false },
  xaxis: { categories: props.topProduits.map((p) => p.nom) },
  yaxis: { labels: { style: { fontSize: '11px' } } },
  tooltip: { y: { formatter: (v) => formatPrice(v) } }
}))
</script>

<template layout="AuthenticatedLayout">
  <Head title="Rapport des ventes" />

  <div style="padding: 16px">
    <!-- En-tête -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px">
      <h2 style="margin: 0; font-size: 20px">📈 Rapport des ventes</h2>
      <div style="display: flex; gap: 8px; flex-wrap: wrap">
        <ExportButton
          route-name="rapports.ventes.export"
          :params="{ date_debut: dateDebut, date_fin: dateFin, vendeur_id: vendeurId, type_vente: typeVente }"
          :filename="`rapport-ventes-${dateDebut}_${dateFin}`"
        />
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
        <ElSelect
          v-model="vendeurId"
          placeholder="Vendeur"
          clearable
          style="width: 160px"
          @change="applyFilters"
        >
          <ElOption
            v-for="v in vendeurs"
            :key="v.id"
            :label="v.name"
            :value="v.id"
          />
        </ElSelect>
        <ElSelect
          v-model="typeVente"
          placeholder="Type"
          clearable
          style="width: 130px"
          @change="applyFilters"
        >
          <ElOption
            label="Détail"
            value="detail"
          />
          <ElOption
            label="Gros"
            value="gros"
          />
        </ElSelect>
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
        :md="4"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Ventes"
            :value="totaux.nb_ventes || 0"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
        :md="4"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="CA total"
            :value="formatPrice(totaux.ca_total)"
            value-style="color:#409eff"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
        :md="4"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Encaissé"
            :value="formatPrice(totaux.total_encaisse)"
            value-style="color:#67c23a"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
        :md="4"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Crédit"
            :value="formatPrice(totaux.total_credit)"
            value-style="color:#f56c6c"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="12"
        :sm="8"
        :md="4"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Panier moyen"
            :value="formatPrice(totaux.panier_moyen)"
          />
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- Évolution -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header><strong>Évolution journalière</strong></template>
      <apexchart
        v-if="evolution.length"
        type="area"
        height="300"
        :options="evolutionOptions"
        :series="evolutionSeries"
      />
      <ElEmpty
        v-else
        description="Aucune donnée sur la période"
        :image-size="80"
      />
    </ElCard>

    <!-- Répartition type + mode -->
    <ElRow
      :gutter="16"
      style="margin-bottom: 16px"
    >
      <ElCol
        :xs="24"
        :md="12"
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
      <ElCol
        :xs="24"
        :md="12"
      >
        <ElCard shadow="never">
          <template #header><strong>Répartition par mode de paiement</strong></template>
          <apexchart
            v-if="parMode.length"
            type="bar"
            height="280"
            :options="modeOptions"
            :series="modeSeries"
          />
          <ElEmpty
            v-else
            description="Aucune donnée"
            :image-size="80"
          />
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- Top produits -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header><strong>Top 10 produits</strong></template>
      <apexchart
        v-if="topProduits.length"
        type="bar"
        height="320"
        :options="topProduitsOptions"
        :series="topProduitsSeries"
      />
      <ElEmpty
        v-else
        description="Aucune vente sur la période"
        :image-size="80"
      />
    </ElCard>

    <!-- Performance vendeurs -->
    <ElCard shadow="never">
      <template #header><strong>Performance par vendeur</strong></template>
      <ElTable
        :data="parVendeur"
        stripe
      >
        <ElTableColumn
          prop="nom"
          label="Vendeur"
          min-width="180"
        />
        <ElTableColumn
          label="Ventes"
          width="100"
          align="center"
        >
          <template #default="{ row }">{{ row.nb_ventes }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="CA"
          min-width="150"
          align="right"
        >
          <template #default="{ row }"
            ><strong>{{ formatPrice(row.ca) }}</strong></template
          >
        </ElTableColumn>
      </ElTable>
    </ElCard>
  </div>
</template>
