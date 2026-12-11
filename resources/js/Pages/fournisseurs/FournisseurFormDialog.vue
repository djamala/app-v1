<script setup>
import { ElMessage } from 'element-plus'
import { computed, reactive, ref, watch } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  fournisseur: { type: Object, default: null }
})

const emit = defineEmits(['update:modelValue', 'saved'])

/* ==============================================================
   ÉTAT DU FORMULAIRE
   ============================================================== */
const formRef = ref(null)
const saving = ref(false)

const isEdit = computed(() => !!props.fournisseur?.id)

const createEmptyForm = () => ({
  nom: '',
  contact: '',
  telephone: '',
  email: '',
  adresse: '',
  note: '',
  actif: true
})

const form = reactive(createEmptyForm())

/* ==============================================================
   RÈGLES DE VALIDATION (miroir du backend)
   ============================================================== */
const rules = {
  nom: [
    { required: true, message: 'Le nom est obligatoire', trigger: 'blur' },
    { max: 255, message: 'Max 255 caractères', trigger: 'blur' }
  ],
  contact: [{ max: 255, message: 'Max 255 caractères', trigger: 'blur' }],
  telephone: [{ max: 50, message: 'Max 50 caractères', trigger: 'blur' }],
  email: [
    { type: 'email', message: 'Email invalide', trigger: 'blur' },
    { max: 255, message: 'Max 255 caractères', trigger: 'blur' }
  ],
  adresse: [{ max: 255, message: 'Max 255 caractères', trigger: 'blur' }],
  note: [{ max: 1000, message: 'Max 1000 caractères', trigger: 'blur' }]
}

/* ==============================================================
   VISIBILITÉ (v-model)
   ============================================================== */
const visible = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val)
})

/* ==============================================================
   CHARGEMENT DES DONNÉES EN ÉDITION
   ============================================================== */
watch(
  () => [props.modelValue, props.fournisseur],
  ([open]) => {
    if (!open) return
    if (props.fournisseur) {
      Object.assign(form, {
        nom: props.fournisseur.nom ?? '',
        contact: props.fournisseur.contact ?? '',
        telephone: props.fournisseur.telephone ?? '',
        email: props.fournisseur.email ?? '',
        adresse: props.fournisseur.adresse ?? '',
        note: props.fournisseur.note ?? '',
        actif: props.fournisseur.actif ?? true
      })
    } else {
      Object.assign(form, createEmptyForm())
    }
    // Réinitialise les erreurs de validation Element Plus
    requestAnimationFrame(() => formRef.value?.clearValidate?.())
  },
  { immediate: true }
)

/* ==============================================================
   PAYLOAD
   ============================================================== */
const buildPayload = () => ({
  nom: form.nom?.trim() || '',
  contact: form.contact?.trim() || null,
  telephone: form.telephone?.trim() || null,
  email: form.email?.trim() || null,
  adresse: form.adresse?.trim() || null,
  note: form.note?.trim() || null,
  actif: !!form.actif
})

/* ==============================================================
   SOUMISSION
   ============================================================== */
const submit = async () => {
  if (!formRef.value) return

  try {
    await formRef.value.validate()
  } catch {
    return // erreurs affichées par Element Plus
  }

  saving.value = true
  const payload = buildPayload()

  const options = {
    preserveScroll: true,
    onSuccess: () => {
      ElMessage.success(isEdit.value ? `Fournisseur « ${payload.nom} » modifié.` : `Fournisseur « ${payload.nom} » créé.`)
      visible.value = false
      emit('saved')
    },
    onError: (errors) => {
      const first = Object.values(errors || {})[0]
      ElMessage.error(first || 'Erreur lors de l’enregistrement.')
    },
    onFinish: () => {
      saving.value = false
    }
  }

  if (isEdit.value) {
    router.put(route('fournisseurs.update', props.fournisseur.id), payload, options)
  } else {
    router.post(route('fournisseurs.store'), payload, options)
  }
}

/* ==============================================================
   FERMETURE
   ============================================================== */
const close = () => {
  if (saving.value) return
  visible.value = false
}
</script>

<template>
  <ElDialog
    v-model="visible"
    :title="isEdit ? 'Modifier le fournisseur' : 'Nouveau fournisseur'"
    width="560px"
    :close-on-click-modal="!saving"
    :close-on-press-escape="!saving"
    :show-close="!saving"
    destroy-on-close
    @closed="formRef?.clearValidate?.()"
  >
    <ElForm
      ref="formRef"
      :model="form"
      :rules="rules"
      label-position="top"
      @submit.prevent="submit"
    >
      <!-- Nom -->
      <ElFormItem
        label="Nom"
        prop="nom"
        required
      >
        <ElInput
          v-model="form.nom"
          placeholder="Nom du fournisseur"
          maxlength="255"
          show-word-limit
          autofocus
        />
      </ElFormItem>

      <!-- Contact -->
      <ElFormItem
        label="Contact"
        prop="contact"
      >
        <ElInput
          v-model="form.contact"
          placeholder="Personne à contacter"
          maxlength="255"
        />
      </ElFormItem>

      <!-- Téléphone + Email (2 colonnes) -->
      <div class="form-row">
        <ElFormItem
          label="Téléphone"
          prop="telephone"
        >
          <ElInput
            v-model="form.telephone"
            placeholder="+225 ..."
            maxlength="50"
          />
        </ElFormItem>

        <ElFormItem
          label="Email"
          prop="email"
        >
          <ElInput
            v-model="form.email"
            placeholder="email@exemple.com"
            type="email"
            maxlength="255"
          />
        </ElFormItem>
      </div>

      <!-- Adresse -->
      <ElFormItem
        label="Adresse"
        prop="adresse"
      >
        <ElInput
          v-model="form.adresse"
          placeholder="Adresse postale"
          maxlength="255"
        />
      </ElFormItem>

      <!-- Note -->
      <ElFormItem
        label="Note"
        prop="note"
      >
        <ElInput
          v-model="form.note"
          type="textarea"
          :rows="3"
          placeholder="Informations complémentaires..."
          maxlength="1000"
          show-word-limit
        />
      </ElFormItem>

      <!-- Actif -->
      <ElFormItem
        label="Statut"
        prop="actif"
      >
        <ElSwitch
          v-model="form.actif"
          active-text="Actif"
          inactive-text="Inactif"
        />
      </ElFormItem>
    </ElForm>

    <template #footer>
      <div class="dialog-footer">
        <ElButton
          :disabled="saving"
          @click="close"
        >
          Annuler
        </ElButton>
        <ElButton
          type="primary"
          :loading="saving"
          @click="submit"
        >
          {{ isEdit ? 'Enregistrer' : 'Créer' }}
        </ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<style scoped>
.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

:deep(.el-form-item) {
  margin-bottom: 16px;
}

@media (max-width: 600px) {
  .form-row {
    grid-template-columns: 1fr;
  }
}
</style>
