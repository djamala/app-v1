<script setup>
import { ElMessage } from 'element-plus'
import { computed, reactive, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  client: { type: Object, default: null }, // null = création
})

const emit = defineEmits(['update:modelValue', 'saved'])

const isEdit = computed(() => !!props.client?.id)

const form = useForm({
  nom: '',
  telephone: '',
  adresse: '',
  type_client: 'detail',
  solde_actuel: 0,
})

// Recharge le formulaire à chaque ouverture
watch(
  () => [props.modelValue, props.client],
  ([open]) => {
    if (!open) return

    form.reset()
    form.clearErrors()

    if (props.client) {
      form.nom = props.client.nom ?? ''
      form.telephone = props.client.telephone ?? ''
      form.adresse = props.client.adresse ?? ''
      form.type_client = props.client.type_client ?? 'detail'
      form.solde_actuel = Number(props.client.solde_actuel ?? 0)
    }
  },
  { immediate: true }
)

const close = () => emit('update:modelValue', false)

const submit = () => {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      ElMessage.success(
        isEdit.value
          ? `Client « ${form.nom} » mis à jour.`
          : `Client « ${form.nom} » créé.`
      )
      close()
      emit('saved')
    },
    onError: () => ElMessage.error('Veuillez corriger les erreurs du formulaire.'),
  }

  if (isEdit.value) {
    form.put(route('clients.update', props.client.id), options)
  } else {
    form.post(route('clients.store'), options)
  }
}
</script>

<template>
  <ElDialog
    :model-value="modelValue"
    :title="isEdit ? 'Modifier le client' : 'Nouveau client'"
    width="520px"
    :close-on-click-modal="false"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <ElForm
      ref="formRef"
      :model="form"
      label-position="top"
      @submit.prevent="submit"
    >
      <ElFormItem
        label="Nom"
        :error="form.errors.nom"
        required
      >
        <ElInput
          v-model="form.nom"
          placeholder="Nom complet du client"
          maxlength="255"
          show-word-limit
        />
      </ElFormItem>

      <ElFormItem
        label="Téléphone"
        :error="form.errors.telephone"
      >
        <ElInput
          v-model="form.telephone"
          placeholder="Ex: 07 00 00 00 00"
          maxlength="30"
        />
      </ElFormItem>

      <ElFormItem
        label="Adresse"
        :error="form.errors.adresse"
      >
        <ElInput
          v-model="form.adresse"
          placeholder="Quartier, ville..."
          maxlength="255"
        />
      </ElFormItem>

      <ElFormItem
        label="Type de client"
        :error="form.errors.type_client"
        required
      >
        <ElRadioGroup v-model="form.type_client">
          <ElRadioButton value="detail">Détail</ElRadioButton>
          <ElRadioButton value="gros">Gros</ElRadioButton>
        </ElRadioGroup>
      </ElFormItem>

      <ElFormItem
        label="Solde initial (dette)"
        :error="form.errors.solde_actuel"
      >
        <ElInputNumber
          v-model="form.solde_actuel"
          :min="0"
          :step="500"
          style="width: 100%"
        />
        <div class="form-hint">
          Montant que le client doit déjà. Laissez 0 pour un nouveau client.
        </div>
      </ElFormItem>
    </ElForm>

    <template #footer>
      <ElButton @click="close">Annuler</ElButton>
      <ElButton
        type="primary"
        :loading="form.processing"
        @click="submit"
      >
        {{ isEdit ? 'Enregistrer' : 'Créer le client' }}
      </ElButton>
    </template>
  </ElDialog>
</template>

<style scoped>
.form-hint {
  margin-top: 4px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
  line-height: 1.4;
}
</style>