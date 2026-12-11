<script setup>
import { router } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
  fournisseur: { type: Object, required: true }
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

/* ==============================================================
   STATUTS
   ============================================================== */
const statutTagType = (statut) => {
  switch (statut) {
    case 'livree':
      return 'success'
    case 'annulee':
      return 'danger'
    case 'en_cours':
      return 'warning'
    case 'en_attente':
      return 'info'
    default:
      return ''
  }
}

const aSoldeDu = computed(() => Number(props.fournisseur.solde_du) > 0)

/* ==============================================================
   ACTIONS
   ============================================================== */
const retourListe = () => router.visit(route('fournisseurs.index'))

const voirCommande = (commande) => {
  if (!route().has('commandes-fournisseurs.show')) {
    return ElMessage.warning('Page de détails non disponible.')
  }
  router.visit(route('commandes-fournisseurs.show', commande.id))
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Fournisseur - ${fournisseur.nom}`" />

  <!-- ==========================================================
       EN-TÊTE
       ========================================================== -->
  <div class="page-header">
    <div class="page-header__left">
      <ElButton
        text
        @click="retourListe"
      >
        <AppIcon
          icon="ri:arrow-left-line"
          style="margin-right: 4px"
        />
        Retour
      </ElButton>
      <h1 class="page-title">{{ fournisseur.nom }}</h1>
      <ElTag
        :type="fournisseur.actif ? 'success' : 'info'"
        effect="light"
        round
      >
        {{ fournisseur.actif ? 'Actif' : 'Inactif' }}
      </ElTag>
    </div>
  </div>

  <!-- ==========================================================
       CARTES : INFOS + SOLDE
       ========================================================== -->
  <div class="cards-grid">
    <!-- Infos générales -->
    <ElCard shadow="never">
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:information-line" />
          <span>Informations</span>
        </div>
      </template>

      <ElDescriptions
        :column="1"
        border
      >
        <ElDescriptionsItem label="Contact">
          {{ fournisseur.contact || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Téléphone">
          {{ fournisseur.telephone || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Email">
          {{ fournisseur.email || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Adresse">
          {{ fournisseur.adresse || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Note">
          {{ fournisseur.note || '-' }}
        </ElDescriptionsItem>
      </ElDescriptions>
    </ElCard>

    <!-- Solde -->
    <ElCard shadow="never">
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:wallet-line" />
          <span>Solde</span>
        </div>
      </template>

      <div class="solde-block">
        <span class="solde-label">Solde dû</span>
        <span
          class="solde-value"
          :class="{ 'solde-value--danger': aSoldeDu }"
        >
          {{ formatPrice(fournisseur.solde_du) }}
        </span>
        <ElTag
          :type="aSoldeDu ? 'danger' : 'success'"
          effect="light"
          round
        >
          {{ aSoldeDu ? 'Reste à payer' : 'À jour' }}
        </ElTag>
      </div>
    </ElCard>
  </div>

  <!-- ==========================================================
       COMMANDES
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title">
        <AppIcon icon="ri:file-list-3-line" />
        <span>Dernières commandes</span>
        <ElTag
          type="info"
          effect="plain"
          round
          size="small"
        >
          {{ fournisseur.commandes.length }}
        </ElTag>
      </div>
    </template>

    <ElTable
      v-if="fournisseur.commandes.length"
      :data="fournisseur.commandes"
      stripe
      header-cell-class-name="table-header"
    >
      <ElTableColumn
        prop="numero_commande"
        label="N° commande"
        min-width="150"
      >
        <template #default="{ row }">
          <strong>#{{ row.numero_commande }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="date_commande"
        label="Date"
        width="130"
      >
        <template #default="{ row }">
          {{ formatDate(row.date_commande) }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="libelle_statut"
        label="Statut"
        width="140"
        align="center"
      >
        <template #default="{ row }">
          <ElTag
            :type="statutTagType(row.statut)"
            effect="light"
            round
          >
            {{ row.libelle_statut }}
          </ElTag>
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="lignes_count"
        label="Lignes"
        width="100"
        align="center"
      >
        <template #default="{ row }">
          <ElTag
            type="primary"
            effect="plain"
            round
          >
            {{ row.lignes_count }}
          </ElTag>
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="total"
        label="Total"
        width="140"
        align="right"
      >
        <template #default="{ row }">
          {{ formatPrice(row.total) }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="reste_a_payer"
        label="Reste à payer"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <span :class="{ 'text-danger': Number(row.reste_a_payer) > 0 }">
            {{ formatPrice(row.reste_a_payer) }}
          </span>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Actions"
        width="100"
        align="center"
        fixed="right"
      >
        <template #default="{ row }">
          <ElButton
            size="small"
            text
            type="primary"
            @click="voirCommande(row)"
          >
            Détails
          </ElButton>
        </template>
      </ElTableColumn>
    </ElTable>

    <ElEmpty
      v-else
      description="Aucune commande"
      :image-size="80"
    />
  </ElCard>

  <!-- ==========================================================
       PAIEMENTS
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title">
        <AppIcon icon="ri:money-dollar-circle-line" />
        <span>Derniers paiements</span>
        <ElTag
          type="info"
          effect="plain"
          round
          size="small"
        >
          {{ fournisseur.paiements.length }}
        </ElTag>
      </div>
    </template>

    <ElTable
      v-if="fournisseur.paiements.length"
      :data="fournisseur.paiements"
      stripe
      header-cell-class-name="table-header"
    >
      <ElTableColumn
        prop="date_paiement"
        label="Date"
        width="130"
      >
        <template #default="{ row }">
          {{ formatDate(row.date_paiement) }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="montant"
        label="Montant"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <strong>{{ formatPrice(row.montant) }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="libelle_mode"
        label="Mode"
        width="150"
      >
        <template #default="{ row }">
          <ElTag
            type="success"
            effect="plain"
            round
          >
            {{ row.libelle_mode }}
          </ElTag>
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="reference"
        label="Référence"
        min-width="150"
      >
        <template #default="{ row }">
          {{ row.reference || '-' }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="note"
        label="Note"
        min-width="200"
      >
        <template #default="{ row }">
          {{ row.note || '-' }}
        </template>
      </ElTableColumn>
    </ElTable>
  </ElCard>

  <!-- ==========================================================
       EMPTY PAIEMENTS
       ========================================================== -->
  <ElCard
    v-if="!fournisseur.paiements.length"
    shadow="never"
    class="section-card"
  >
    <ElEmpty
      description="Aucun paiement"
      :image-size="80"
    />
  </ElCard>
</template>

<style scoped>
/* ==============================================================
   EN-TÊTE
   ============================================================== */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.page-header__left {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.page-title {
  margin: 0;
  font-size: 22px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

/* ==============================================================
   GRILLE
   ============================================================== */
.cards-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 16px;
  margin-bottom: 16px;
}

/* ==============================================================
   TITRES DE CARTE
   ============================================================== */
.card-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

/* ==============================================================
   SOLDE
   ============================================================== */
.solde-block {
  display: flex;
  flex-direction: column;
  gap: 10px;
  align-items: flex-start;
}
.solde-label {
  font-size: 13px;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}
.solde-value {
  font-size: 26px;
  font-weight: 700;
  color: var(--el-color-success);
}
.solde-value--danger {
  color: var(--el-color-danger);
}

/* ==============================================================
   SECTIONS
   ============================================================== */
.section-card {
  margin-bottom: 16px;
}

/* ==============================================================
   TABLEAU
   ============================================================== */
.table-header {
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.text-danger {
  color: var(--el-color-danger);
  font-weight: 600;
}

/* ==============================================================
   RESPONSIVE
   ============================================================== */
@media (max-width: 900px) {
  .cards-grid {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 767px) {
  .page-title {
    font-size: 18px;
  }
}
</style>
