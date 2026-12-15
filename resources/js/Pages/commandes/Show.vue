<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref } from 'vue'

const props = defineProps({
  commande: { type: Object, required: true }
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
const statutOptions = [
  { value: 'brouillon', label: 'Brouillon', type: 'info' },
  { value: 'commandee', label: 'Commandée', type: 'primary' },
  { value: 'recue_partielle', label: 'Reçue partielle', type: 'warning' },
  { value: 'recue', label: 'Reçue', type: 'success' },
  { value: 'annulee', label: 'Annulée', type: 'danger' }
]

const statutTagType = (statut) => statutOptions.find((s) => s.value === statut)?.type || 'info'

/* ==============================================================
   MONTANTS (calculés depuis les factures)
   ============================================================== */
const factures = computed(() => props.commande.factures || [])

console.log(factures.value)

const totalFacture = computed(() => factures.value.reduce((sum, f) => sum + Number(f.montant_ttc || 0), 0))

const totalPaye = computed(() => factures.value.reduce((sum, f) => sum + Number(f.montant_paye || 0), 0))

const resteAPayer = computed(() => factures.value.reduce((sum, f) => sum + Number(f.reste_a_payer || 0), 0))

const resteAFacturer = computed(() => Math.max(0, Number(props.commande.total || 0) - totalFacture.value))

const aSoldeDu = computed(() => resteAPayer.value > 0)

const statutPaiement = computed(() => {
  if (!factures.value.length) return { type: 'info', label: 'Non facturée' }
  if (aSoldeDu.value) return { type: 'danger', label: 'Solde dû' }
  if (resteAFacturer.value > 0) return { type: 'warning', label: 'Partiellement facturée' }
  return { type: 'success', label: 'Soldée' }
})

/* ==============================================================
   ÉTAT DÉRIVÉ
   ============================================================== */
const peutValider = computed(() => props.commande.statut === 'brouillon')

const peutReceptionner = computed(() => ['commandee', 'recue_partielle'].includes(props.commande.statut))

const peutCloturer = computed(() => ['recue', 'recue_partielle'].includes(props.commande.statut))

/* ==============================================================
   ACTIONS GÉNÉRALES
   ============================================================== */
const retourListe = () => router.visit(route('commandes-fournisseurs.index'))

const processing = ref(false)

const validerCommande = async () => {
  try {
    await ElMessageBox.confirm(
      `Valider la commande « ${props.commande.numero_commande} » ?\n\n` + `Elle passera au statut « Commandée » et ne pourra plus être modifiée en brouillon.`,
      'Valider la commande',
      {
        confirmButtonText: 'Valider',
        cancelButtonText: 'Annuler',
        type: 'warning'
      }
    )
  } catch {
    return
  }

  router.post(
    route('commandes.valider', props.commande.id),
    {},
    {
      preserveScroll: true,
      onStart: () => (processing.value = true),
      onSuccess: () => ElMessage.success('Commande validée.'),
      onError: (errors) => {
        ElMessage.error(Object.values(errors || {}).flat()[0] || 'Erreur lors de la validation.')
      },
      onFinish: () => (processing.value = false)
    }
  )
}

const ouvrirReception = () => router.visit(route('commandes.reception', props.commande.id))

/* ==============================================================
   ACTION CLÔTURER
   ============================================================== */
const cloturing = ref(false)

const cloturerCommande = async () => {
  const estPartielle = props.commande.statut === 'recue_partielle'

  const titre = estPartielle ? 'Clôturer avec un solde non livré ?' : 'Clôturer la commande ?'

  const message = estPartielle
    ? `<p>Cette commande a été <strong>partiellement réceptionnée</strong>.</p>
       <p>La clôture <strong>annulera définitivement le solde restant</strong> qui ne sera plus livré.</p>
       <p>Cette action est irréversible.</p>`
    : `<p>Toutes les lignes ont été réceptionnées.</p>
       <p>La clôture libérera l'engagement budgétaire et empêchera toute modification ultérieure.</p>`

  try {
    await ElMessageBox.confirm(message, titre, {
      dangerouslyUseHTMLString: true,
      confirmButtonText: 'Clôturer',
      cancelButtonText: 'Annuler',
      type: 'warning'
    })
  } catch {
    return
  }

  router.post(
    route('commandes.cloturer', props.commande.id),
    {},
    {
      preserveScroll: true,
      onStart: () => (cloturing.value = true),
      onSuccess: () => ElMessage.success('Commande clôturée.'),
      onError: (errors) => {
        ElMessage.error(Object.values(errors || {}).flat()[0] || 'Erreur lors de la clôture.')
      },
      onFinish: () => (cloturing.value = false)
    }
  )
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Commande ${commande.numero_commande}`" />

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
      <h1 class="page-title">Commande #{{ commande.numero_commande }}</h1>
      <ElTag
        :type="statutTagType(commande.statut)"
        effect="light"
        round
      >
        {{ commande.libelle_statut }}
      </ElTag>
    </div>

    <div class="page-header__actions">
      <ElButton
        v-if="peutValider"
        type="primary"
        :loading="processing"
        @click="validerCommande"
      >
        <AppIcon
          icon="ri:check-line"
          style="margin-right: 4px"
        />
        Valider
      </ElButton>

      <ElButton
        v-if="peutReceptionner"
        type="success"
        @click="ouvrirReception"
      >
        <AppIcon
          icon="ri:inbox-archive-line"
          style="margin-right: 4px"
        />
        Réceptionner
      </ElButton>

      <ElButton
        v-if="peutCloturer"
        type="warning"
        plain
        :loading="cloturing"
        @click="cloturerCommande"
      >
        <AppIcon
          icon="ri:lock-line"
          style="margin-right: 4px"
        />
        Clôturer
      </ElButton>
    </div>
  </div>

  <!-- ==========================================================
       CARTES : INFOS + MONTANTS
       ========================================================== -->
  <div class="cards-grid">
    <ElCard shadow="never">
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:information-line" />
          <span>Informations</span>
        </div>
      </template>

      <ElDescriptions
        :column="2"
        border
      >
        <ElDescriptionsItem label="Fournisseur">
          {{ commande.fournisseur?.nom || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Téléphone">
          {{ commande.fournisseur?.telephone || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Email">
          {{ commande.fournisseur?.email || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Créée par">
          {{ commande.user?.name || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Date commande">
          {{ formatDate(commande.date_commande) }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Livraison prévue">
          {{ formatDate(commande.date_livraison_prevue) }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Livraison réelle">
          {{ formatDate(commande.date_livraison_reelle) }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Note">
          {{ commande.note || '-' }}
        </ElDescriptionsItem>
      </ElDescriptions>
    </ElCard>

    <ElCard shadow="never">
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:wallet-line" />
          <span>Montants</span>
        </div>
      </template>

      <div class="montants">
        <div class="montant">
          <span class="montant__label">Total commande</span>
          <span class="montant__value">{{ formatPrice(commande.total) }}</span>
        </div>
        <div class="montant">
          <span class="montant__label">Total facturé</span>
          <span class="montant__value">{{ formatPrice(totalFacture) }}</span>
        </div>
        <div class="montant">
          <span class="montant__label">Payé</span>
          <span class="montant__value montant__value--success">
            {{ formatPrice(totalPaye) }}
          </span>
        </div>
        <div class="montant">
          <span class="montant__label">Reste à payer</span>
          <span
            class="montant__value"
            :class="{ 'montant__value--danger': aSoldeDu }"
          >
            {{ formatPrice(resteAPayer) }}
          </span>
        </div>
        <div
          v-if="resteAFacturer > 0"
          class="montant"
        >
          <span class="montant__label">Reste à facturer</span>
          <span class="montant__value montant__value--warning">
            {{ formatPrice(resteAFacturer) }}
          </span>
        </div>
        <ElTag
          :type="statutPaiement.type"
          effect="light"
          round
        >
          {{ statutPaiement.label }}
        </ElTag>
      </div>
    </ElCard>
  </div>

  <!-- ==========================================================
       LIGNES
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title">
        <AppIcon icon="ri:file-list-3-line" />
        <span>Lignes de commande</span>
        <ElTag
          type="info"
          effect="plain"
          round
          size="small"
        >
          {{ commande.lignes.length }}
        </ElTag>
      </div>
    </template>

    <ElTable :data="commande.lignes">
      <ElTableColumn
        label="Produit"
        min-width="200"
      >
        <template #default="{ row }">
          <div>{{ row.produit?.nom || 'Produit supprimé' }}</div>
          <ElText
            size="small"
            type="info"
          >
            {{ row.produit?.categorie || '—' }}
            <template v-if="row.produit?.code_barre"> · {{ row.produit.code_barre }}</template>
          </ElText>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Commandée"
        width="120"
        align="center"
      >
        <template #default="{ row }"> {{ row.quantite_commandee }} {{ row.produit?.unite }} </template>
      </ElTableColumn>

      <ElTableColumn
        label="Reçue"
        width="110"
        align="center"
      >
        <template #default="{ row }">
          <span :style="{ color: row.quantite_recue > 0 ? 'var(--el-color-success)' : '' }">
            {{ row.quantite_recue ?? 0 }}
          </span>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Restante"
        width="110"
        align="center"
      >
        <template #default="{ row }">
          <span :style="{ color: row.quantite_restante > 0 ? 'var(--el-color-warning)' : '' }">
            {{ row.quantite_restante ?? 0 }}
          </span>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Prix commandé"
        width="130"
        align="right"
      >
        <template #default="{ row }">{{ formatPrice(row.prix_unitaire) }}</template>
      </ElTableColumn>

      <ElTableColumn
        label="Prix réel"
        width="130"
        align="right"
      >
        <template #default="{ row }">{{ formatPrice(row.prix_unitaire_reel) }}</template>
      </ElTableColumn>

      <ElTableColumn
        label="Écart"
        width="140"
        align="right"
      >
        <template #default="{ row }">
          <span
            v-if="row.ecart_prix === 0"
            style="color: var(--el-text-color-placeholder)"
            >—</span
          >
          <ElTooltip
            v-else
            :disabled="!row.note_ecart"
            :content="row.note_ecart"
            placement="top"
          >
            <span :style="{ color: row.ecart_prix > 0 ? '#f56c6c' : '#67c23a', fontWeight: 600 }">
              {{ row.ecart_prix > 0 ? '+' : '' }}{{ formatPrice(row.ecart_prix) }}
              <AppIcon
                v-if="row.note_ecart"
                icon="ri:chat-1-line"
                style="margin-left: 2px"
              />
            </span>
          </ElTooltip>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Sous-total réel"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <strong>{{ formatPrice(row.sous_total_reel) }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Statut"
        width="110"
        align="center"
      >
        <template #default="{ row }">
          <ElTag
            v-if="row.est_recue"
            type="success"
            size="small"
            >Reçue</ElTag
          >
          <ElTag
            v-else-if="row.est_partielle"
            type="warning"
            size="small"
            >Partielle</ElTag
          >
          <ElTag
            v-else
            type="info"
            size="small"
            >En attente</ElTag
          >
        </template>
      </ElTableColumn>
    </ElTable>

    <div
      v-if="commande.lignes.length"
      class="total-row"
    >
      <span class="total-label">Total général</span>
      <span class="total-value">{{ formatPrice(commande.total) }}</span>
    </div>
  </ElCard>

  <!-- ==========================================================
       FACTURES
       ========================================================== -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title">
        <AppIcon icon="ri:bill-line" />
        <span>Factures</span>
        <ElTag
          type="info"
          effect="plain"
          round
          size="small"
        >
          {{ factures.length }}
        </ElTag>
      </div>
    </template>

    <ElTable
      v-if="factures.length"
      :data="factures"
      stripe
      header-cell-class-name="table-header"
    >
      <ElTableColumn
        prop="numero_facture"
        label="N° facture"
        min-width="150"
      />

      <ElTableColumn
        label="Date"
        width="130"
      >
        <template #default="{ row }">{{ formatDate(row.date_facture) }}</template>
      </ElTableColumn>

      <ElTableColumn
        label="Montant TTC"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <strong>{{ formatPrice(row.montant_ttc) }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Payé"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <span style="color: var(--el-color-success)">{{ formatPrice(row.montant_paye) }}</span>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Reste à payer"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <span :style="{ color: Number(row.reste_a_payer) > 0 ? 'var(--el-color-danger)' : '' }">
            {{ formatPrice(row.reste_a_payer) }}
          </span>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Statut"
        width="130"
        align="center"
      >
        <template #default="{ row }">
          <ElTag
            type="info"
            effect="light"
            size="small"
            >{{ row.statut }}</ElTag
          >
        </template>
      </ElTableColumn>
    </ElTable>

    <ElEmpty
      v-else
      description="Aucune facture"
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
        <span>Paiements</span>
        <ElTag
          type="info"
          effect="plain"
          round
          size="small"
        >
          {{ commande.paiements.length }}
        </ElTag>
      </div>
    </template>

    <ElTable
      v-if="commande.paiements.length"
      :data="commande.paiements"
      stripe
      header-cell-class-name="table-header"
    >
      <ElTableColumn
        label="Date"
        width="130"
      >
        <template #default="{ row }">{{ formatDate(row.date_paiement) }}</template>
      </ElTableColumn>

      <ElTableColumn
        label="Montant"
        width="150"
        align="right"
      >
        <template #default="{ row }">
          <strong>{{ formatPrice(row.montant) }}</strong>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Facture"
        min-width="150"
      >
        <template #default="{ row }">
          <ElTag
            v-if="row.facture"
            type="success"
            effect="plain"
            round
          >
            {{ row.facture.numero_facture }}
          </ElTag>
          <span v-else>-</span>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Référence"
        min-width="150"
      >
        <template #default="{ row }">{{ row.reference || '-' }}</template>
      </ElTableColumn>

      <ElTableColumn
        label="Note"
        min-width="160"
        show-overflow-tooltip
      >
        <template #default="{ row }">{{ row.note || '-' }}</template>
      </ElTableColumn>

      <ElTableColumn
        label="Enregistré par"
        min-width="150"
      >
        <template #default="{ row }">{{ row.user?.name || '-' }}</template>
      </ElTableColumn>
    </ElTable>

    <ElEmpty
      v-else
      description="Aucun paiement enregistré"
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
.page-header__left,
.page-header__actions {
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
   TITRES / CARTES
   ============================================================== */
.card-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.section-card {
  margin-bottom: 16px;
}

/* ==============================================================
   MONTANTS
   ============================================================== */
.montants {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.montant {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}
.montant__label {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}
.montant__value {
  font-size: 18px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.montant__value--success {
  color: var(--el-color-success);
}
.montant__value--danger {
  color: var(--el-color-danger);
}

/* ==============================================================
   TABLEAU
   ============================================================== */
.table-header {
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.line-meta {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-top: 2px;
}

/* ==============================================================
   TOTAL
   ============================================================== */
.total-row {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 16px;
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px solid var(--el-border-color-lighter);
}
.total-row--small {
  margin-top: 12px;
  padding-top: 12px;
}
.total-label {
  font-weight: 600;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  font-size: 13px;
}
.total-value {
  font-size: 22px;
  font-weight: 700;
  color: var(--el-color-primary);
}
.total-row--small .total-value {
  font-size: 18px;
}

/* ==============================================================
   DIALOG
   ============================================================== */

.reception-dialog-content {
  max-height: 75vh;
  overflow-y: auto;
  overflow-x: auto;
  padding: 5px;
}

.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.montant__value--warning {
  color: var(--el-color-warning);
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
  .page-header {
    flex-direction: column;
    align-items: stretch;
  }
  .page-header__actions > * {
    flex: 1;
  }
}
</style>
