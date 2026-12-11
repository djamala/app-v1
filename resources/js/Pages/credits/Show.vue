<script setup>
import { Head, router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'

const props = defineProps({
  client: { type: Object, required: true }
})

/* ==============================================================
   ÉTAT LOCAL
   ============================================================== */
const ongletActif = ref('impayees') // 'impayees' | 'historique'

/* ==============================================================
   MODAL REMBOURSEMENT (réutilisable)
   ============================================================== */
const dialogRemboursement = ref(false)
const venteARembourser = ref(null)
const montantRemboursement = ref(0)
const noteRemboursement = ref('')
const enCoursRemboursement = ref(false)

const ouvrirRemboursement = (vente) => {
  venteARembourser.value = vente
  montantRemboursement.value = Number(vente.reste_a_payer)
  noteRemboursement.value = ''
  dialogRemboursement.value = true
}

const fermerRemboursement = () => {
  dialogRemboursement.value = false
  venteARembourser.value = null
  montantRemboursement.value = 0
  noteRemboursement.value = ''
}

const validerRemboursement = () => {
  const vente = venteARembourser.value
  if (!vente) return

  const montant = Number(montantRemboursement.value)
  if (montant <= 0) return ElMessage.warning('Montant invalide.')
  if (montant > Number(vente.reste_a_payer)) {
    return ElMessage.warning(`Le montant ne peut pas dépasser ${formatPrice(vente.reste_a_payer)}.`)
  }

  enCoursRemboursement.value = true

  router.post(
    route('caisse.ventes.rembourser', vente.id),
    { montant, note: noteRemboursement.value || null },
    {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success(`Remboursement de ${formatPrice(montant)} enregistré.`)
        fermerRemboursement()
      },
      onError: (errors) => {
        ElMessage.error(Object.values(errors)[0] || 'Erreur lors du remboursement.')
      },
      onFinish: () => (enCoursRemboursement.value = false)
    }
  )
}

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatPrice = (v) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(v || 0))

const formatDate = (d) => {
  if (!d) return '—'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'short',
    timeStyle: 'short'
  }).format(new Date(d))
}

/* ==============================================================
   CALCULS
   ============================================================== */
const totalImpaye = computed(() => (props.client.ventes_non_soldees || []).reduce((s, v) => s + Number(v.reste_a_payer), 0))

const libelleType = (type) => {
  const map = {
    achat_credit: 'Achat à crédit',
    remboursement: 'Remboursement',
    ajustement: 'Ajustement'
  }
  return map[type] || type
}

const typeTransactionTag = (type) => {
  if (type === 'remboursement') return 'success'
  if (type === 'achat_credit') return 'danger'
  return 'info'
}

/* ==============================================================
   NAVIGATION
   ============================================================== */
const retour = () => router.visit(route('credits.index'))

const onRemboursementSuccess = () => {
  // Inertia recharge automatiquement via la réponse du serveur
  // (router.post fait un rechargement partiel de la page)
  venteARembourser.value = null
}
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Crédit — ${client.nom}`" />

  <!-- ============================================================
       EN-TÊTE : bouton retour
       ============================================================ -->
  <div style="margin-bottom: 16px; display: flex; align-items: center; gap: 12px">
    <ElButton @click="retour">
      <AppIcon
        icon="ri:arrow-left-line"
        style="margin-right: 4px"
      />
      Retour
    </ElButton>
    <h2 style="margin: 0; font-size: 18px">Fiche crédit — {{ client.nom }}</h2>
  </div>

  <!-- ============================================================
       BANDEAU CLIENT
       ============================================================ -->
  <ElCard
    shadow="never"
    style="margin-bottom: 16px"
  >
    <div class="client-header">
      <div class="client-header__infos">
        <div class="client-header__avatar">
          <AppIcon
            icon="ri:user-3-line"
            size="32"
          />
        </div>
        <div>
          <h3 style="margin: 0 0 4px">{{ client.nom }}</h3>
          <div class="client-header__meta">
            <span v-if="client.telephone"> <AppIcon icon="ri:phone-line" /> {{ client.telephone }} </span>
            <span v-if="client.adresse"> <AppIcon icon="ri:map-pin-line" /> {{ client.adresse }} </span>
            <ElTag
              :type="client.type_client === 'gros' ? 'warning' : 'info'"
              size="small"
              round
            >
              {{ client.type_client === 'gros' ? 'Grossiste' : 'Détail' }}
            </ElTag>
          </div>
        </div>
      </div>

      <div class="client-header__solde">
        <span class="client-header__solde-label">Solde dû total</span>
        <span
          class="client-header__solde-valeur"
          :style="{ color: Number(client.solde_actuel) > 0 ? '#dc2626' : '#16a34a' }"
        >
          {{ formatPrice(client.solde_actuel) }}
        </span>
      </div>
    </div>
  </ElCard>

  <!-- ============================================================
       STATISTIQUES RAPIDES
       ============================================================ -->
  <ElRow
    :gutter="12"
    style="margin-bottom: 16px"
  >
    <ElCol
      :xs="24"
      :sm="8"
    >
      <ElCard shadow="never">
        <div class="stat">
          <span class="stat__label">Ventes impayées</span>
          <strong class="stat__value">{{ client.ventes_non_soldees?.length || 0 }}</strong>
        </div>
      </ElCard>
    </ElCol>
    <ElCol
      :xs="24"
      :sm="8"
    >
      <ElCard shadow="never">
        <div class="stat">
          <span class="stat__label">Total impayé</span>
          <strong
            class="stat__value"
            style="color: #dc2626"
          >
            {{ formatPrice(totalImpaye) }}
          </strong>
        </div>
      </ElCard>
    </ElCol>
    <ElCol
      :xs="24"
      :sm="8"
    >
      <ElCard shadow="never">
        <div class="stat">
          <span class="stat__label">Transactions</span>
          <strong class="stat__value">{{ client.transactions?.length || 0 }}</strong>
        </div>
      </ElCard>
    </ElCol>
  </ElRow>

  <!-- ============================================================
       ONGLETS
       ============================================================ -->
  <ElCard shadow="never">
    <ElTabs v-model="ongletActif">
      <!-- ========================================================
           ONGLET 1 : VENTES IMPAYÉES
           ======================================================== -->
      <ElTabPane name="impayees">
        <template #label>
          <span class="tab-label">
            <AppIcon icon="ri:error-warning-line" />
            Ventes impayées
            <ElBadge
              :value="client.ventes_non_soldees?.length || 0"
              type="danger"
              :hidden="!client.ventes_non_soldees?.length"
            />
          </span>
        </template>

        <ElEmpty
          v-if="!client.ventes_non_soldees?.length"
          description="Aucune vente impayée pour ce client 🎉"
          :image-size="100"
        />

        <ElTable
          v-else
          :data="client.ventes_non_soldees"
          stripe
        >
          <ElTableColumn
            prop="numero_recu"
            label="N° Reçu"
            min-width="150"
          >
            <template #default="{ row }">
              <span style="font-weight: 600; color: var(--el-color-primary)">
                {{ row.numero_recu }}
              </span>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Date"
            min-width="140"
          >
            <template #default="{ row }">
              {{ formatDate(row.created_at) }}
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Total"
            min-width="120"
            align="right"
          >
            <template #default="{ row }">
              {{ formatPrice(row.total) }}
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Payé"
            min-width="120"
            align="right"
          >
            <template #default="{ row }">
              {{ formatPrice(row.montant_paye) }}
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Reste dû"
            min-width="130"
            align="right"
          >
            <template #default="{ row }">
              <strong style="color: #dc2626">
                {{ formatPrice(row.reste_a_payer) }}
              </strong>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Actions"
            width="150"
            align="center"
            fixed="right"
          >
            <template #default="{ row }">
              <ElButton
                type="primary"
                size="small"
                @click="ouvrirRemboursement(row)"
              >
                <AppIcon
                  icon="ri:money-dollar-circle-line"
                  style="margin-right: 4px"
                />
                Encaisser
              </ElButton>
            </template>
          </ElTableColumn>
        </ElTable>

        <!-- Total pied de tableau -->
        <div
          v-if="client.ventes_non_soldees?.length"
          class="total-footer"
        >
          <span>Total à recouvrer</span>
          <strong style="color: #dc2626; font-size: 20px">
            {{ formatPrice(totalImpaye) }}
          </strong>
        </div>
      </ElTabPane>

      <!-- ========================================================
           ONGLET 2 : HISTORIQUE DES TRANSACTIONS
           ======================================================== -->
      <ElTabPane name="historique">
        <template #label>
          <span class="tab-label">
            <AppIcon icon="ri:history-line" />
            Historique
          </span>
        </template>

        <ElEmpty
          v-if="!client.transactions?.length"
          description="Aucune transaction enregistrée"
          :image-size="100"
        />

        <ElTable
          v-else
          :data="client.transactions"
          stripe
        >
          <ElTableColumn
            label="Date"
            min-width="140"
          >
            <template #default="{ row }">
              {{ formatDate(row.created_at) }}
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Type"
            width="150"
            align="center"
          >
            <template #default="{ row }">
              <ElTag
                :type="typeTransactionTag(row.type)"
                effect="light"
                round
              >
                {{ libelleType(row.type) }}
              </ElTag>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Montant"
            min-width="130"
            align="right"
          >
            <template #default="{ row }">
              <strong
                :style="{
                  color: Number(row.montant) > 0 ? '#dc2626' : '#16a34a'
                }"
              >
                {{ Number(row.montant) > 0 ? '+' : '' }}{{ formatPrice(row.montant) }}
              </strong>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Note"
            min-width="220"
          >
            <template #default="{ row }">
              <span style="color: var(--el-text-color-regular)">
                {{ row.note || '—' }}
              </span>
            </template>
          </ElTableColumn>

          <ElTableColumn
            label="Vente liée"
            width="150"
            align="center"
          >
            <template #default="{ row }">
              <ElTag
                v-if="row.vente_id"
                size="small"
                effect="plain"
              >
                #{{ row.vente_id }}
              </ElTag>
              <span
                v-else
                style="color: var(--el-text-color-placeholder)"
                >—</span
              >
            </template>
          </ElTableColumn>
        </ElTable>
      </ElTabPane>
    </ElTabs>
  </ElCard>

  <!-- ============================================================
       MODAL REMBOURSEMENT (même composant que Impayés)
       ============================================================ -->
  <RemboursementDialog
    v-model="dialogRemboursement"
    :vente="venteARembourser"
    :client-nom="venteARembourser?.client?.nom"
    @success="onRemboursementSuccess"
  />
</template>

<style scoped>
/* ==============================================================
   EN-TÊTE CLIENT
   ============================================================== */
.client-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 24px;
  flex-wrap: wrap;
}

.client-header__infos {
  display: flex;
  align-items: center;
  gap: 16px;
}

.client-header__avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.client-header__meta {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.client-header__meta span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.client-header__solde {
  text-align: right;
}

.client-header__solde-label {
  display: block;
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-bottom: 4px;
}

.client-header__solde-valeur {
  font-size: 26px;
  font-weight: 700;
}

/* ==============================================================
   STATISTIQUES
   ============================================================== */
.stat {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.stat__label {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.stat__value {
  font-size: 22px;
  font-weight: 600;
}

/* ==============================================================
   ONGLETS
   ============================================================== */
.tab-label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

/* ==============================================================
   PIED DE TABLEAU
   ============================================================== */
.total-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 16px;
  padding: 12px 16px;
  background: var(--el-fill-color-light);
  border-radius: 8px;
  font-weight: 600;
}

/* ==============================================================
   MODAL REMBOURSEMENT
   ============================================================== */
.remboursement-recap {
  background: #f3f4f6;
  border-radius: 8px;
  padding: 12px 16px;
  margin-bottom: 16px;
}

.remboursement-recap__row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 6px;
}

.remboursement-recap__row:last-child {
  margin-bottom: 0;
}

.remboursement-recap__row--reste {
  border-top: 1px solid #d1d5db;
  padding-top: 8px;
  margin-top: 8px;
  color: #dc2626;
  font-size: 18px;
}

/* ==============================================================
   RESPONSIVE
   ============================================================== */
@media (max-width: 767px) {
  .client-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .client-header__solde {
    text-align: left;
    width: 100%;
    padding-top: 12px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .total-footer {
    flex-direction: column;
    gap: 8px;
    align-items: flex-start;
  }
}
</style>
