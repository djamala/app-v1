<!-- resources/js/Components/PaiementForm.vue -->
<script setup>
import { useForm } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'

const props = defineProps({
  visible: { type: Boolean, required: true },
  facture: { type: Object, required: true },
  moyensPaiement: { type: Array, required: true }
})

const emit = defineEmits(['update:visible', 'success'])

const formRef = ref(null)
const today = () => new Date().toISOString().slice(0, 10)

const form = useForm({
  date_paiement: today(),
  montant: 0,
  moyen_paiement_id: null,
  reference: '',
  note: ''
})

const resteAPayer = computed(() => Number(props.facture.reste_a_payer) || 0)
const nouveauReste = computed(() => Math.max(0, +(resteAPayer.value - (Number(form.montant) || 0)).toFixed(2)))
const pourcentage = computed(() => (resteAPayer.value > 0 ? Math.min(100, Math.round(((Number(form.montant) || 0) / resteAPayer.value) * 100)) : 0))
const estSolde = computed(() => nouveauReste.value === 0 && form.montant > 0)

const formatMontant = (valeur) =>
  new Intl.NumberFormat('fr-FR', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2
  }).format(Number(valeur) || 0)

const moyenSelectionne = computed(() => props.moyensPaiement.find((m) => m.id === form.moyen_paiement_id))

const rules = {
  date_paiement: [{ required: true, message: 'La date de paiement est obligatoire.', trigger: 'change' }],
  montant: [
    {
      validator: (_r, v, cb) => {
        if (!v || v <= 0) return cb(new Error('Saisissez un montant supérieur à 0.'))
        if (v > resteAPayer.value) return cb(new Error('Le montant dépasse le reste à payer.'))
        cb()
      },
      trigger: 'change'
    }
  ],
  moyen_paiement_id: [{ required: true, message: 'Sélectionnez un moyen de paiement.', trigger: 'change' }]
}

const disabledDate = (date) => date.getTime() > Date.now()

watch(
  () => props.visible,
  (isOpen) => {
    if (isOpen) {
      form.date_paiement = today()
      form.montant = resteAPayer.value
      form.moyen_paiement_id = null
      form.reference = ''
      form.note = ''
      form.clearErrors()
      formRef.value?.clearValidate()
    }
  }
)

const definirMontant = (ratio) => {
  form.montant = +(resteAPayer.value * ratio).toFixed(2)
  form.clearErrors('montant')
}

const fermer = () => {
  if (form.processing) return
  emit('update:visible', false)
}

const soumettre = async () => {
  if (form.processing) return
  const valide = await formRef.value?.validate().catch(() => false)
  if (!valide) return

  form.post(route('factures-fournisseurs.paiements.store', props.facture.id), {
    preserveScroll: true,
    onSuccess: () => {
      ElMessage.success('Paiement enregistré.')
      emit('update:visible', false)
      emit('success')
    },
    onError: (errors) => {
      ElMessage.error(Object.values(errors || {}).flat()[0] || 'Erreur.')
    }
  })
}
</script>

<template>
  <ElDialog
    :model-value="visible"
    width="560px"
    align-center
    destroy-on-close
    :close-on-click-modal="false"
    :close-on-press-escape="!form.processing"
    class="paiement-dialog"
    @update:model-value="fermer"
  >
    <template #header>
      <div class="dialog-header">
        <span class="dialog-title">Enregistrer un paiement</span>
        <span
          v-if="facture.numero"
          class="dialog-subtitle"
        >
          Facture {{ facture.numero }}
          <template v-if="facture.fournisseur?.nom || facture.fournisseur_nom"> · {{ facture.fournisseur?.nom || facture.fournisseur_nom }} </template>
        </span>
      </div>
    </template>

    <!-- Récapitulatif -->
    <div class="recap">
      <div class="recap-item">
        <span class="recap-label">Reste à payer</span>
        <span class="recap-value">{{ formatMontant(resteAPayer) }}</span>
      </div>
      <div class="recap-item">
        <span class="recap-label">Ce paiement</span>
        <span class="recap-value recap-value--accent">
          {{ formatMontant(form.montant) }}
        </span>
      </div>
      <div class="recap-item">
        <span class="recap-label">Solde après paiement</span>
        <span
          class="recap-value"
          :class="{ 'recap-value--ok': estSolde }"
        >
          {{ formatMontant(nouveauReste) }}
        </span>
      </div>
      <ElProgress
        class="recap-progress"
        :percentage="pourcentage"
        :stroke-width="6"
        :show-text="false"
        :status="estSolde ? 'success' : ''"
      />
    </div>

    <ElForm
      ref="formRef"
      :model="form"
      :rules="rules"
      label-position="top"
      require-asterisk-position="right"
      :disabled="form.processing"
      @submit.prevent="soumettre"
    >
      <ElRow :gutter="16">
        <ElCol :span="12">
          <ElFormItem
            label="Date de paiement"
            prop="date_paiement"
            :error="form.errors.date_paiement"
          >
            <ElDatePicker
              v-model="form.date_paiement"
              type="date"
              format="DD/MM/YYYY"
              value-format="YYYY-MM-DD"
              :disabled-date="disabledDate"
              :clearable="false"
              style="width: 100%"
            />
          </ElFormItem>
        </ElCol>

        <ElCol :span="12">
          <ElFormItem
            label="Moyen de paiement"
            prop="moyen_paiement_id"
            :error="form.errors.moyen_paiement_id"
          >
            <ElSelect
              v-model="form.moyen_paiement_id"
              placeholder="Sélectionner…"
              filterable
              style="width: 100%"
            >
              <ElOption
                v-for="m in moyensPaiement"
                :key="m.id"
                :label="m.nom"
                :value="m.id"
              />
            </ElSelect>
          </ElFormItem>
        </ElCol>
      </ElRow>

      <ElFormItem
        label="Montant"
        prop="montant"
        :error="form.errors.montant"
      >
        <ElInputNumber
          v-model="form.montant"
          :min="0"
          :max="resteAPayer"
          :precision="2"
          :step="100"
          controls-position="right"
          style="width: 100%"
        />
        <div class="quick-amounts">
          <ElButton
            size="small"
            plain
            @click="definirMontant(1)"
          >
            Solde total
          </ElButton>
          <ElButton
            size="small"
            plain
            @click="definirMontant(0.5)"
          >
            50 %
          </ElButton>
          <ElButton
            size="small"
            plain
            @click="definirMontant(0.25)"
          >
            25 %
          </ElButton>
        </div>
      </ElFormItem>

      <ElFormItem
        label="Référence"
        :error="form.errors.reference"
      >
        <ElInput
          v-model="form.reference"
          :placeholder="moyenSelectionne ? `Référence ${moyenSelectionne.nom} (n° chèque, virement, transaction…)` : 'N° chèque, virement, mobile money…'"
          maxlength="100"
          clearable
        />
      </ElFormItem>

      <ElFormItem
        label="Note interne"
        :error="form.errors.note"
      >
        <ElInput
          v-model="form.note"
          type="textarea"
          :rows="2"
          maxlength="2000"
          show-word-limit
          resize="none"
          placeholder="Information complémentaire (facultatif)"
        />
      </ElFormItem>
    </ElForm>

    <template #footer>
      <div class="dialog-footer">
        <ElButton
          :disabled="form.processing"
          @click="fermer"
        >
          Annuler
        </ElButton>
        <ElButton
          type="success"
          :loading="form.processing"
          @click="soumettre"
        >
          {{ estSolde ? 'Enregistrer et solder' : 'Enregistrer le paiement' }}
        </ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<style scoped>
.dialog-header {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.dialog-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.dialog-subtitle {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.recap {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
  padding: 14px 16px;
  margin-bottom: 20px;
  background: var(--el-fill-color-light);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
}
.recap-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.recap-label {
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  color: var(--el-text-color-secondary);
}
.recap-value {
  font-size: 18px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  color: var(--el-text-color-primary);
}
.recap-value--accent {
  color: var(--el-color-primary);
}
.recap-value--ok {
  color: var(--el-color-success);
}
.recap-progress {
  grid-column: 1 / -1;
}

.quick-amounts {
  display: flex;
  gap: 8px;
  margin-top: 8px;
}

.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}
</style>
