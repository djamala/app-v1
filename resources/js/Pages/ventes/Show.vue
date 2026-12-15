<script setup>
import RemboursementDialog from '@/Components/RemboursementDialog.vue'
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'

const props = defineProps({
  vente: { type: Object, required: true }
})

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatPrice = (v) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(v || 0))

const formatDate = (d) => (d ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(d)) : '-')

const formatDateTime = (d) => (d ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(d)) : '-')

/* ==============================================================
   STATUT
   ============================================================== */
const estPayee = (v) => (v?.reste_a_payer ?? 0) <= 0
const estAnnulee = (v) => !!v?.annulee_at

const statut = computed(() => {
  if (props.vente.est_annulee) return { type: 'danger', label: 'Annulée', icon: 'ri:close-circle-line' }
  if (props.vente.est_payee) return { type: 'success', label: 'Payée', icon: 'ri:check-double-line' }
  if (props.vente.est_a_credit) return { type: 'warning', label: 'À crédit', icon: 'ri:time-line' }
  return { type: 'info', label: 'Partielle', icon: 'ri:wallet-line' }
})

const tauxPaiement = computed(() => {
  if (props.vente.total <= 0) return 0
  return Math.min(100, Math.round((props.vente.montant_paye / props.vente.total) * 100))
})

/* ==============================================================
   REMBOURSEMENT / ENCAISSEMENT
   ============================================================== */
const dialogRemboursement = ref(false)
const venteARembourser = ref(null)

const ouvrirRemboursement = () => {
  const v = props.vente

  if (estAnnulee(v)) {
    ElMessage.info('Vente annulée.')
    return
  }
  if (estPayee(v)) {
    ElMessage.info('Cette vente est déjà soldée.')
    return
  }

  venteARembourser.value = v
  dialogRemboursement.value = true
}

const onRemboursementSuccess = () => {
  venteARembourser.value = null
}

/* ==============================================================
   ACTIONS
   ============================================================== */
const retour = () => router.visit(route('ventes.index'))
const imprimer = () => window.print()
const annuler = () => {
  router.visit(route('ventes.annuler', props.vente.id))
}

const imprimerRecu = (vente) => {
  if (!route().has('ventes.recu')) {
    return ElMessage.warning('Impression non configurée.')
  }
  window.open(route('ventes.recu', props.vente), '_blank')
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Vente ${vente.numero_recu || ''}`" />

  <div class="vente-show">
    <!-- ============================================================
         HEADER
         ============================================================ -->
    <ElCard
      shadow="never"
      class="header-card"
    >
      <div class="header">
        <div class="header-left">
          <div class="header-badge">
            <AppIcon icon="ri:receipt-line" />
          </div>
          <div>
            <div class="header-title">
              Vente <span class="mono">#{{ vente.numero_recu }}</span>
            </div>
            <div class="header-sub">
              <AppIcon icon="ri:calendar-line" /> {{ formatDateTime(vente.created_at) }}
              <span class="dot">·</span>
              <AppIcon icon="ri:user-line" /> {{ vente.user?.name || '-' }}
            </div>
          </div>
        </div>

        <div class="header-actions">
          <ElTag
            :type="statut.type"
            effect="dark"
            round
            class="statut-tag"
          >
            <AppIcon
              :icon="statut.icon"
              style="margin-right: 4px"
            />
            {{ statut.label }}
          </ElTag>

          <ElButton @click="retour">
            <AppIcon
              icon="ri:arrow-left-line"
              style="margin-right: 4px"
            />
            Retour
          </ElButton>
          <ElButton @click="imprimerRecu">
            <AppIcon
              icon="ri:printer-line"
              style="margin-right: 4px"
            />
            Imprimer
          </ElButton>
          <ElButton
            v-if="!vente.est_payee && !vente.est_annulee"
            type="primary"
            @click="ouvrirRemboursement"
          >
            <AppIcon
              icon="ri:money-dollar-circle-line"
              style="margin-right: 4px"
            />
            Encaisser
          </ElButton>
          <ElButton
            v-if="!vente.est_annulee"
            type="danger"
            plain
            @click="annuler"
          >
            Annuler
          </ElButton>
        </div>
      </div>
    </ElCard>

    <!-- ============================================================
         CLIENT + RÉSUMÉ FINANCIER (2 colonnes)
         ============================================================ -->
    <div class="grid-2">
      <!-- Client -->
      <ElCard
        shadow="never"
        class="section-card"
      >
        <template #header>
          <div class="section-header">
            <AppIcon icon="ri:user-3-line" />
            <span>Client</span>
          </div>
        </template>
        <div class="client-block">
          <div class="client-avatar">
            {{ (vente.client?.nom || '?').charAt(0).toUpperCase() }}
          </div>
          <div class="client-info">
            <strong>{{ vente.client?.nom || 'Client inconnu' }}</strong>
            <span
              v-if="vente.client?.telephone"
              class="client-sub"
            >
              <AppIcon icon="ri:phone-line" /> {{ vente.client.telephone }}
            </span>
            <ElTag
              effect="plain"
              round
              size="small"
              style="margin-top: 6px"
            >
              {{ vente.type_vente }}
            </ElTag>
          </div>
        </div>
      </ElCard>

      <!-- Résumé financier -->
      <ElCard
        shadow="never"
        class="section-card"
      >
        <template #header>
          <div class="section-header">
            <AppIcon icon="ri:wallet-3-line" />
            <span>Résumé financier</span>
          </div>
        </template>

        <div class="finance-block">
          <div class="finance-row">
            <span>Total</span>
            <strong>{{ formatPrice(vente.total) }}</strong>
          </div>
          <div class="finance-row text-success">
            <span>Payé</span>
            <strong>{{ formatPrice(vente.montant_paye) }}</strong>
          </div>
          <div
            class="finance-row"
            :class="vente.reste_a_payer > 0 ? 'text-danger' : 'text-success'"
          >
            <span>Reste à payer</span>
            <strong>{{ formatPrice(vente.reste_a_payer) }}</strong>
          </div>

          <ElProgress
            :percentage="tauxPaiement"
            :status="vente.est_payee ? 'success' : vente.est_a_credit ? 'warning' : ''"
            :stroke-width="10"
            style="margin-top: 14px"
          >
            <span class="progress-label">{{ tauxPaiement }}%</span>
          </ElProgress>

          <div
            class="finance-row"
            style="margin-top: 14px"
          >
            <span>Bénéfice estimé</span>
            <strong class="text-success">{{ formatPrice(vente.benefice) }}</strong>
          </div>
        </div>
      </ElCard>
    </div>

    <!-- ============================================================
         LIGNES
         ============================================================ -->
    <ElCard
      shadow="never"
      class="section-card"
    >
      <template #header>
        <div class="section-header">
          <AppIcon icon="ri:shopping-bag-3-line" />
          <span>Articles vendus</span>
          <ElTag
            type="info"
            effect="plain"
            round
            size="small"
            style="margin-left: auto"
          >
            {{ vente.nombre_articles }} article(s)
          </ElTag>
        </div>
      </template>

      <ElTable
        :data="vente.lignes"
        stripe
        header-cell-class-name="table-header"
      >
        <ElTableColumn
          label="Produit"
          min-width="220"
        >
          <template #default="{ row }">
            <strong>{{ row.produit?.nom || '-' }}</strong>
            <div class="cell-sub">{{ row.produit?.reference }}</div>
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="Qté"
          width="80"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              type="primary"
              effect="plain"
              round
              >{{ row.quantite }}</ElTag
            >
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="Prix unitaire"
          width="150"
          align="right"
        >
          <template #default="{ row }">{{ formatPrice(row.prix_unitaire) }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="Total"
          width="150"
          align="right"
        >
          <template #default="{ row }">
            <strong>{{ formatPrice(row.total_ligne) }}</strong>
          </template>
        </ElTableColumn>
      </ElTable>

      <div class="total-footer">
        <span>Total général</span>
        <strong class="total-amount">{{ formatPrice(vente.total) }}</strong>
      </div>
    </ElCard>

    <!-- ============================================================
         MOUVEMENTS STOCK
         ============================================================ -->
    <ElCard
      shadow="never"
      class="section-card"
    >
      <template #header>
        <div class="section-header">
          <AppIcon icon="ri:arrow-left-right-line" />
          <span>Mouvements de stock</span>
        </div>
      </template>

      <ElTable
        v-if="vente.mouvements_stock.length"
        :data="vente.mouvements_stock"
        stripe
        header-cell-class-name="table-header"
      >
        <ElTableColumn
          label="Date"
          width="150"
        >
          <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
        </ElTableColumn>
        <ElTableColumn
          label="Produit"
          min-width="200"
        >
          <template #default="{ row }">
            <strong>{{ row.produit?.nom || '-' }}</strong>
            <div class="cell-sub">{{ row.produit?.reference }}</div>
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="Quantité"
          width="110"
          align="center"
        >
          <template #default="{ row }">
            <span
              :class="row.est_entree ? 'text-success' : 'text-danger'"
              class="qte"
            >
              {{ row.est_entree ? '+' : '−' }}{{ row.quantite }}
            </span>
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="Avant → Après"
          width="150"
          align="center"
        >
          <template #default="{ row }">
            <span class="stock-flow"> {{ row.quantite_avant }} <AppIcon icon="ri:arrow-right-line" /> {{ row.quantite_apres }} </span>
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="Utilisateur"
          width="140"
        >
          <template #default="{ row }">{{ row.user?.name || '-' }}</template>
        </ElTableColumn>
      </ElTable>

      <ElEmpty
        v-else
        description="Aucun mouvement de stock"
        :image-size="70"
      />
    </ElCard>

    <!-- ============================================================
         TRANSACTIONS DE CRÉDIT
         ============================================================ -->
    <ElCard
      v-if="vente.credit_transactions.length"
      shadow="never"
      class="section-card"
    >
      <template #header>
        <div class="section-header">
          <AppIcon icon="ri:refund-2-line" />
          <span>Remboursements</span>
        </div>
      </template>

      <ElTable
        :data="vente.credit_transactions"
        stripe
      >
        <ElTableColumn
          label="Date"
          width="150"
        >
          <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
        </ElTableColumn>
        <ElTableColumn
          prop="type"
          label="Type"
          width="140"
        />
        <ElTableColumn
          label="Montant"
          width="150"
          align="right"
        >
          <template #default="{ row }">
            <strong class="text-success">{{ formatPrice(row.montant) }}</strong>
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="Utilisateur"
          width="140"
        >
          <template #default="{ row }">{{ row.user?.name || '-' }}</template>
        </ElTableColumn>
      </ElTable>
    </ElCard>

    <!-- ============================================================
         NOTE / ANNULATION
         ============================================================ -->
    <ElCard
      v-if="vente.note || vente.est_annulee"
      shadow="never"
      class="section-card"
    >
      <template #header>
        <div class="section-header">
          <AppIcon icon="ri:information-line" />
          <span>Informations complémentaires</span>
        </div>
      </template>

      <div
        v-if="vente.note"
        class="note-block"
      >
        <span class="meta-label">Note</span>
        <p>{{ vente.note }}</p>
      </div>

      <div
        v-if="vente.est_annulee"
        class="annulation-block"
      >
        <ElTag
          type="danger"
          effect="light"
          round
          >Vente annulée</ElTag
        >
        <p class="meta-sub">
          Le {{ formatDateTime(vente.annulee_at) }}
          <span v-if="vente.annulee_par">
            par <strong>{{ vente.annulee_par.name }}</strong></span
          >
        </p>
        <p v-if="vente.motif_annulation"><strong>Motif :</strong> {{ vente.motif_annulation }}</p>
      </div>
    </ElCard>
  </div>

  <!-- ============================================================
       DIALOG ENCAISSER
       ============================================================ -->
  <!-- DIALOG REMBOURSEMENT / ENCAISSEMENT -->
  <RemboursementDialog
    v-model="dialogRemboursement"
    :vente="venteARembourser"
    :client-nom="venteARembourser?.client?.nom"
    @success="onRemboursementSuccess"
  />
</template>

<style scoped>
/* ==============================================================
   LAYOUT
   ============================================================== */
.vente-show {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding-bottom: 24px;
}

.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

/* ==============================================================
   HEADER
   ============================================================== */
.header-card {
  border-radius: 12px;
  background: linear-gradient(135deg, var(--el-color-primary-light-9), var(--el-bg-color));
}
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}
.header-left {
  display: flex;
  align-items: center;
  gap: 14px;
}
.header-badge {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: var(--el-color-primary);
  color: #fff;
  font-size: 22px;
}
.header-title {
  font-size: 20px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.mono {
  font-family: 'JetBrains Mono', 'Fira Code', monospace;
  color: var(--el-color-primary);
}
.header-sub {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
  margin-top: 4px;
}
.header-sub .dot {
  opacity: 0.5;
}
.header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.statut-tag {
  font-weight: 600;
  letter-spacing: 0.3px;
}

/* ==============================================================
   SECTIONS
   ============================================================== */
.section-card {
  border-radius: 12px;
}
.section-header {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.section-header :deep(svg) {
  color: var(--el-color-primary);
  font-size: 18px;
}

/* ==============================================================
   CLIENT
   ============================================================== */
.client-block {
  display: flex;
  align-items: center;
  gap: 14px;
}
.client-avatar {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: var(--el-color-primary-light-8);
  color: var(--el-color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 20px;
}
.client-info {
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.client-sub {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

/* ==============================================================
   FINANCE
   ============================================================== */
.finance-block {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.finance-row {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  padding-bottom: 8px;
  border-bottom: 1px dashed var(--el-border-color-lighter);
}
.finance-row strong {
  font-size: 15px;
  font-variant-numeric: tabular-nums;
}
.finance-row:last-of-type {
  border-bottom: none;
}
.progress-label {
  font-size: 12px;
  font-weight: 600;
}

/* ==============================================================
   TABLEAUX
   ============================================================== */
.table-header {
  font-weight: 600;
}
.cell-sub {
  font-size: 11px;
  color: var(--el-text-color-secondary);
}
.qte {
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.stock-flow {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-variant-numeric: tabular-nums;
}

.total-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 20px;
  margin-top: 8px;
  background: var(--el-fill-color-lighter);
  border-radius: 8px;
}
.total-amount {
  font-size: 20px;
  color: var(--el-color-primary);
  font-variant-numeric: tabular-nums;
}

/* ==============================================================
   DIVERS
   ============================================================== */
.text-success {
  color: var(--el-color-success);
}
.text-danger {
  color: var(--el-color-danger);
}
.meta-label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.3px;
}
.meta-sub {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.note-block {
  margin-bottom: 12px;
}
.note-block p {
  margin: 4px 0 0;
}
.annulation-block {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

/* ==============================================================
   DIALOG ENCAISSER
   ============================================================== */
.encaisser-dialog {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.encaisser-info {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  border-radius: 8px;
  background: var(--el-color-danger-light-9);
}
.encaisser-info span {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}
.encaisser-info strong {
  font-size: 18px;
  font-variant-numeric: tabular-nums;
}

/* ==============================================================
   RESPONSIVE
   ============================================================== */
@media (max-width: 767px) {
  .grid-2 {
    grid-template-columns: 1fr;
  }
  .header {
    flex-direction: column;
    align-items: stretch;
  }
  .header-actions {
    justify-content: stretch;
  }
  .header-actions > * {
    flex: 1;
  }
  .total-footer {
    padding: 12px;
  }
  .total-amount {
    font-size: 17px;
  }
}
</style>
