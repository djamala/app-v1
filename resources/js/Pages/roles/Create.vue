<script setup>
import { Head, useForm } from '@inertiajs/vue3'

const form = useForm({ name: '' })

const submit = () => {
  form.post(route('roles.store'))
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Nouveau rôle" />
  <ElCard shadow="never">
    <template #header>Créer un rôle</template>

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
      <ElButton
        type="primary"
        native-type="submit"
        :loading="form.processing"
      >
        Enregistrer
      </ElButton>
      <ElButton @click="$inertia.visit(route('roles.index'))">Annuler</ElButton>
    </ElForm>
  </ElCard>
</template>
