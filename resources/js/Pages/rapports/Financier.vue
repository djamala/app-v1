<script setup>
import { Head, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
  compteResultat: { type: Object, default: () => ({}) },
  tresorerie: { type: Object, default: () => ({}) },
  stock: { type: Object, default: () => ({}) },
  evolutionMensuelle: { type: Array, default: () => [] },
  ratios: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) }
})

const dateDebut = ref(props.filters.date_debut)
const dateFin = ref(props.filters.date_fin)

const applyFilters = () => {
  router.get(
    route('rapports.financier'),
    {
      date_debut: dateDebut.value || undefined,
      date_fin: dateFin.value || undefined
    },
    { preserveState: true, preserveScroll: true }
  )
}

const formatPrice = (v) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(Number(v || 0))

// Évolution mensuelle
const evolutionSeries = computed(() => [
  { name: 'CA', data: props.evolutionMensuelle.map((m) => m.ca) },
  { name: 'Encaissé', data: props.evolutionMensuelle.map((m) => m.encaisse) }
])
const evolutionOptions = computed(() => ({
  chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#409eff', '#67c23a'],
  plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
  dataLabels: { enabled: false },
  xaxis: { categories: props.evolutionMensuelle.map((m) => m.mois) },
  yaxis: { labels: { formatter: (v) => formatPrice(v) } },
  tooltip: { y: { formatter: (v) => formatPrice(v) } },
  legend: { position: 'top' }
}))
</script>

<template layout="AuthenticatedLayout">
  <Head title="Rapport financier" />

  <div style="padding: 16px">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px">
      <h2 style="margin: 0; font-size: 20px">💰 Rapport financier</h2>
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

    <!-- Compte de résultat -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header><strong>📊 Compte de résultat simplifié</strong></template>
      <ElRow :gutter="12">
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Chiffre d'affaires"
            :value="formatPrice(compteResultat.ca)"
            value-style="color:#409eff"
          />
        </ElCol>
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Coût d'achat (COGS)"
            :value="formatPrice(compteResultat.cogs)"
            value-style="color:#f56c6c"
          />
        </ElCol>
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Marge brute"
            :value="formatPrice(compteResultat.marge_brute)"
            value-style="color:#67c23a"
          />
        </ElCol>
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Taux de marge"
            :value="`${compteResultat.taux_marge}%`"
          />
        </ElCol>
      </ElRow>
      <ElDivider />
      <ElRow :gutter="12">
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Encaissements"
            :value="formatPrice(compteResultat.encaissements)"
          />
        </ElCol>
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Créances"
            :value="formatPrice(compteResultat.creances)"
            value-style="color:#e6a23c"
          />
        </ElCol>
      </ElRow>
    </ElCard>

    <!-- Trésorerie -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header><strong>💵 Trésorerie</strong></template>
      <ElRow :gutter="12">
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Encaissé clients"
            :value="formatPrice(tresorerie.encaisse_clients)"
            value-style="color:#67c23a"
          />
        </ElCol>
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Payé fournisseurs"
            :value="formatPrice(tresorerie.paye_fournisseurs)"
            value-style="color:#f56c6c"
          />
        </ElCol>
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Trésorerie nette"
            :value="formatPrice(tresorerie.tresorerie_nette)"
            :value-style="`color:${tresorerie.tresorerie_nette >= 0 ? '#67c23a' : '#f56c6c'}`"
          />
        </ElCol>
      </ElRow>
      <ElDivider />
      <ElRow :gutter="12">
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Créances clients (actuelles)"
            :value="formatPrice(tresorerie.creances_clients)"
            value-style="color:#e6a23c"
          />
        </ElCol>
        <ElCol
          :xs="24"
          :sm="12"
          :md="6"
        >
          <ElStatistic
            title="Dettes fournisseurs (actuelles)"
            :value="formatPrice(tresorerie.dettes_fournisseurs)"
            value-style="color:#f56c6c"
          />
        </ElCol>
      </ElRow>
    </ElCard>

    <!-- Stock + Ratios -->
    <ElRow
      :gutter="16"
      style="margin-bottom: 16px"
    >
      <ElCol
        :xs="24"
        :md="12"
      >
        <ElCard shadow="never">
          <template #header><strong>📦 Valeur du stock</strong></template>
          <ElStatistic
            title="Valeur d'achat"
            :value="formatPrice(stock.valeur_achat)"
          />
          <ElDivider />
          <ElStatistic
            title="Valeur de vente potentielle"
            :value="formatPrice(stock.valeur_vente)"
          />
        </ElCard>
      </ElCol>
      <ElCol
        :xs="24"
        :md="12"
      >
        <ElCard shadow="never">
          <template #header><strong>📐 Ratios clés</strong></template>
          <div class="ratio-row">
            <span>Taux de marge</span>
            <strong>{{ ratios.taux_marge }}%</strong>
          </div>
          <div class="ratio-row">
            <span>Panier moyen</span>
            <strong>{{ formatPrice(ratios.panier_moyen) }}</strong>
          </div>
          <div class="ratio-row">
            <span>Taux de recouvrement</span>
            <strong>{{ ratios.taux_recouvrement }}%</strong>
          </div>
          <div class="ratio-row">
            <span>Rotation du stock</span>
            <strong>{{ ratios.rotation_stock }}×</strong>
          </div>
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- Évolution mensuelle -->
    <ElCard shadow="never">
      <template #header><strong>📈 Évolution mensuelle (6 mois)</strong></template>
      <apexchart
        v-if="evolutionMensuelle.length"
        type="bar"
        height="320"
        :options="evolutionOptions"
        :series="evolutionSeries"
      />
      <ElEmpty
        v-else
        description="Aucune donnée"
        :image-size="80"
      />
    </ElCard>
  </div>
</template>

<style scoped>
.ratio-row {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  border-bottom: 1px solid var(--el-border-color-lighter);
  font-size: 14px;
}
.ratio-row:last-child {
  border-bottom: none;
}
</style>
