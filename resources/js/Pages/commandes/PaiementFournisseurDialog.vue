<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  fournisseur: { type: Object, default: null }, // { id, nom, solde_du }
  commande: { type: Object, default: null }, // optionnel : { id, numero_commande, reste_a_payer }
  commandes: { type: Array, default: () => [] } // optionnel : liste des commandes non soldées
})

const emit = defineEmits(['update:modelValue', 'success'])

/* ==============================================================
   ÉTAT LOCAL
   ============================================================== */
const montant = ref(0)
const modePaiement = ref('especes')
const reference = ref('')
const note = ref('')
const datePaiement = ref(new Date().toISOString().slice(0, 10))
const commandeId = ref(null)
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
    if (ouvert) {
      commandeId.value = props.commande?.id || null
      montant.value = props.commande ? Number(props.commande.reste_a_payer) : Number(props.fournisseur?.solde_du || 0)
      modePaiement.value = 'especes'
      reference.value = ''
      note.value = ''
      datePaiement.value = new Date().toISOString().slice(0, 10)
    }
  }
)

/* ==============================================================
   CALCULS
   ============================================================== */
const resteApres = computed(() => {
  if (props.commande && commandeId.value === props.commande.id) {
    return Math.max(0, Number(props.commande.reste_a_payer) - Number(montant.value || 0))
  }
  return Math.max(0, Number(props.fournisseur?.solde_du || 0) - Number(montant.value || 0))
})

const maxMontant = computed(() => {
  if (props.commande && commandeId.value === props.commande.id) {
    return Number(props.commande.reste_a_payer)
  }
  return Number(props.fournisseur?.solde_du || 0)
})

const estSolde = computed(() => resteApres.value <= 0)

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
  if (!props.fournisseur) return

  const montantNum = Number(montant.value)
  if (montantNum <= 0) {
    return ElMessage.warning('Le montant doit être supérieur à 0.')
  }

  enCours.value = true

  const payload = {
    montant: montantNum,
    commande_fournisseur_id: commandeId.value || null,
    mode_paiement: modePaiement.value || null,
    reference: reference.value || null,
    note: note.value || null,
    date_paiement: datePaiement.value || null
  }

  router.post(route('fournisseurs.paiement', props.fournisseur.id), payload, {
    preserveScroll: true,
    onSuccess: () => {
      ElMessage.success(`Paiement de ${formatPrice(montantNum)} enregistré.`)
      emit('success', payload)
      visible.value = false
    },
    onError: (errors) => {
      ElMessage.error(Object.values(errors)[0] || 'Erreur lors du paiement.')
    },
    onFinish: () => (enCours.value = false)
  })
}

const annuler = () => {
  visible.value = false
}

/* ==============================================================
   OPTIONS MODE DE PAIEMENT
   ============================================================== */
const modesPaiement = [
  { value: 'especes', label: 'Espèces' },
  { value: 'virement', label: 'Virement' },
  { value: 'cheque', label: 'Chèque' },
  { value: 'mobile_money', label: 'Mobile Money' }
]
</script>

<template>
  <ElDialog
    v-model="visible"
    title="Enregistrer un paiement fournisseur"
    width="500px"
    :close-on-click-modal="false"
    :close-on-press-escape="!enCours"
    :show-close="!enCours"
  >
    <div v-if="fournisseur">
      <!-- ============================================================
           RÉCAPITULATIF FOURNISSEUR
           ============================================================ -->
      <div class="recap">
        <div class="recap__row">
          <span>Fournisseur</span>
          <strong>{{ fournisseur.nom }}</strong>
        </div>

        <div
          v-if="commande"
          class="recap__row"
        >
          <span>Commande</span>
          <strong>{{ commande.numero_commande }}</strong>
        </div>

        <div
          v-if="commande"
          class="recap__row"
        >
          <span>Reste commande</span>
          <span>{{ formatPrice(commande.reste_a_payer) }}</span>
        </div>

        <div class="recap__row recap__row--du">
          <span>Solde total dû</span>
          <strong>{{ formatPrice(fournisseur.solde_du) }}</strong>
        </div>
      </div>

      <!-- ============================================================
           FORMULAIRE
           ============================================================ -->
      <ElForm label-width="160px">
        <!-- Choix de la commande (si on est en paiement global avec plusieurs commandes) -->
        <ElFormItem
          v-if="!commande && commandes.length > 0"
          label="Imputer à la commande"
        >
          <ElSelect
            v-model="commandeId"
            placeholder="Paiement global (sans imputation)"
            clearable
            :disabled="enCours"
            style="width: 100%"
          >
            <ElOption
              v-for="c in commandes"
              :key="c.id"
              :label="`${c.numero_commande} — ${formatPrice(c.reste_a_payer)} dû`"
              :value="c.id"
            />
          </ElSelect>
        </ElFormItem>

        <ElFormItem label="Montant payé">
          <ElInputNumber
            v-model="montant"
            :min="1"
            :max="maxMontant > 0 ? maxMontant : undefined"
            :step="500"
            :disabled="enCours"
            style="width: 100%"
          />
        </ElFormItem>

        <ElFormItem label="Mode de paiement">
          <ElSelect
            v-model="modePaiement"
            :disabled="enCours"
            style="width: 100%"
          >
            <ElOption
              v-for="m in modesPaiement"
              :key="m.value"
              :label="m.label"
              :value="m.value"
            />
          </ElSelect>
        </ElFormItem>

        <ElFormItem
          v-if="modePaiement !== 'especes'"
          label="Référence"
        >
          <ElInput
            v-model="reference"
            placeholder="N° chèque, transaction..."
            :disabled="enCours"
          />
        </ElFormItem>

        <ElFormItem label="Date du paiement">
          <ElDatePicker
            v-model="datePaiement"
            type="date"
            value-format="YYYY-MM-DD"
            format="DD/MM/YYYY"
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
            placeholder="Commentaire optionnel..."
          />
        </ElFormItem>

        <ElFormItem label="Nouveau solde">
          <ElText
            :type="estSolde ? 'success' : 'warning'"
            size="large"
          >
            {{ formatPrice(resteApres) }}
            <span v-if="estSolde"> — Fournisseur soldé ✅</span>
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
        Enregistrer le paiement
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

.recap__row--du {
  border-top: 1px solid #d1d5db;
  padding-top: 8px;
  margin-top: 8px;
  color: #dc2626;
  font-size: 18px;
}
</style>
