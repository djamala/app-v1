<script setup>
import { Head, useForm } from '@inertiajs/vue3'

const form = useForm({ name: '' })

const submit = () => {
  form.post(route('permissions.store'))
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Nouvelle permission" />
  <ElCard shadow="never">
    <template #header>Créer une permission</template>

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
      <ElButton
        type="primary"
        native-type="submit"
        :loading="form.processing"
      >
        Enregistrer
      </ElButton>
      <ElButton @click="$inertia.visit(route('permissions.index'))">Annuler</ElButton>
    </ElForm>
  </ElCard>
</template>
