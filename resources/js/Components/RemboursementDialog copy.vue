<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  vente: { type: Object, default: null }, // la vente à rembourser
  clientNom: { type: String, default: null } // optionnel : nom du client
})

const emit = defineEmits(['update:modelValue', 'success'])

/* ==============================================================
   ÉTAT LOCAL
   ============================================================== */
const montant = ref(0)
const note = ref('')
const enCours = ref(false)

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
    }
  }
)

/* ==============================================================
   CALCULS
   ============================================================== */
const nouveauReste = computed(() => {
  if (!props.vente) return 0
  return Math.max(0, Number(props.vente.reste_a_payer) - Number(montant.value || 0))
})

const estSoldee = computed(() => props.vente && Number(montant.value) >= Number(props.vente.reste_a_payer))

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
   VALIDATION + ENVOI
   ============================================================== */
const valider = () => {
  const vente = props.vente
  if (!vente) return

  const montantNum = Number(montant.value)
  if (montantNum <= 0) {
    return ElMessage.warning('Le montant doit être supérieur à 0.')
  }
  if (montantNum > Number(vente.reste_a_payer)) {
    return ElMessage.warning(`Le montant ne peut pas dépasser ${formatPrice(vente.reste_a_payer)}.`)
  }

  enCours.value = true

  router.post(
    route('caisse.ventes.rembourser', vente.id),
    {
      montant: montantNum,
      note: note.value || null
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success(`Remboursement de ${formatPrice(montantNum)} enregistré.`)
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
    title="Encaisser un remboursement"
    width="460px"
    :close-on-click-modal="false"
    :close-on-press-escape="!enCours"
    :show-close="!enCours"
  >
    <div v-if="vente">
      <!-- ============================================================
           RÉCAPITULATIF
           ============================================================ -->
      <div class="recap">
        <div class="recap__row">
          <span>Reçu</span>
          <strong>{{ vente.numero_recu }}</strong>
        </div>

        <div
          v-if="clientNom"
          class="recap__row"
        >
          <span>Client</span>
          <strong>{{ clientNom }}</strong>
        </div>

        <div class="recap__row">
          <span>Total vente</span>
          <strong>{{ formatPrice(vente.total) }}</strong>
        </div>

        <div class="recap__row">
          <span>Déjà payé</span>
          <span>{{ formatPrice(vente.montant_paye) }}</span>
        </div>

        <div class="recap__row recap__row--reste">
          <span>Reste à payer</span>
          <strong>{{ formatPrice(vente.reste_a_payer) }}</strong>
        </div>
      </div>

      <!-- ============================================================
           FORMULAIRE
           ============================================================ -->
      <ElForm label-width="140px">
        <ElFormItem label="Montant reçu">
          <ElInputNumber
            v-model="montant"
            :min="1"
            :max="Number(vente.reste_a_payer)"
            :step="500"
            :disabled="enCours"
            style="width: 100%"
          />
        </ElFormItem>

        <ElFormItem label="Note">
          <ElInput
            v-model="note"
            type="textarea"
            :rows="2"
            :disabled="enCours"
            placeholder="Ex: paiement partiel, acompte..."
          />
        </ElFormItem>

        <ElFormItem label="Nouveau reste">
          <ElText
            :type="estSoldee ? 'success' : 'warning'"
            size="large"
          >
            {{ formatPrice(nouveauReste) }}
            <span v-if="estSoldee"> — Vente soldée ✅</span>
          </ElText>
        </ElFormItem>
      </ElForm>
    </div>

    <!-- ============================================================
         FOOTER
         ============================================================ -->
    <template #footer>
      <ElButton
        :disabled="enCours"
        @click="annuler"
      >
        Annuler
      </ElButton>
      <ElButton
        type="primary"
        :loading="enCours"
        :disabled="!montant || montant <= 0"
        @click="valider"
      >
        Enregistrer le remboursement
      </ElButton>
    </template>
  </ElDialog>
</template>

<style scoped>
.recap {
  background: #f3f4f6;
  border-radius: 8px;
  padding: 12px 16px;
  margin-bottom: 16px;
}

.recap__row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 6px;
}

.recap__row:last-child {
  margin-bottom: 0;
}

.recap__row--reste {
  border-top: 1px solid #d1d5db;
  padding-top: 8px;
  margin-top: 8px;
  color: #dc2626;
  font-size: 18px;
}
</style>
