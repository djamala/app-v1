<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, reactive, ref } from 'vue'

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

const today = () => new Date().toISOString().slice(0, 10)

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

const statutLabel = computed(
  () => props.commande.libelle_statut || statutOptions.find((s) => s.value === props.commande.statut)?.label || props.commande.statut
)

/* ==============================================================
   ÉTAT DÉRIVÉ
   ============================================================== */
const peutValider = computed(() => props.commande.statut === 'brouillon')

const peutReceptionner = computed(() => ['commandee', 'recue_partielle'].includes(props.commande.statut))

const aSoldeDu = computed(() => Number(props.commande.reste_a_payer) > 0)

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
        ElMessage.error(Object.values(errors || {})[0] || 'Erreur lors de la validation.')
      },
      onFinish: () => (processing.value = false)
    }
  )
}

/* ==============================================================
   RÉCEPTION
   ============================================================== */
const dialogReception = ref(false)
const savingReception = ref(false)

const receptionForm = reactive({
  date_reception: today(),
  mettre_a_jour_prix: false,
  receptions: []
})

// Écart entre le prix réel saisi et le prix commandé
const ecartPrix = (r) => (Number(r.prix_unitaire_reel) || 0) - (Number(r.prix_unitaire) || 0)

const ouvrirReception = () => {
  receptionForm.date_reception = today()
  receptionForm.mettre_a_jour_prix = false

  // Lignes non encore totalement reçues, quantité par défaut = quantite_restante
  receptionForm.receptions = props.commande.lignes
    .filter((l) => Number(l.quantite_restante) > 0)
    .map((l) => ({
      ligne_id: l.id,
      produit_id: l.produit?.id ?? null,
      produit_nom: l.produit?.nom ?? '—',
      unite: l.produit?.unite ?? '',
      quantite_commandee: Number(l.quantite_commandee),
      quantite_recue: Number(l.quantite_recue),
      quantite_restante: Number(l.quantite_restante),
      quantite: Number(l.quantite_restante), // pré-remplissage
      prix_unitaire: Number(l.prix_unitaire), // prix commandé (référence)
      prix_unitaire_reel: Number(l.prix_unitaire_reel ?? l.prix_unitaire),
      note_ecart: l.note_ecart ?? ''
    }))

  if (!receptionForm.receptions.length) {
    return ElMessage.info('Toutes les lignes sont déjà réceptionnées.')
  }

  dialogReception.value = true
}

const envoyerReception = () => {
  const lignesARecevoir = receptionForm.receptions.filter((r) => Number(r.quantite) > 0)

  if (!lignesARecevoir.length) {
    return ElMessage.warning('Saisissez au moins une quantité à réceptionner.')
  }

  // Motif obligatoire si le prix diffère du prix commandé
  const sansMotif = lignesARecevoir.some((r) => ecartPrix(r) !== 0 && !r.note_ecart?.trim())
  if (sansMotif) {
    return ElMessage.warning("Renseignez le motif de l'écart pour les prix modifiés.")
  }

  const receptions = lignesARecevoir.map((r) => ({
    ligne_id: r.ligne_id,
    quantite: Number(r.quantite),
    prix_unitaire_reel: Number(r.prix_unitaire_reel),
    note_ecart: r.note_ecart?.trim() || null
  }))

  savingReception.value = true
  router.post(
    route('commandes.receptionner', props.commande.id),
    {
      date_reception: receptionForm.date_reception || null,
      mettre_a_jour_prix: receptionForm.mettre_a_jour_prix,
      receptions
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success('Réception enregistrée.')
        dialogReception.value = false
      },
      onError: (errors) => {
        ElMessage.error(Object.values(errors || {})[0] || 'Erreur lors de la réception.')
      },
      onFinish: () => (savingReception.value = false)
    }
  )
}

/* ==============================================================
   TOTAUX DE RÉCEPTION
   ============================================================== */
const totalQuantite = computed(() => receptionForm.receptions.reduce((sum, r) => sum + Number(r.quantite || 0), 0))

const totalARecevoir = computed(() =>
  receptionForm.receptions.reduce((sum, r) => sum + Number(r.quantite || 0) * Number(r.prix_unitaire_reel || 0), 0)
)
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
        {{ statutLabel }}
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
    </div>
  </div>

  <!-- ==========================================================
       CARTES : INFOS + MONTANTS
       ========================================================== -->
  <div class="cards-grid">
    <!-- Infos commande -->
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

    <!-- Montants -->
    <ElCard shadow="never">
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:wallet-line" />
          <span>Montants</span>
        </div>
      </template>

      <div class="montants">
        <div class="montant">
          <span class="montant__label">Total</span>
          <span class="montant__value">{{ formatPrice(commande.total) }}</span>
        </div>
        <div class="montant">
          <span class="montant__label">Payé</span>
          <span class="montant__value montant__value--success">
            {{ formatPrice(commande.montant_paye) }}
          </span>
        </div>
        <div class="montant">
          <span class="montant__label">Reste à payer</span>
          <span
            class="montant__value"
            :class="{ 'montant__value--danger': aSoldeDu }"
          >
            {{ formatPrice(commande.reste_a_payer) }}
          </span>
        </div>
        <ElTag
          :type="aSoldeDu ? 'danger' : 'success'"
          effect="light"
          round
        >
          {{ aSoldeDu ? 'Solde dû' : 'Soldée' }}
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
        min-width="180"
      >
        <template #default="{ row }">
          <div>{{ row.produit?.nom || '—' }}</div>
          <ElText
            size="small"
            type="info"
          >
            {{ row.produit?.categorie || '—' }}
          </ElText>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Qté"
        width="110"
        align="center"
      >
        <template #default="{ row }"> {{ row.quantite_commandee }} {{ row.produit?.unite }} </template>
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
        <template #default="{ row }">
          {{ formatPrice(row.prix_unitaire_reel) }}
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Écart"
        width="130"
        align="right"
      >
        <template #default="{ row }">
          <span
            v-if="row.ecart_prix === 0"
            style="color: var(--el-text-color-placeholder)"
            >—</span
          >
          <span
            v-else
            :style="{ color: row.ecart_prix > 0 ? '#f56c6c' : '#67c23a', fontWeight: 600 }"
          >
            {{ row.ecart_prix > 0 ? '+' : '' }}{{ formatPrice(row.ecart_prix) }}
          </span>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Sous-total réel"
        width="140"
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
        label="Enregistré par"
        min-width="150"
      >
        <template #default="{ row }">
          {{ row.user?.name || '-' }}
        </template>
      </ElTableColumn>
    </ElTable>

    <ElEmpty
      v-else
      description="Aucun paiement enregistré"
      :image-size="80"
    />
  </ElCard>

  <!-- ==========================================================
       DIALOG RÉCEPTION
       ========================================================== -->
  <ElDialog
    v-model="dialogReception"
    title="Réception de la commande fournisseur"
    width="95%"
    top="3vh"
    :close-on-click-modal="!savingReception"
    :close-on-press-escape="!savingReception"
    :show-close="!savingReception"
  >
    <div class="reception-dialog-content">
      <ElForm label-position="top">
        <ElFormItem label="Date de réception">
          <ElDatePicker
            v-model="receptionForm.date_reception"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="Date de réception"
            style="width: 100%"
          />
        </ElFormItem>

        <ElTable
          :data="receptionForm.receptions"
          stripe
          border
          size="small"
          header-cell-class-name="table-header"
        >
          <!-- Produit + unité -->
          <ElTableColumn
            label="Produit"
            min-width="180"
            fixed="left"
          >
            <template #default="{ row }">
              <strong>{{ row.produit_nom }}</strong>
              <small
                v-if="row.unite"
                style="color: var(--el-text-color-secondary)"
              >
                ({{ row.unite }})
              </small>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Commandée"
            width="95"
            align="center"
          >
            <template #default="{ row }">
              {{ row.quantite_commandee }}
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Déjà reçue"
            width="95"
            align="center"
          >
            <template #default="{ row }">
              {{ row.quantite_recue }}
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Restante"
            width="95"
            align="center"
          >
            <template #default="{ row }">
              <ElTag
                :type="row.quantite_restante > 0 ? 'warning' : 'success'"
                effect="plain"
                round
                size="small"
              >
                {{ row.quantite_restante }}
              </ElTag>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="À réceptionner"
            width="145"
            align="center"
          >
            <template #default="{ row }">
              <ElInputNumber
                v-model="row.quantite"
                :min="0"
                :max="row.quantite_restante"
                :step="1"
                :precision="0"
                size="small"
                controls-position="right"
                style="width: 100%"
                :disabled="row.quantite_restante <= 0"
              />
            </template>
          </ElTableColumn>

          <!-- Prix commandé (référence) -->
          <ElTableColumn
            label="Prix commandé"
            width="120"
            align="right"
          >
            <template #default="{ row }">
              {{ formatPrice(row.prix_unitaire) }}
            </template>
          </ElTableColumn>

          <!-- Prix réel saisi -->
          <ElTableColumn
            label="Prix réel"
            width="150"
          >
            <template #default="{ row }">
              <ElInputNumber
                v-model="row.prix_unitaire_reel"
                :min="0"
                :precision="2"
                :step="100"
                size="small"
                controls-position="right"
                style="width: 100%"
              />
            </template>
          </ElTableColumn>

          <!-- Écart calculé -->
          <ElTableColumn
            label="Écart"
            width="110"
            align="center"
          >
            <template #default="{ row }">
              <span
                v-if="ecartPrix(row) === 0"
                style="color: var(--el-text-color-placeholder)"
                >—</span
              >
              <span
                v-else
                :style="{ color: ecartPrix(row) > 0 ? '#f56c6c' : '#67c23a', fontWeight: 600 }"
              >
                {{ ecartPrix(row) > 0 ? '+' : '' }}{{ formatPrice(ecartPrix(row)) }}
              </span>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Note sur l'écart"
            min-width="180"
          >
            <template #default="{ row }">
              <ElInput
                v-model="row.note_ecart"
                :placeholder="ecartPrix(row) !== 0 ? 'Motif obligatoire...' : 'Motif de l\'écart...'"
                size="small"
                maxlength="255"
                show-word-limit
              />
            </template>
          </ElTableColumn>
        </ElTable>

        <div class="total-row total-row--small">
          <span class="total-label">Total à réceptionner</span>
          <span class="total-value">{{ formatPrice(totalARecevoir) }}</span>
        </div>

        <ElDivider />

        <ElFormItem>
          <ElCheckbox v-model="receptionForm.mettre_a_jour_prix"> Mettre à jour le prix d'achat du produit avec le prix réel de réception </ElCheckbox>
        </ElFormItem>

        <ElAlert
          v-if="receptionForm.mettre_a_jour_prix"
          title="Mise à jour des prix activée"
          description="Les prix d'achat des produits seront actualisés après validation de la réception."
          type="info"
          :closable="false"
          show-icon
        />
      </ElForm>
    </div>

    <template #footer>
      <div class="dialog-footer">
        <ElButton
          :disabled="savingReception"
          @click="dialogReception = false"
        >
          Annuler
        </ElButton>

        <ElButton
          type="success"
          :loading="savingReception"
          :disabled="totalQuantite <= 0"
          @click="envoyerReception"
        >
          <AppIcon
            icon="ri:check-line"
            style="margin-right: 4px"
          />
          Enregistrer la réception
        </ElButton>
      </div>
    </template>
  </ElDialog>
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
