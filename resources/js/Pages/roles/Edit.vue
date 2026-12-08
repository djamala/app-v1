<script setup>
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  role: {
    type: Object,
    default: null
  }
})

// Si un rôle est passé (mode édition), on initialise le formulaire avec ses données
// Sinon (mode création), on initialise avec une chaîne vide
const form = useForm({
  name: props.role?.name || ''
})

const submit = () => {
  if (props.role) {
    // Mode édition (PUT)
    form.put(route('roles.update', props.role.id))
  } else {
    // Mode création (POST)
    form.post(route('roles.store'))
  }
}

const cancel = () => {
  $inertia.visit(route('roles.index'))
}
</script>

<template layout="AuthenticatedLayout">
  <ElCard shadow="never">
    <template #header>
      {{ role ? 'Modifier le rôle' : 'Créer un rôle' }}
    </template>

    <ElForm @submit.prevent="submit">
      <ElFormItem
        label="Nom du rôle"
        :error="form.errors.name"
      >
        <ElInput
          v-model="form.name"
          placeholder="Ex: Manager"
        />
      </ElFormItem>

      <div style="margin-top: 20px; display: flex; gap: 10px">
        <ElButton
          type="primary"
          native-type="submit"
          :loading="form.processing"
        >
          {{ role ? 'Mettre à jour' : 'Enregistrer' }}
        </ElButton>
        <ElButton @click="cancel">Annuler</ElButton>
      </div>
    </ElForm>
  </ElCard>
</template>
