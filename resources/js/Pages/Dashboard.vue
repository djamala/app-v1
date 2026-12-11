<script setup>
import { Head, router } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
  ventesJour: { type: Object, default: () => ({}) },
  mois: { type: Object, default: () => ({}) },
  creances: { type: Object, default: () => ({}) },
  alertes: { type: Object, default: () => ({ produits: [], nb: 0 }) },
  evolution: { type: Array, default: () => [] },
  topProduits: { type: Array, default: () => [] }
})

const formatPrice = (v) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(Number(v || 0))

// Graphique évolution
const evolutionSeries = computed(() => [{ name: "Chiffre d'affaires", data: props.evolution.map((e) => e.ca) }])
const evolutionOptions = computed(() => ({
  chart: { type: 'area', height: 280, toolbar: { show: false }, fontFamily: 'inherit' },
  colors: ['#409eff'],
  dataLabels: { enabled: false },
  stroke: { curve: 'smooth', width: 2 },
  fill: { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0.05 } },
  xaxis: { categories: props.evolution.map((e) => e.jour), labels: { rotate: -45, style: { fontSize: '11px' } } },
  yaxis: { labels: { formatter: (v) => formatPrice(v) } },
  tooltip: { y: { formatter: (v) => formatPrice(v) } }
}))

const allerVers = (routeName) => router.visit(route(routeName))
</script>

<template layout="AuthenticatedLayout">
  <Head title="Tableau de bord" />

  <div style="padding: 16px">
    <h2 style="margin: 0 0 16px; font-size: 22px">📊 Tableau de bord</h2>

    <!-- ============================================================
         KPI PRINCIPAUX
         ============================================================ -->
    <ElRow
      :gutter="12"
      style="margin-bottom: 16px"
    >
      <!-- CA du jour -->
      <ElCol
        :xs="12"
        :sm="6"
        :md="3"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="CA du jour"
            :value="formatPrice(ventesJour.ca)"
            value-style="color:#409eff"
          />
          <div style="font-size: 12px; color: var(--el-text-color-secondary); margin-top: 4px">{{ ventesJour.nb }} vente(s)</div>
        </ElCard>
      </ElCol>

      <!-- CA du mois -->
      <ElCol
        :xs="12"
        :sm="6"
        :md="3"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="CA du mois"
            :value="formatPrice(mois.ca)"
          />
          <div
            style="font-size: 12px; margin-top: 4px"
            :style="{ color: mois.evolution >= 0 ? '#67c23a' : '#f56c6c' }"
          >
            {{ mois.evolution >= 0 ? '↗' : '↘' }} {{ Math.abs(mois.evolution) }}% vs mois dernier
          </div>
        </ElCard>
      </ElCol>

      <!-- Créances -->
      <ElCol
        :xs="12"
        :sm="6"
        :md="3"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Créances clients"
            :value="formatPrice(creances.total)"
            value-style="color:#f56c6c"
          />
          <div style="font-size: 12px; color: var(--el-text-color-secondary); margin-top: 4px">{{ creances.nb_debiteurs }} débiteur(s)</div>
        </ElCard>
      </ElCol>

      <!-- Alertes stock -->
      <ElCol
        :xs="12"
        :sm="6"
        :md="3"
      >
        <ElCard shadow="never">
          <ElStatistic
            title="Alertes stock"
            :value="alertes.nb"
            :value-style="alertes.nb > 0 ? 'color:#e6a23c' : ''"
          />
          <ElButton
            size="small"
            text
            type="primary"
            style="margin-top: 4px; padding: 0"
            @click="allerVers('rapports.stock')"
          >
            Voir les produits →
          </ElButton>
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- ============================================================
         GRAPHIQUE ÉVOLUTION
         ============================================================ -->
    <ElCard
      shadow="never"
      style="margin-bottom: 16px"
    >
      <template #header>
        <div style="display: flex; justify-content: space-between; align-items: center">
          <strong>Évolution du chiffre d'affaires (30 jours)</strong>
          <ElButton
            size="small"
            text
            @click="allerVers('rapports.ventes')"
          >
            Voir le rapport complet →
          </ElButton>
        </div>
      </template>
      <apexchart
        v-if="evolution.length"
        type="area"
        height="280"
        :options="evolutionOptions"
        :series="evolutionSeries"
      />
      <ElEmpty
        v-else
        description="Aucune vente sur la période"
        :image-size="80"
      />
    </ElCard>

    <!-- ============================================================
         TOP PRODUITS + ALERTES STOCK
         ============================================================ -->
    <ElRow :gutter="16">
      <!-- Top produits -->
      <ElCol
        :xs="24"
        :md="12"
      >
        <ElCard shadow="never">
          <template #header><strong>Top 5 produits (30j)</strong></template>
          <ElEmpty
            v-if="!topProduits.length"
            description="Aucune vente"
            :image-size="60"
          />
          <ElTable
            v-else
            :data="topProduits"
            size="small"
          >
            <ElTableColumn
              prop="nom"
              label="Produit"
              min-width="140"
            />
            <ElTableColumn
              label="Qté"
              width="80"
              align="right"
            >
              <template #default="{ row }">{{ row.quantite }}</template>
            </ElTableColumn>
            <ElTableColumn
              label="CA"
              width="110"
              align="right"
            >
              <template #default="{ row }">{{ formatPrice(row.ca) }}</template>
            </ElTableColumn>
          </ElTable>
        </ElCard>
      </ElCol>

      <!-- Alertes stock -->
      <ElCol
        :xs="24"
        :md="12"
      >
        <ElCard shadow="never">
          <template #header>
            <div style="display: flex; justify-content: space-between; align-items: center">
              <strong>⚠️ Produits en alerte</strong>
              <ElButton
                size="small"
                text
                type="primary"
                @click="allerVers('rapports.stock')"
              >
                Tout voir →
              </ElButton>
            </div>
          </template>
          <ElEmpty
            v-if="!alertes.produits.length"
            description="Aucun produit en alerte 🎉"
            :image-size="60"
          />
          <ElTable
            v-else
            :data="alertes.produits"
            size="small"
          >
            <ElTableColumn
              prop="nom"
              label="Produit"
              min-width="140"
            />
            <ElTableColumn
              label="Stock"
              width="80"
              align="right"
            >
              <template #default="{ row }">
                <strong style="color: #f56c6c">{{ row.quantite }}</strong>
              </template>
            </ElTableColumn>
            <ElTableColumn
              label="Seuil"
              width="80"
              align="right"
            >
              <template #default="{ row }">{{ row.seuil }}</template>
            </ElTableColumn>
          </ElTable>
        </ElCard>
      </ElCol>
    </ElRow>
  </div>
</template>
