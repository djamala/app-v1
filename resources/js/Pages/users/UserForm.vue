<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
  user: { type: Object, default: null },
  roles: { type: Array, default: () => [] },
  hideActions: { type: Boolean, default: false }
})

const emit = defineEmits(['success', 'cancel'])

const isEdit = computed(() => !!props.user?.id)

const form = useForm({
  name: props.user?.name ?? '',
  email: props.user?.email ?? '',
  password: '',
  password_confirmation: '',
  roles: props.user?.roles?.map((r) => r.name) ?? []
})

const passwordStrength = computed(() => {
  const pwd = form.password
  if (!pwd) return 0
  let score = 0
  if (pwd.length >= 8) score++
  if (/[A-Z]/.test(pwd)) score++
  if (/[0-9]/.test(pwd)) score++
  if (/[^A-Za-z0-9]/.test(pwd)) score++
  return score
})
const strengthLabel = computed(() => ['', 'Faible', 'Moyen', 'Bon', 'Excellent'][passwordStrength.value])
const strengthColor = computed(() => ['', '#f56c6c', '#e6a23c', '#67c23a', '#409eff'][passwordStrength.value])

const submit = () => {
  const opts = {
    preserveScroll: true,
    onSuccess: () => emit('success')
  }
  if (isEdit.value) {
    form.put(route('users.update', props.user.id), opts)
  } else {
    form.post(route('users.store'), opts)
  }
}

// expose submit + state au parent (dialog)
defineExpose({ form, submit, isEdit })
</script>

<template>
  <ElForm
    label-position="top"
    class="user-form"
    @submit.prevent="submit"
  >
    <div class="form-grid">
      <ElFormItem
        label="Nom complet"
        :error="form.errors.name"
        required
      >
        <ElInput
          v-model="form.name"
          placeholder="ex: Jean Dupont"
          clearable
        >
          <template #prefix><AppIcon icon="ri:user-line" /></template>
        </ElInput>
      </ElFormItem>

      <ElFormItem
        label="Adresse email"
        :error="form.errors.email"
        required
      >
        <ElInput
          v-model="form.email"
          type="email"
          placeholder="ex: jean@exemple.com"
          clearable
        >
          <template #prefix><AppIcon icon="ri:mail-line" /></template>
        </ElInput>
      </ElFormItem>
    </div>

    <div class="form-grid">
      <ElFormItem
        :label="isEdit ? 'Nouveau mot de passe (laisser vide pour ne pas changer)' : 'Mot de passe'"
        :error="form.errors.password"
        :required="!isEdit"
      >
        <ElInput
          v-model="form.password"
          type="password"
          placeholder="••••••••"
          show-password
          autocomplete="new-password"
        >
          <template #prefix><AppIcon icon="ri:lock-password-line" /></template>
        </ElInput>
        <div
          v-if="form.password"
          class="password-strength"
        >
          <div class="password-strength__bars">
            <span
              v-for="i in 4"
              :key="i"
              class="bar"
              :style="{ background: i <= passwordStrength ? strengthColor : 'var(--el-border-color-lighter)' }"
            />
          </div>
          <span
            class="password-strength__label"
            :style="{ color: strengthColor }"
          >
            {{ strengthLabel }}
          </span>
        </div>
      </ElFormItem>

      <ElFormItem
        label="Confirmer le mot de passe"
        :error="form.errors.password_confirmation"
        :required="!isEdit"
      >
        <ElInput
          v-model="form.password_confirmation"
          type="password"
          placeholder="••••••••"
          show-password
        >
          <template #prefix><AppIcon icon="ri:lock-password-line" /></template>
        </ElInput>
      </ElFormItem>
    </div>

    <ElFormItem
      label="Rôles"
      :error="form.errors.roles"
    >
      <ElSelect
        v-model="form.roles"
        multiple
        filterable
        clearable
        placeholder="Sélectionner les rôles de l'utilisateur"
        style="width: 100%"
      >
        <ElOption
          v-for="role in roles"
          :key="role.id"
          :label="role.name"
          :value="role.name"
        />
      </ElSelect>
      <div class="field-hint">Optionnel — un utilisateur peut avoir plusieurs rôles.</div>
    </ElFormItem>

    <div
      v-if="!hideActions"
      class="form-actions"
    >
      <ElButton @click="$emit('cancel')">Annuler</ElButton>
      <ElButton
        type="primary"
        :loading="form.processing"
        native-type="submit"
      >
        {{ isEdit ? 'Enregistrer' : "Créer l'utilisateur" }}
      </ElButton>
    </div>
  </ElForm>
</template>

<style scoped>
.user-form {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
@media (max-width: 767px) {
  .form-grid {
    grid-template-columns: 1fr;
    gap: 0;
  }
}
.field-hint {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-top: 4px;
  line-height: 1.4;
}
.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 8px;
}
.password-strength {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 6px;
}
.password-strength__bars {
  display: flex;
  gap: 4px;
  flex: 1;
}
.password-strength__bars .bar {
  height: 4px;
  flex: 1;
  border-radius: 2px;
  transition: background 0.2s;
}
.password-strength__label {
  font-size: 12px;
  font-weight: 500;
  min-width: 70px;
  text-align: right;
}
</style>
