<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, reactive, ref, watch } from 'vue'

/* ==============================================================
   PROPS / EMITS
   ============================================================== */
const props = defineProps({
  modelValue: { type: Boolean, default: false },
  categorie: { type: Object, default: null }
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
const isEdit = computed(() => !!props.categorie?.id)

const formRef = ref(null)
const submitting = ref(false)

const form = reactive({
  reference: '',
  nom: '',
  description: '',
  actif: true
})

const errors = reactive({
  reference: '',
  nom: '',
  description: '',
  actif: ''
})

/* ==============================================================
   RÈGLES DE VALIDATION
   ============================================================== */
const rules = {
  reference: [
    { required: true, message: 'La référence est obligatoire', trigger: 'blur' },
    { max: 100, message: '100 caractères maximum', trigger: 'blur' }
  ],
  nom: [
    { required: true, message: 'Le nom est obligatoire', trigger: 'blur' },
    { max: 150, message: '150 caractères maximum', trigger: 'blur' }
  ],
  description: [{ max: 500, message: '500 caractères maximum', trigger: 'blur' }]
}

/* ==============================================================
   INITIALISATION DU FORMULAIRE
   ============================================================== */
const resetForm = () => {
  form.reference = ''
  form.nom = ''
  form.description = ''
  form.actif = true

  Object.keys(errors).forEach((k) => (errors[k] = ''))
  formRef.value?.clearValidate?.()
}

const hydrateForm = (categorie) => {
  form.reference = categorie?.reference || ''
  form.nom = categorie?.nom || ''
  form.description = categorie?.description || ''
  form.actif = categorie?.actif === true || categorie?.actif === 1 || categorie?.actif === '1'
}

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return
    if (props.categorie) hydrateForm(props.categorie)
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
    reference: form.reference.trim(),
    nom: form.nom.trim(),
    description: form.description?.trim() || null,
    actif: form.actif
  }

  const options = {
    preserveScroll: true,
    onSuccess: (page) => {
      const flash = page?.props?.flash?.success
      ElMessage.success(flash || (isEdit.value ? 'Catégorie mise à jour.' : 'Catégorie créée.'))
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
    router.put(route('categories.update', props.categorie.id), payload, options)
  } else {
    router.post(route('categories.store'), payload, options)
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
    :title="isEdit ? 'Modifier la catégorie' : 'Nouvelle catégorie'"
    width="520px"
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
      <ElFormItem
        label="Référence"
        prop="reference"
        :error="errors.reference"
      >
        <ElInput
          v-model="form.reference"
          placeholder="Ex: CAT-001"
          maxlength="100"
          show-word-limit
          clearable
        />
      </ElFormItem>

      <ElFormItem
        label="Nom"
        prop="nom"
        :error="errors.nom"
      >
        <ElInput
          v-model="form.nom"
          placeholder="Nom de la catégorie"
          maxlength="150"
          show-word-limit
          clearable
        />
      </ElFormItem>

      <ElFormItem
        label="Description"
        prop="description"
        :error="errors.description"
      >
        <ElInput
          v-model="form.description"
          type="textarea"
          :rows="3"
          placeholder="Description facultative"
          maxlength="500"
          show-word-limit
        />
      </ElFormItem>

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
.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

:deep(.el-form-item__label) {
  font-weight: 500;
}
</style>
