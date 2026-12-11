<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, reactive, ref, watch } from 'vue'

/* ==============================================================
   PROPS / EMITS
   ============================================================== */
const props = defineProps({
  modelValue: { type: Boolean, default: false },
  moyen: { type: Object, default: null }
})

const emit = defineEmits(['update:modelValue', 'saved'])

/* ==============================================================
   VISIBILITÉ (v-model)
   ============================================================== */
const visible = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val)
})

/* ==============================================================
   MODE + ÉTAT DU FORMULAIRE
   ============================================================== */
const isEdit = computed(() => !!props.moyen?.id)

const formRef = ref(null)
const submitting = ref(false)

const form = reactive({
  nom: '',
  code: '',
  icone: '',
  actif: true,
  necessite_reference: false,
  ordre: 0,
  note: ''
})

const errors = reactive({
  nom: '',
  code: '',
  icone: '',
  actif: '',
  necessite_reference: '',
  ordre: '',
  note: ''
})

/* ==============================================================
   HELPERS
   ============================================================== */
const toBool = (v) => {
  if (typeof v === 'boolean') return v
  if (typeof v === 'number') return v === 1
  if (typeof v === 'string') return v === '1' || v.toLowerCase() === 'true'
  return false
}

const toNumberOrZero = (v) => {
  if (v === null || v === undefined || v === '') return 0
  const n = Number(v)
  return Number.isFinite(n) ? n : 0
}

/* ==============================================================
   ICÔNES DISPONIBLES (groupées)
   ============================================================== */
const iconeGroups = [
  {
    label: '💵 Espèces & monnaie',
    options: [
      { value: 'ri:money-dollar-circle-line', label: 'Espèces' },
      { value: 'ri:money-dollar-box-line', label: 'Billets' },
      { value: 'ri:coins-line', label: 'Pièces' },
      { value: 'ri:inbox-archive-line', label: 'Caisse' },
      { value: 'ri:wallet-3-line', label: 'Portefeuille' }
    ]
  },
  {
    label: '📱 Mobile money',
    options: [
      { value: 'ri:smartphone-line', label: 'Téléphone' },
      { value: 'ri:smartphone-fill', label: 'Mobile money' },
      { value: 'ri:device-mobile-line', label: 'Paiement mobile' },
      { value: 'ri:money-cny-circle-line', label: 'Orange Money' },
      { value: 'ri:signal-tower-line', label: 'Wave / MTN / Moov' },
      { value: 'ri:sim-card-line', label: 'Puce SIM' }
    ]
  },
  {
    label: '💳 Cartes bancaires',
    options: [
      { value: 'ri:bank-card-line', label: 'Carte bancaire' },
      { value: 'ri:bank-card-2-line', label: 'Carte de crédit' },
      { value: 'ri:device-line', label: 'Terminal (TPE)' },
      { value: 'ri:wireless-charging-line', label: 'Sans contact' }
    ]
  },
  {
    label: '🏦 Virements & banque',
    options: [
      { value: 'ri:exchange-funds-line', label: 'Virement' },
      { value: 'ri:bank-line', label: 'Banque' },
      { value: 'ri:file-paper-2-line', label: 'Chèque' },
      { value: 'ri:receipt-line', label: 'Reçu' },
      { value: 'ri:arrow-left-right-line', label: 'Transaction' }
    ]
  },
  {
    label: '🌍 En ligne',
    options: [
      { value: 'ri:paypal-line', label: 'PayPal' },
      { value: 'ri:global-line', label: 'Paiement en ligne' },
      { value: 'ri:bit-coin-line', label: 'Crypto / Bitcoin' },
      { value: 'ri:shopping-cart-line', label: 'Panier' }
    ]
  },
  {
    label: '📄 Crédit & divers',
    options: [
      { value: 'ri:hand-coin-line', label: 'Crédit' },
      { value: 'ri:file-warning-line', label: 'Dette' },
      { value: 'ri:coupon-3-line', label: 'Bon / voucher' },
      { value: 'ri:gift-line', label: 'Don' },
      { value: 'ri:question-line', label: 'Autre' }
    ]
  }
]

/* ==============================================================
   RÈGLES DE VALIDATION
   ============================================================== */
const rules = {
  nom: [
    { required: true, message: 'Le nom est obligatoire', trigger: 'blur' },
    { max: 150, message: '150 caractères maximum', trigger: 'blur' }
  ],
  code: [{ max: 50, message: '50 caractères maximum', trigger: 'blur' }],
  icone: [{ max: 100, message: '100 caractères maximum', trigger: 'blur' }],
  ordre: [
    {
      validator: (_rule, value, cb) => (value === null || value === undefined || Number(value) >= 0 ? cb() : cb(new Error('Doit être ≥ 0'))),
      trigger: 'change'
    }
  ],
  note: [{ max: 500, message: '500 caractères maximum', trigger: 'blur' }]
}

/* ==============================================================
   INITIALISATION DU FORMULAIRE
   ============================================================== */
const resetForm = () => {
  form.nom = ''
  form.code = ''
  form.icone = ''
  form.actif = true
  form.necessite_reference = false
  form.ordre = 0
  form.note = ''

  Object.keys(errors).forEach((k) => (errors[k] = ''))
  formRef.value?.clearValidate?.()
}

const hydrateForm = (moyen) => {
  form.nom = moyen?.nom ?? ''
  form.code = moyen?.code ?? ''
  form.icone = moyen?.icone ?? ''
  form.actif = toBool(moyen?.actif ?? true)
  form.necessite_reference = toBool(moyen?.necessite_reference ?? false)
  form.ordre = toNumberOrZero(moyen?.ordre)
  form.note = moyen?.note ?? ''
}

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return
    if (props.moyen) hydrateForm(props.moyen)
    else resetForm()
  },
  { immediate: true }
)

/* ==============================================================
   SOUMISSION
   ============================================================== */
const submit = async () => {
  if (submitting.value) return

  try {
    await formRef.value?.validate()
  } catch {
    return
  }

  submitting.value = true

  const payload = {
    nom: form.nom.trim(),
    code: form.code?.trim() || null,
    icone: form.icone?.trim() || null,
    actif: form.actif,
    necessite_reference: form.necessite_reference,
    ordre: toNumberOrZero(form.ordre),
    note: form.note?.trim() || null
  }

  const options = {
    preserveScroll: true,
    onSuccess: (page) => {
      const flash = page?.props?.flash?.success
      ElMessage.success(flash || (isEdit.value ? 'Moyen de paiement mis à jour.' : 'Moyen de paiement créé.'))
      visible.value = false
      emit('saved')
    },
    onError: (serverErrors) => {
      Object.keys(errors).forEach((k) => (errors[k] = serverErrors[k] || ''))
      ElMessage.error(Object.values(serverErrors)[0] || 'Erreur lors de l’enregistrement.')
    },
    onFinish: () => (submitting.value = false)
  }

  if (isEdit.value) {
    router.put(route('settings.paiement.update', props.moyen.id), payload, options)
  } else {
    router.post(route('settings.paiement.store'), payload, options)
  }
}

/* ==============================================================
   FERMETURE
   ============================================================== */
const close = () => {
  if (submitting.value) return
  visible.value = false
}
</script>

<template>
  <ElDialog
    v-model="visible"
    :title="isEdit ? 'Modifier le moyen de paiement' : 'Nouveau moyen de paiement'"
    width="580px"
    :close-on-click-modal="!submitting"
    :close-on-press-escape="!submitting"
    :show-close="!submitting"
    destroy-on-close
    @close="close"
  >
    <ElForm
      ref="formRef"
      :model="form"
      :rules="rules"
      label-position="top"
      :disabled="submitting"
      @submit.prevent="submit"
    >
      <!-- ======================================================
           NOM
           ====================================================== -->
      <ElFormItem
        label="Nom"
        prop="nom"
        :error="errors.nom"
      >
        <ElInput
          v-model="form.nom"
          placeholder="Ex: Mobile Money, Espèces, Carte bancaire"
          maxlength="150"
          show-word-limit
          clearable
        />
      </ElFormItem>

      <!-- ======================================================
           CODE
           ====================================================== -->
      <ElFormItem
        label="Code interne"
        prop="code"
        :error="errors.code"
      >
        <ElInput
          v-model="form.code"
          placeholder="Ex: MOBILE_MONEY, CASH, CARD"
          maxlength="50"
          clearable
        />
      </ElFormItem>

      <!-- ======================================================
           ICÔNE (sélecteur enrichi + preview)
           ====================================================== -->
      <ElFormItem
        label="Icône"
        prop="icone"
        :error="errors.icone"
      >
        <div class="icon-field">
          <ElSelect
            v-model="form.icone"
            filterable
            allow-create
            clearable
            default-first-option
            placeholder="Choisir une icône Iconify ou saisir un code"
            class="icon-field__select"
          >
            <ElOptionGroup
              v-for="group in iconeGroups"
              :key="group.label"
              :label="group.label"
            >
              <ElOption
                v-for="opt in group.options"
                :key="opt.value"
                :value="opt.value"
                :label="opt.label"
              >
                <div class="icon-option">
                  <AppIcon :icon="opt.value" />
                  <span>{{ opt.label }}</span>
                  <code class="icon-option__code">{{ opt.value }}</code>
                </div>
              </ElOption>
            </ElOptionGroup>

            <template #empty>
              <div class="select-empty">
                <AppIcon icon="ri:search-line" />
                <span>
                  Aucune icône trouvée. Tapez un code Iconify (ex:
                  <code>ri:wallet-line</code>) puis Entrée.
                </span>
              </div>
            </template>
          </ElSelect>

          <div
            class="icon-preview"
            :class="{ 'is-empty': !form.icone }"
            :title="form.icone ? `Icône : ${form.icone}` : 'Aucune icône'"
          >
            <AppIcon :icon="form.icone || 'ri:question-line'" />
          </div>
        </div>
      </ElFormItem>

      <!-- ======================================================
           ORDRE
           ====================================================== -->
      <ElFormItem
        label="Ordre d'affichage"
        prop="ordre"
        :error="errors.ordre"
      >
        <ElInputNumber
          v-model="form.ordre"
          :min="0"
          :step="1"
          :precision="0"
          controls-position="right"
          style="width: 100%"
        />
      </ElFormItem>

      <!-- ======================================================
           NOTE
           ====================================================== -->
      <ElFormItem
        label="Note (facultatif)"
        prop="note"
        :error="errors.note"
      >
        <ElInput
          v-model="form.note"
          type="textarea"
          :rows="2"
          placeholder="Informations complémentaires..."
          maxlength="500"
          show-word-limit
        />
      </ElFormItem>

      <!-- ======================================================
           OPTIONS
           ====================================================== -->
      <ElRow :gutter="12">
        <ElCol
          :xs="24"
          :sm="12"
        >
          <ElFormItem
            label="Statut"
            prop="actif"
            :error="errors.actif"
          >
            <ElSwitch
              v-model="form.actif"
              active-text="Actif"
              inactive-text="Inactif"
              inline-prompt
              style="--el-switch-on-color: var(--el-color-success)"
            />
          </ElFormItem>
        </ElCol>

        <ElCol
          :xs="24"
          :sm="12"
        >
          <ElFormItem
            label="Référence obligatoire"
            prop="necessite_reference"
            :error="errors.necessite_reference"
          >
            <ElSwitch
              v-model="form.necessite_reference"
              active-text="Requise"
              inactive-text="Libre"
              inline-prompt
              style="--el-switch-on-color: var(--el-color-warning)"
            />
          </ElFormItem>
        </ElCol>
      </ElRow>
    </ElForm>

    <template #footer>
      <div class="dialog-footer">
        <ElButton
          :disabled="submitting"
          @click="close"
        >
          Annuler
        </ElButton>
        <ElButton
          type="primary"
          :loading="submitting"
          @click="submit"
        >
          {{ isEdit ? 'Enregistrer' : 'Créer' }}
        </ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<style scoped>
/* ==============================================================
   FOOTER
   ============================================================== */
.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

:deep(.el-form-item__label) {
  font-weight: 500;
}

/* ==============================================================
   CHAMP ICÔNE
   ============================================================== */
.icon-field {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
}
.icon-field__select {
  flex: 1;
}

.icon-preview {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border: 1px solid var(--el-border-color);
  border-radius: 6px;
  font-size: 22px;
  color: var(--el-color-primary);
  background: var(--el-fill-color-lighter);
  flex-shrink: 0;
}
.icon-preview.is-empty {
  color: var(--el-text-color-placeholder);
}

/* ==============================================================
   OPTIONS DU SELECT
   ============================================================== */
.icon-option {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
}
.icon-option__code {
  margin-left: auto;
  color: var(--el-text-color-placeholder);
  font-size: 11px;
  padding: 1px 4px;
  border-radius: 3px;
  background: var(--el-fill-color);
}

.select-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 12px;
  color: var(--el-text-color-secondary);
  font-size: 13px;
  text-align: center;
}
.select-empty code {
  background: var(--el-fill-color);
  padding: 1px 4px;
  border-radius: 3px;
  font-size: 12px;
}
</style>
