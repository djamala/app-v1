<script setup>
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  permission: {
    type: Object,
    default: null
  }
})

// Si une permission est passée (mode édition), on initialise le formulaire avec ses données
// Sinon (mode création), on initialise avec une chaîne vide
const form = useForm({
  name: props.permission?.name || ''
})

const submit = () => {
  if (props.permission) {
    // Mode édition (PUT)
    form.put(route('permissions.update', props.permission.id))
  } else {
    // Mode création (POST)
    form.post(route('permissions.store'))
  }
}

const cancel = () => {
  $inertia.visit(route('permissions.index'))
}
</script>

<template layout="AuthenticatedLayout">
  <ElCard shadow="never">
    <template #header>
      {{ permission ? 'Modifier la permission' : 'Créer une permission' }}
    </template>

    <ElForm @submit.prevent="submit">
      <ElFormItem
        label="Nom de la permission"
        :error="form.errors.name"
      >
        <ElInput
          v-model="form.name"
          placeholder="Ex: users"
        />
      </ElFormItem>

      <div style="margin-top: 20px; display: flex; gap: 10px">
        <ElButton
          type="primary"
          native-type="submit"
          :loading="form.processing"
        >
          {{ permission ? 'Mettre à jour' : 'Enregistrer' }}
        </ElButton>
        <ElButton @click="cancel">Annuler</ElButton>
      </div>
    </ElForm>
  </ElCard>
</template>
