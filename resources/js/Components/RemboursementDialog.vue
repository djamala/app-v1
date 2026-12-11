<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  vente: { type: Object, default: null },
  clientNom: { type: String, default: null }
})

const emit = defineEmits(['update:modelValue', 'success'])

/* ==============================================================
   ÉTAT LOCAL
   ============================================================== */
const montant = ref(0)
const note = ref('')
const modePaiement = ref('espece')
const enCours = ref(false)

const modesPaiement = [
  { value: 'espece', label: 'Espèces', icon: 'ri:money-cny-circle-line' },
  { value: 'mobile_money', label: 'Mobile Money', icon: 'ri:smartphone-line' },
  { value: 'carte', label: 'Carte', icon: 'ri:bank-card-line' },
  { value: 'virement', label: 'Virement', icon: 'ri:exchange-line' }
]

/* ==============================================================
   VISIBILITÉ (v-model)
   ============================================================== */
const visible = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v)
})

/* ==============================================================
   INITIALISATION À L'OUVERTURE
   ============================================================== */
watch(
  () => props.modelValue,
  (ouvert) => {
    if (ouvert && props.vente) {
      montant.value = Number(props.vente.reste_a_payer)
      note.value = ''
      modePaiement.value = 'espece'
    }
  }
)

/* ==============================================================
   CALCULS
   ============================================================== */
const total = computed(() => Number(props.vente?.total || 0))
const dejaPaye = computed(() => Number(props.vente?.montant_paye || 0))
const resteActuel = computed(() => Number(props.vente?.reste_a_payer || 0))
const montantNum = computed(() => Number(montant.value || 0))

const nouveauReste = computed(() => Math.max(0, resteActuel.value - montantNum.value))
const estSoldee = computed(() => props.vente && montantNum.value >= resteActuel.value && montantNum.value > 0)

const tauxActuel = computed(() => {
  if (total.value <= 0) return 0
  return Math.min(100, Math.round((dejaPaye.value / total.value) * 100))
})

const tauxApres = computed(() => {
  if (total.value <= 0) return 0
  const nouveauPaye = dejaPaye.value + montantNum.value
  return Math.min(100, Math.round((nouveauPaye / total.value) * 100))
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

/* ==============================================================
   RACCOURCIS MONTANT
   ============================================================== */
const setPourcentage = (pct) => {
  montant.value = Math.round(resteActuel.value * (pct / 100))
}

const setMontantExact = () => {
  montant.value = resteActuel.value
}

/* ==============================================================
   VALIDATION + ENVOI
   ============================================================== */
const valider = () => {
  const vente = props.vente
  if (!vente) return

  if (montantNum.value <= 0) {
    return ElMessage.warning('Le montant doit être supérieur à 0.')
  }
  if (montantNum.value > resteActuel.value) {
    return ElMessage.warning(`Le montant ne peut pas dépasser ${formatPrice(resteActuel.value)}.`)
  }

  enCours.value = true

  router.post(
    route('caisse.ventes.rembourser', vente.id),
    {
      montant: montantNum.value,
      mode_paiement: modePaiement.value,
      note: note.value || null
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success(estSoldee.value ? `Vente soldée — ${formatPrice(montantNum.value)} encaissés.` : `Remboursement de ${formatPrice(montantNum.value)} enregistré.`)
        emit('success', vente)
        visible.value = false
      },
      onError: (errors) => {
        ElMessage.error(Object.values(errors)[0] || 'Erreur lors du remboursement.')
      },
      onFinish: () => (enCours.value = false)
    }
  )
}

const annuler = () => {
  visible.value = false
}
</script>

<template>
  <ElDialog
    v-model="visible"
    width="560px"
    :close-on-click-modal="false"
    :close-on-press-escape="!enCours"
    :show-close="!enCours"
    class="remboursement-dialog"
    top="6vh"
  >
    <!-- ============================================================
         HEADER PERSONNALISÉ
         ============================================================ -->
    <template #header>
      <div class="dlg-header">
        <div
          class="dlg-header__badge"
          :class="{ 'is-soldee': estSoldee }"
        >
          <AppIcon :icon="estSoldee ? 'ri:check-double-line' : 'ri:money-dollar-circle-line'" />
        </div>
        <div class="dlg-header__text">
          <h3>Encaisser un paiement</h3>
          <span
            v-if="vente"
            class="dlg-header__ref"
          >
            Reçu <strong>#{{ vente.numero_recu }}</strong>
            <template v-if="clientNom"> · {{ clientNom }}</template>
          </span>
        </div>
        <ElTag
          :type="estSoldee ? 'success' : 'warning'"
          effect="dark"
          round
          class="dlg-header__tag"
        >
          {{ estSoldee ? 'Solder la vente' : 'Paiement partiel' }}
        </ElTag>
      </div>
    </template>

    <div
      v-if="vente"
      class="dlg-body"
    >
      <!-- ============================================================
           CARTES FINANCIÈRES
           ============================================================ -->
      <div class="finance-grid">
        <div class="finance-card">
          <span class="finance-label">Total vente</span>
          <strong class="finance-value">{{ formatPrice(total) }}</strong>
        </div>
        <div class="finance-card finance-card--success">
          <span class="finance-label">Déjà payé</span>
          <strong class="finance-value">{{ formatPrice(dejaPaye) }}</strong>
        </div>
        <div class="finance-card finance-card--danger">
          <span class="finance-label">Reste à payer</span>
          <strong class="finance-value">{{ formatPrice(resteActuel) }}</strong>
        </div>
        <div
          class="finance-card"
          :class="estSoldee ? 'finance-card--success' : 'finance-card--warning'"
        >
          <span class="finance-label">Après paiement</span>
          <strong class="finance-value">{{ formatPrice(nouveauReste) }}</strong>
        </div>
      </div>

      <!-- ============================================================
           BARRE DE PROGRESSION
           ============================================================ -->
      <div class="progress-block">
        <div class="progress-block__head">
          <span>Progression du paiement</span>
          <strong>{{ tauxApres }}%</strong>
        </div>
        <ElProgress
          :percentage="tauxApres"
          :status="estSoldee ? 'success' : ''"
          :stroke-width="10"
          :show-text="false"
        />
        <div class="progress-block__legend">
          <span>Payé : {{ formatPrice(dejaPaye + montantNum) }}</span>
          <span>Reste : {{ formatPrice(nouveauReste) }}</span>
        </div>
      </div>

      <!-- ============================================================
           MONTANT
           ============================================================ -->
      <ElForm
        label-position="top"
        class="dlg-form"
      >
        <ElFormItem>
          <template #label>
            <div class="label-with-actions">
              <span>Montant à encaisser</span>
              <div class="quick-actions">
                <ElButton
                  size="small"
                  text
                  @click="setPourcentage(25)"
                  >25%</ElButton
                >
                <ElButton
                  size="small"
                  text
                  @click="setPourcentage(50)"
                  >50%</ElButton
                >
                <ElButton
                  size="small"
                  text
                  @click="setPourcentage(75)"
                  >75%</ElButton
                >
                <ElButton
                  size="small"
                  type="primary"
                  text
                  @click="setMontantExact"
                >
                  Tout solder
                </ElButton>
              </div>
            </div>
          </template>

          <ElInputNumber
            v-model="montant"
            :min="1"
            :max="resteActuel"
            :step="500"
            :disabled="enCours"
            controls-position="right"
            size="large"
            style="width: 100%"
          >
            <template #prefix><strong>FCFA</strong></template>
          </ElInputNumber>
        </ElFormItem>

        <!-- ============================================================
             MODE DE PAIEMENT
             ============================================================ -->
        <ElFormItem label="Mode de paiement">
          <ElRadioGroup
            v-model="modePaiement"
            :disabled="enCours"
            class="mode-group"
          >
            <ElRadioButton
              v-for="m in modesPaiement"
              :key="m.value"
              :value="m.value"
            >
              <AppIcon
                :icon="m.icon"
                style="margin-right: 4px"
              />
              {{ m.label }}
            </ElRadioButton>
          </ElRadioGroup>
        </ElFormItem>

        <!-- ============================================================
             NOTE
             ============================================================ -->
        <ElFormItem label="Note (optionnel)">
          <ElInput
            v-model="note"
            type="textarea"
            :rows="2"
            :disabled="enCours"
            placeholder="Ex : paiement partiel, acompte, remboursement..."
            maxlength="200"
            show-word-limit
          />
        </ElFormItem>
      </ElForm>
    </div>

    <!-- ============================================================
         FOOTER
         ============================================================ -->
    <template #footer>
      <div class="dlg-footer">
        <div
          v-if="vente && montantNum > 0"
          class="dlg-footer__summary"
        >
          <span>Vous encaissez</span>
          <strong>{{ formatPrice(montantNum) }}</strong>
        </div>
        <div class="dlg-footer__actions">
          <ElButton
            :disabled="enCours"
            @click="annuler"
            >Annuler</ElButton
          >
          <ElButton
            type="primary"
            :loading="enCours"
            :disabled="!montant || montant <= 0"
            size="large"
            @click="valider"
          >
            <AppIcon
              icon="ri:check-line"
              style="margin-right: 6px"
            />
            {{ estSoldee ? 'Solder la vente' : 'Enregistrer le paiement' }}
          </ElButton>
        </div>
      </div>
    </template>
  </ElDialog>
</template>

<style scoped>
/* ==============================================================
   HEADER
   ============================================================== */
.dlg-header {
  display: flex;
  align-items: center;
  gap: 14px;
}
.dlg-header__badge {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-size: 22px;
}
.dlg-header__badge.is-soldee {
  background: var(--el-color-success-light-9);
  color: var(--el-color-success);
}
.dlg-header__text h3 {
  margin: 0;
  font-size: 17px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.dlg-header__ref {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.dlg-header__ref strong {
  color: var(--el-color-primary);
  font-family: 'JetBrains Mono', monospace;
}
.dlg-header__tag {
  margin-left: auto;
}

/* ==============================================================
   BODY
   ============================================================== */
.dlg-body {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

/* ==============================================================
   CARTES FINANCIÈRES
   ============================================================== */
.finance-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 10px;
}
.finance-card {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 10px 12px;
  border-radius: 10px;
  background: var(--el-fill-color-lighter);
  border: 1px solid var(--el-border-color-lighter);
}
.finance-card--success {
  background: var(--el-color-success-light-9);
  border-color: var(--el-color-success-light-7);
}
.finance-card--warning {
  background: var(--el-color-warning-light-9);
  border-color: var(--el-color-warning-light-7);
}
.finance-card--danger {
  background: var(--el-color-danger-light-9);
  border-color: var(--el-color-danger-light-7);
}
.finance-label {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  color: var(--el-text-color-secondary);
}
.finance-value {
  font-size: 15px;
  font-variant-numeric: tabular-nums;
  color: var(--el-text-color-primary);
}

/* ==============================================================
   PROGRESSION
   ============================================================== */
.progress-block {
  padding: 12px 14px;
  border-radius: 10px;
  background: var(--el-fill-color-lighter);
}
.progress-block__head {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  margin-bottom: 8px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}
.progress-block__head strong {
  font-size: 15px;
  color: var(--el-text-color-primary);
}
.progress-block__legend {
  display: flex;
  justify-content: space-between;
  margin-top: 6px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

/* ==============================================================
   FORM
   ============================================================== */
.dlg-form :deep(.el-form-item__label) {
  font-weight: 500;
}
.label-with-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  gap: 12px;
}
.quick-actions {
  display: flex;
  gap: 2px;
}
.mode-group :deep(.el-radio-button__inner) {
  display: inline-flex;
  align-items: center;
}

/* ==============================================================
   FOOTER
   ============================================================== */
.dlg-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.dlg-footer__summary {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}
.dlg-footer__summary span {
  font-size: 11px;
  text-transform: uppercase;
  color: var(--el-text-color-secondary);
}
.dlg-footer__summary strong {
  font-size: 18px;
  color: var(--el-color-primary);
  font-variant-numeric: tabular-nums;
}
.dlg-footer__actions {
  display: flex;
  gap: 8px;
  margin-left: auto;
}

/* ==============================================================
   RESPONSIVE
   ============================================================== */
@media (max-width: 600px) {
  .finance-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .dlg-header {
    flex-wrap: wrap;
  }
  .dlg-header__tag {
    margin-left: 0;
  }
  .dlg-footer {
    flex-direction: column;
    align-items: stretch;
  }
  .dlg-footer__actions {
    margin-left: 0;
  }
  .dlg-footer__actions > * {
    flex: 1;
  }
  .label-with-actions {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
