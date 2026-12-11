<script setup>
import { useForm } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'

const props = defineProps({
  produit: { type: Object, default: null },
  categories: { type: Array, default: () => [] },
  unites: { type: Array, default: () => [] },
  submitRoute: { type: String, required: true },
  method: { type: String, default: 'post' }, // 'post' ou 'put'
  submitLabel: { type: String, default: 'Enregistrer' }
})

const isEdit = computed(() => !!props.produit?.id)

/* ==============================================================
   HELPERS
   ============================================================== */
const toNumberOrNull = (value) => {
  if (value === null || value === undefined || value === '') return null
  const n = Number(value)
  return Number.isFinite(n) ? n : null
}

const toBool = (v) => {
  if (typeof v === 'boolean') return v
  if (typeof v === 'number') return v === 1
  if (typeof v === 'string') return v === '1' || v.toLowerCase() === 'true'
  return false
}

/* ==============================================================
   FORMULAIRE
   ============================================================== */
const form = useForm({
  nom: props.produit?.nom ?? '',
  code_barre: props.produit?.code_barre ?? '',
  categorie_id: props.produit?.categorie_id ?? null, // ✅ cohérent
  unite_id: props.produit?.unite_id ?? null, // ✅ cohérent
  prix_achat: toNumberOrNull(props.produit?.prix_achat) ?? 0,
  prix_vente_detail: toNumberOrNull(props.produit?.prix_vente_detail) ?? 0,
  prix_vente_gros: toNumberOrNull(props.produit?.prix_vente_gros),
  seuil_gros: toNumberOrNull(props.produit?.seuil_gros) ?? 10,
  seuil_alerte: toNumberOrNull(props.produit?.seuil_alerte) ?? 5,
  actif: toBool(props.produit?.actif ?? true),
  image: null
})

/* ==============================================================
   IMAGE
   ============================================================== */
const imagePreview = ref(props.produit?.image_url ?? null)

const onImageChange = (event) => {
  const file = event.target.files?.[0]
  if (!file) return

  if (!file.type.startsWith('image/')) {
    ElMessage.error('Le fichier doit être une image.')
    event.target.value = ''
    return
  }

  if (file.size > 2 * 1024 * 1024) {
    ElMessage.error("L'image ne doit pas dépasser 2 Mo.")
    event.target.value = ''
    return
  }

  form.image = file
  const reader = new FileReader()
  reader.onload = (e) => (imagePreview.value = e.target.result)
  reader.readAsDataURL(file)
}

const removeImage = () => {
  form.image = null
  imagePreview.value = null
}

/* ==============================================================
   RÉ-HYDRATATION SI LE PRODUIT CHANGE (sans démontage)
   ============================================================== */
watch(
  () => props.produit,
  (produit) => {
    if (!produit) {
      form.reset()
      form.clearErrors()
      imagePreview.value = null
      return
    }

    form.nom = produit.nom ?? ''
    form.code_barre = produit.code_barre ?? ''
    form.categorie_id = produit.categorie_id ?? null
    form.unite_id = produit.unite_id ?? null
    form.prix_achat = toNumberOrNull(produit.prix_achat) ?? 0
    form.prix_vente_detail = toNumberOrNull(produit.prix_vente_detail) ?? 0
    form.prix_vente_gros = toNumberOrNull(produit.prix_vente_gros)
    form.seuil_gros = toNumberOrNull(produit.seuil_gros) ?? 10
    form.seuil_alerte = toNumberOrNull(produit.seuil_alerte) ?? 5
    form.actif = toBool(produit.actif)
    form.image = null
    imagePreview.value = produit.image_url ?? null
    form.clearErrors()
  }
)

/* ==============================================================
   OPTIONS
   ============================================================== */
const categorieOptions = computed(() => (props.categories || []).map((c) => ({ value: c.id, label: c.nom })))

const uniteOptions = computed(() =>
  (props.unites || []).map((u) => ({
    value: u.id,
    label: u.symbole ? `${u.nom} (${u.symbole})` : u.nom
  }))
)

/* ==============================================================
   SOUMISSION
   ============================================================== */
const submit = () => {
  if (form.processing) return

  // ✅ Utilise form.post avec _method=put (méthode officielle Inertia)
  // pour que forceFormData (upload) fonctionne correctement
  const options = {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      ElMessage.success(isEdit.value ? 'Produit mis à jour.' : 'Produit créé.')
      // Reset image preview locale en mode création
      if (!isEdit.value) {
        form.reset()
        imagePreview.value = null
      }
    },
    onError: () => {
      ElMessage.error('Veuillez corriger les erreurs du formulaire.')
    }
  }

  if (isEdit.value || props.method === 'put') {
    form
      .transform((data) => ({
        ...data,
        _method: 'put'
      }))
      .post(props.submitRoute, options)
  } else {
    form.post(props.submitRoute, options)
  }
}

/* ==============================================================
   ROUTE D'ANNULATION
   ============================================================== */
const annuler = () => {
  window.history.back()
  // ou, si tu préfères explicite :
  // router.visit(route('produits.index'))
}
</script>

<template>
  <ElForm
    label-position="top"
    @submit.prevent="submit"
  >
    <ElRow :gutter="16">
      <!-- ======================================================
           INFORMATIONS GÉNÉRALES
           ====================================================== -->
      <ElCol :span="24">
        <ElCard
          shadow="never"
          class="mb-4"
        >
          <template #header>Informations générales</template>

          <ElRow :gutter="16">
            <ElCol
              :xs="24"
              :md="12"
            >
              <ElFormItem
                label="Nom du produit"
                :error="form.errors.nom"
                required
              >
                <ElInput
                  v-model="form.nom"
                  placeholder="Ex: Riz parfumé 5kg"
                />
              </ElFormItem>
            </ElCol>

            <ElCol
              :xs="24"
              :md="12"
            >
              <ElFormItem
                label="Code-barre"
                :error="form.errors.code_barre"
              >
                <ElInput
                  v-model="form.code_barre"
                  placeholder="Optionnel"
                />
              </ElFormItem>
            </ElCol>

            <ElCol
              :xs="24"
              :md="12"
            >
              <ElFormItem
                label="Catégorie"
                :error="form.errors.categorie_id"
                required
              >
                <ElSelect
                  v-model="form.categorie_id"
                  placeholder="Choisir une catégorie"
                  filterable
                  style="width: 100%"
                >
                  <ElOption
                    v-for="option in categorieOptions"
                    :key="option.value"
                    :label="option.label"
                    :value="option.value"
                  />
                </ElSelect>
              </ElFormItem>
            </ElCol>

            <ElCol
              :xs="24"
              :md="12"
            >
              <ElFormItem
                label="Unité"
                :error="form.errors.unite_id"
                required
              >
                <ElSelect
                  v-model="form.unite_id"
                  placeholder="Choisir une unité"
                  filterable
                  style="width: 100%"
                >
                  <ElOption
                    v-for="option in uniteOptions"
                    :key="option.value"
                    :label="option.label"
                    :value="option.value"
                  />
                </ElSelect>
              </ElFormItem>
            </ElCol>

            <ElCol :span="24">
              <ElFormItem
                label="Image du produit"
                :error="form.errors.image"
              >
                <div class="image-upload">
                  <div
                    v-if="imagePreview"
                    class="image-preview"
                  >
                    <img
                      :src="imagePreview"
                      alt="Aperçu"
                    />
                    <ElButton
                      type="danger"
                      size="small"
                      circle
                      class="remove-btn"
                      @click="removeImage"
                    >
                      ✕
                    </ElButton>
                  </div>

                  <label
                    v-else
                    class="upload-placeholder"
                  >
                    <input
                      type="file"
                      accept="image/*"
                      hidden
                      @change="onImageChange"
                    />
                    <span>+ Ajouter une image</span>
                  </label>
                </div>
              </ElFormItem>
            </ElCol>
          </ElRow>
        </ElCard>
      </ElCol>

      <!-- ======================================================
           PRIX
           ====================================================== -->
      <ElCol
        :xs="24"
        :md="12"
      >
        <ElCard
          shadow="never"
          class="mb-4"
        >
          <template #header>Prix</template>

          <ElFormItem
            label="Prix d'achat"
            :error="form.errors.prix_achat"
            required
          >
            <ElInputNumber
              v-model="form.prix_achat"
              :min="0"
              :precision="2"
              :step="100"
              style="width: 100%"
            />
          </ElFormItem>

          <ElFormItem
            label="Prix de vente détail"
            :error="form.errors.prix_vente_detail"
            required
          >
            <ElInputNumber
              v-model="form.prix_vente_detail"
              :min="0"
              :precision="2"
              :step="100"
              style="width: 100%"
            />
          </ElFormItem>
        </ElCard>
      </ElCol>

      <!-- ======================================================
           PRIX DE GROS & ALERTES
           ====================================================== -->
      <ElCol
        :xs="24"
        :md="12"
      >
        <ElCard
          shadow="never"
          class="mb-4"
        >
          <template #header>Prix de gros & alertes</template>

          <ElFormItem
            label="Prix de vente gros"
            :error="form.errors.prix_vente_gros"
          >
            <ElInputNumber
              v-model="form.prix_vente_gros"
              :min="0"
              :precision="2"
              :step="0.01"
              :step-strictly="false"
              controls-position="right"
              style="width: 100%"
            />
          </ElFormItem>

          <ElFormItem
            label="Seuil de gros (à partir de X unités)"
            :error="form.errors.seuil_gros"
            required
          >
            <ElInputNumber
              v-model="form.seuil_gros"
              :min="1"
              style="width: 100%"
            />
          </ElFormItem>

          <ElFormItem
            label="Seuil d'alerte stock"
            :error="form.errors.seuil_alerte"
            required
          >
            <ElInputNumber
              v-model="form.seuil_alerte"
              :min="0"
              style="width: 100%"
            />
          </ElFormItem>
        </ElCard>
      </ElCol>

      <!-- ======================================================
           ÉTAT
           ====================================================== -->
      <ElCol :span="24">
        <ElCard shadow="never">
          <ElFormItem label="État">
            <ElSwitch
              v-model="form.actif"
              active-text="Actif"
              inactive-text="Inactif"
            />
          </ElFormItem>
        </ElCard>
      </ElCol>

      <!-- ======================================================
           ACTIONS
           ====================================================== -->
      <ElCol :span="24">
        <div class="form-actions">
          <ElButton @click="annuler">Annuler</ElButton>
          <ElButton
            type="primary"
            native-type="submit"
            :loading="form.processing"
            :disabled="form.processing"
          >
            {{ submitLabel }}
          </ElButton>
        </div>
      </ElCol>
    </ElRow>
  </ElForm>
</template>

<style scoped>
.mb-4 {
  margin-bottom: 16px;
}

.image-upload {
  display: flex;
  align-items: center;
  gap: 12px;
}

.image-preview {
  position: relative;
  width: 120px;
  height: 120px;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid var(--el-border-color);
}

.image-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.remove-btn {
  position: absolute;
  top: 4px;
  right: 4px;
}

.upload-placeholder {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 120px;
  height: 120px;
  border: 2px dashed var(--el-border-color);
  border-radius: 8px;
  cursor: pointer;
  color: var(--el-text-color-secondary);
  font-size: 13px;
  text-align: center;
  transition: border-color 0.2s;
}

.upload-placeholder:hover {
  border-color: var(--el-color-primary);
  color: var(--el-color-primary);
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}
</style>
