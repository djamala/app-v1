<script setup>
import { Head, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
  valeurStock: { type: Object, default: () => ({}) },
  produitsEnAlerte: { type: Array, default: () => [] },
  mouvements: { type: Array, default: () => [] },
  flux: { type: Array, default: () => [] },
  topVentes: { type: Array, default: () => [] },
  produitsDormants: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) }
})

const dateDebut = ref(props.filters.date_debut)
const dateFin = ref(props.filters.date_fin)
const categorie = ref(props.filters.categorie || null)

const applyFilters = () => {
  router.get(
    route('rapports.stock'),
    {
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined,
      categorie: categorie.value || undefined
    },
    { preserveState: true, preserveScroll: true }
  )
}

const formatPrice = (v) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(Number(v || 0))

const formatNumber = (v) => new Intl.NumberFormat('fr-FR').format(Number(v || 0))

// Graphique flux
const fluxSeries = computed(() => [
  { name: 'Entrées', data: props.flux.map((f) => f.entrees) },
  { name: 'Sorties', data: props.flux.map((f) => f.sorties) }
])
const fluxOptions = computed(() => ({
  chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#67c23a', '#f56c6c'],
  plotOptions: { bar: { columnWidth: '60%', borderRadius: 4 } },
  dataLabels: { enabled: false },
  xaxis: { categories: props.flux.map((f) => f.jour), labels: { rotate: -45, style: { fontSize: '11px' } } },
  legend: { position: 'top' }
}))

// Graphique top ventes
const topSeries = computed(() => [{ name: 'Quantité vendue', data: props.topVentes.map((p) => p.quantite_sortie) }])
const topOptions = computed(() => ({
  chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#409eff'],
  plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
  dataLabels: { enabled: false },
  xaxis: { categories: props.topVentes.map((p) => p.nom) },
  yaxis: { labels: { style: { fontSize: '11px' } } }
}))
</script>

<template layout="AuthenticatedLayout">
  <Head title="Rapport de stock" />

  <div style="padding: 16px">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px">
      <h2 style="margin: 0; font-size: 20px">📦 Rapport de stock</h2>
      <div style="display: flex; gap: 8px; flex-wrap: wrap">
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
          v-model="categorie"
          placeholder="Catégorie"
          clearable
          style="width: 180px"
          @change="applyFilters"
        >
          <ElOption
            v-for="(nom, id) in categories"
            :key="id"
            :label="nom"
            :value="id"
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
        :md="6"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Produits actifs"
            :value="valeurStock.nb_produits || 0"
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
            title="Quantité totale"
            :value="formatNumber(valeurStock.quantite_totale)"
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
            title="Valeur (achat)"
            :value="formatPrice(valeurStock.valeur_achat)"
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
            title="Marge potentielle"
            :value="formatPrice(valeurStock.marge_potentielle)"
            value-style="color:#67c23a"
          />
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- Alertes -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header>
        <strong>⚠️ Produits en alerte ({{ produitsEnAlerte.length }})</strong>
      </template>
      <ElEmpty
        v-if="!produitsEnAlerte.length"
        description="Aucun produit sous le seuil 🎉"
        :image-size="80"
      />
      <ElTable
        v-else
        :data="produitsEnAlerte"
        stripe
      >
        <ElTableColumn
          prop="nom"
          label="Produit"
          min-width="200"
        />
        <ElTableColumn
          prop="categorie"
          label="Catégorie"
          min-width="130"
        />
        <ElTableColumn
          label="Stock actuel"
          width="120"
          align="right"
        >
          <template #default="{ row }">
            <strong style="color: #f56c6c">{{ row.quantite }} {{ row.unite }}</strong>
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="Seuil"
          width="100"
          align="right"
        >
          <template #default="{ row }">{{ row.seuil_alerte }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="Manque"
          width="100"
          align="right"
        >
          <template #default="{ row }">
            <ElTag
              type="danger"
              size="small"
              >{{ row.manque }}</ElTag
            >
          </template>
        </ElTableColumn>
      </ElTable>
    </ElCard>

    <!-- Flux -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header><strong>Flux entrées / sorties</strong></template>
      <apexchart
        v-if="flux.length"
        type="bar"
        height="300"
        :options="fluxOptions"
        :series="fluxSeries"
      />
      <ElEmpty
        v-else
        description="Aucun mouvement sur la période"
        :image-size="80"
      />
    </ElCard>

    <!-- Top ventes -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header><strong>Top 10 produits les plus vendus</strong></template>
      <apexchart
        v-if="topVentes.length"
        type="bar"
        height="320"
        :options="topOptions"
        :series="topSeries"
      />
      <ElEmpty
        v-else
        description="Aucune vente sur la période"
        :image-size="80"
      />
    </ElCard>

    <!-- Produits dormants -->
    <ElCard shadow="never">
      <template #header><strong>Produits dormants (aucun mouvement)</strong></template>
      <ElEmpty
        v-if="!produitsDormants.length"
        description="Tous les produits ont bougé 🎉"
        :image-size="80"
      />
      <ElTable
        v-else
        :data="produitsDormants"
        stripe
      >
        <ElTableColumn
          prop="nom"
          label="Produit"
          min-width="200"
        />
        <ElTableColumn
          prop="categorie"
          label="Catégorie"
          min-width="130"
        />
        <ElTableColumn
          label="Stock"
          width="120"
          align="right"
        >
          <template #default="{ row }">{{ row.quantite }} {{ row.unite }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="Valeur"
          width="140"
          align="right"
        >
          <template #default="{ row }">{{ formatPrice(row.valeur) }}</template>
        </ElTableColumn>
      </ElTable>
    </ElCard>
  </div>
</template>
