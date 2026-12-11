<script setup>
import AppIcon from '@/Components/AppIcon.vue'
import { Head, useForm } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref } from 'vue'

const props = defineProps({
  settings: { type: Object, default: () => ({}) },
  logo: { type: String, default: null }
})

/* ==============================================================
   FORMULAIRE
   ============================================================== */
const form = useForm({
  nom: props.settings.nom || '',
  adresse: props.settings.adresse || '',
  telephone: props.settings.telephone || '',
  email: props.settings.email || '',
  devise: props.settings.devise || 'XOF',
  if: props.settings.if || '',
  ninea: props.settings.ninea || '',
  site_web: props.settings.site_web || '',
  logo: null
})

/* ==============================================================
   LOGO — aperçu local
   ============================================================== */
const previewLogo = ref(null)
const logoActuel = computed(() => previewLogo.value || props.logo)

const onChangeLogo = (file) => {
  const raw = file.raw
  if (!raw) return

  if (raw.size > 2 * 1024 * 1024) {
    return ElMessage.warning('Le logo ne doit pas dépasser 2 Mo.')
  }

  form.logo = raw
  previewLogo.value = URL.createObjectURL(raw)
}

const supprimerLogo = async () => {
  try {
    await ElMessageBox.confirm('Supprimer le logo de la boutique ?', 'Confirmation', {
      confirmButtonText: 'Supprimer',
      cancelButtonText: 'Annuler',
      type: 'warning'
    })
  } catch {
    return
  }

  useForm({}).delete(route('settings.boutique.logo.destroy'), {
    preserveScroll: true,
    onSuccess: () => {
      previewLogo.value = null
      ElMessage.success('Logo supprimé.')
    }
  })
}

/* ==============================================================
   SOUMISSION
   ============================================================== */
const submit = () => {
  form.post(route('settings.boutique.update'), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      ElMessage.success('Paramètres enregistrés.')
      previewLogo.value = null
      form.logo = null
    },
    onError: (errors) => {
      ElMessage.error(Object.values(errors)[0] || "Erreur lors de l'enregistrement.")
    }
  })
}

/* ==============================================================
   DEVISES
   ============================================================== */
const devises = [
  { value: 'XOF', label: 'Franc CFA (XOF)' },
  { value: 'XAF', label: 'Franc CFA (XAF)' },
  { value: 'EUR', label: 'Euro (EUR)' },
  { value: 'USD', label: 'Dollar US (USD)' },
  { value: 'MAD', label: 'Dirham (MAD)' },
  { value: 'GNF', label: 'Franc guinéen (GNF)' }
]
</script>

<template layout="AuthenticatedLayout">
  <Head title="Paramètres de la boutique" />

  <div style="max-width: auto; margin: 0 auto; padding: 16px">
    <!-- En-tête -->
    <div style="margin-bottom: 16px">
      <h2 style="margin: 0 0 4px; font-size: 20px">🏪 Paramètres de la boutique</h2>
      <p style="margin: 0; color: var(--el-text-color-secondary); font-size: 13px">Informations affichées sur les reçus et documents imprimés.</p>
    </div>

    <ElForm
      label-position="top"
      @submit.prevent="submit"
    >
      <ElCard
        shadow="never"
        style="margin-bottom: 16px"
      >
        <template #header>
          <strong>Informations générales</strong>
        </template>

        <ElRow :gutter="16">
          <ElCol
            :xs="24"
            :sm="12"
          >
            <ElFormItem
              label="Nom de la boutique"
              required
            >
              <ElInput
                v-model="form.nom"
                placeholder="Ex: Boutique Chez Awa"
                :disabled="form.processing"
              />
              <div
                v-if="form.errors.nom"
                class="form-error"
              >
                {{ form.errors.nom }}
              </div>
            </ElFormItem>
          </ElCol>

          <ElCol
            :xs="24"
            :sm="12"
          >
            <ElFormItem
              label="Devise"
              required
            >
              <ElSelect
                v-model="form.devise"
                :disabled="form.processing"
                style="width: 100%"
              >
                <ElOption
                  v-for="d in devises"
                  :key="d.value"
                  :label="d.label"
                  :value="d.value"
                />
              </ElSelect>
              <div
                v-if="form.errors.devise"
                class="form-error"
              >
                {{ form.errors.devise }}
              </div>
            </ElFormItem>
          </ElCol>

          <ElCol :span="24">
            <ElFormItem label="Adresse">
              <ElInput
                v-model="form.adresse"
                placeholder="Ex: Marché Sandaga, Dakar"
                :disabled="form.processing"
              />
              <div
                v-if="form.errors.adresse"
                class="form-error"
              >
                {{ form.errors.adresse }}
              </div>
            </ElFormItem>
          </ElCol>

          <ElCol
            :xs="24"
            :sm="12"
          >
            <ElFormItem label="Téléphone">
              <ElInput
                v-model="form.telephone"
                placeholder="Ex: 77 123 45 67"
                :disabled="form.processing"
              >
                <template #prefix>
                  <AppIcon icon="ri:phone-line" />
                </template>
              </ElInput>
              <div
                v-if="form.errors.telephone"
                class="form-error"
              >
                {{ form.errors.telephone }}
              </div>
            </ElFormItem>
          </ElCol>

          <ElCol
            :xs="24"
            :sm="12"
          >
            <ElFormItem label="Email">
              <ElInput
                v-model="form.email"
                type="email"
                placeholder="Ex: contact@boutique.sn"
                :disabled="form.processing"
              >
                <template #prefix>
                  <AppIcon icon="ri:mail-line" />
                </template>
              </ElInput>
              <div
                v-if="form.errors.email"
                class="form-error"
              >
                {{ form.errors.email }}
              </div>
            </ElFormItem>
          </ElCol>

          <ElCol
            :xs="24"
            :sm="12"
          >
            <ElFormItem label="Site web">
              <ElInput
                v-model="form.site_web"
                placeholder="Ex: https://boutique.sn"
                :disabled="form.processing"
              >
                <template #prefix>
                  <AppIcon icon="ri:global-line" />
                </template>
              </ElInput>
              <div
                v-if="form.errors.site_web"
                class="form-error"
              >
                {{ form.errors.site_web }}
              </div>
            </ElFormItem>
          </ElCol>
        </ElRow>
      </ElCard>

      <ElCard
        shadow="never"
        style="margin-bottom: 16px"
      >
        <template #header>
          <strong>Informations légales (facultatif)</strong>
        </template>

        <ElRow :gutter="16">
          <ElCol
            :xs="24"
            :sm="12"
          >
            <ElFormItem label="N° IF (Identifiant Fiscal)">
              <ElInput
                v-model="form.if"
                placeholder="Ex: 1234567890"
                :disabled="form.processing"
              />
              <div
                v-if="form.errors.if"
                class="form-error"
              >
                {{ form.errors.if }}
              </div>
            </ElFormItem>
          </ElCol>

          <ElCol
            :xs="24"
            :sm="12"
          >
            <ElFormItem label="N° NINEA / RCCM">
              <ElInput
                v-model="form.ninea"
                placeholder="Ex: SN123456"
                :disabled="form.processing"
              />
              <div
                v-if="form.errors.ninea"
                class="form-error"
              >
                {{ form.errors.ninea }}
              </div>
            </ElFormItem>
          </ElCol>
        </ElRow>
      </ElCard>

      <ElCard
        shadow="never"
        style="margin-bottom: 16px"
      >
        <template #header>
          <strong>Logo</strong>
        </template>

        <div style="display: flex; gap: 24px; align-items: flex-start; flex-wrap: wrap">
          <!-- Aperçu -->
          <div class="logo-preview">
            <img
              v-if="logoActuel"
              :src="logoActuel"
              alt="Logo"
            />
            <div
              v-else
              class="logo-preview__empty"
            >
              <AppIcon
                icon="ri:image-line"
                size="48"
              />
              <span>Aucun logo</span>
            </div>
          </div>

          <!-- Actions -->
          <div style="flex: 1; min-width: 200px">
            <ElUpload
              :auto-upload="false"
              :show-file-list="false"
              accept="image/*"
              :disabled="form.processing"
              @change="onChangeLogo"
            >
              <ElButton :disabled="form.processing">
                <AppIcon
                  icon="ri:upload-2-line"
                  style="margin-right: 4px"
                />
                {{ logoActuel ? 'Changer le logo' : 'Choisir un logo' }}
              </ElButton>
            </ElUpload>

            <ElButton
              v-if="logoActuel && !previewLogo"
              type="danger"
              text
              style="margin-top: 8px"
              :disabled="form.processing"
              @click="supprimerLogo"
            >
              <AppIcon
                icon="ri:delete-bin-line"
                style="margin-right: 4px"
              />
              Supprimer le logo
            </ElButton>

            <p style="font-size: 12px; color: var(--el-text-color-secondary); margin-top: 12px">Format : JPG, PNG, WEBP, SVG — max 2 Mo. Recommandé : 300×300 px.</p>
          </div>
        </div>
      </ElCard>

      <div style="display: flex; justify-content: flex-end; gap: 12px">
        <ElButton
          :disabled="form.processing"
          @click="form.reset()"
        >
          Réinitialiser
        </ElButton>
        <ElButton
          type="primary"
          native-type="submit"
          :loading="form.processing"
        >
          <AppIcon
            icon="ri:save-line"
            style="margin-right: 4px"
          />
          Enregistrer
        </ElButton>
      </div>
    </ElForm>
  </div>
</template>

<style scoped>
.form-error {
  font-size: 12px;
  color: var(--el-color-danger);
  margin-top: 4px;
}

.logo-preview {
  width: 160px;
  height: 160px;
  border-radius: 12px;
  border: 2px dashed var(--el-border-color);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  background: var(--el-fill-color-lighter);
  flex-shrink: 0;
}

.logo-preview img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.logo-preview__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  color: var(--el-text-color-placeholder);
  font-size: 12px;
}
</style>
