<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'

const props = defineProps({
  produits: { type: Array, default: () => [] }
})

/* ==============================================================
   FORMULAIRE
   ============================================================== */
const form = useForm({
  produit_ids: [],
  date_inventaire: new Date().toISOString().slice(0, 10),
  note: ''
})

/* ==============================================================
   FORMATAGE
   ============================================================== */
const formatPrice = (value) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(value || 0))

/* ==============================================================
   AUTOCOMPLETE PRODUITS
   ============================================================== */
const autocompleteRef = ref(null)
const valeurAutocomplete = ref('')

const produitsDisponibles = computed(() => props.produits.filter((p) => !form.produit_ids.includes(p.id)))

const fetchSuggestions = (queryString, cb) => {
  const q = (queryString || '').trim().toLowerCase()
  if (!q) return cb(produitsDisponibles.value.slice(0, 50))
  const resultats = produitsDisponibles.value.filter((p) => p.nom?.toLowerCase().includes(q) || p.code_barre?.toLowerCase().includes(q))
  cb(resultats.slice(0, 50))
}

const produitsSelectionnes = computed(() => props.produits.filter((p) => form.produit_ids.includes(p.id)))

const ajouterProduit = (produit) => {
  if (!produit) return
  if (!form.produit_ids.includes(produit.id)) {
    form.produit_ids.push(produit.id)
  }
  valeurAutocomplete.value = ''
}

const ajouterPremiereSuggestion = () => {
  const first = autocompleteRef.value?.suggestions?.[0]
  if (first) ajouterProduit(first)
}

const retirerProduit = (produitId) => {
  const idx = form.produit_ids.indexOf(produitId)
  if (idx !== -1) form.produit_ids.splice(idx, 1)
}

const toutAjouter = () => {
  form.produit_ids = props.produits.map((p) => p.id)
  ElMessage.success(`${props.produits.length} produits ajoutés.`)
}

const toutRetirer = () => {
  form.produit_ids = []
}

/* ==============================================================
   SOUMISSION
   ============================================================== */
const saving = ref(false)

const submit = () => {
  if (!form.produit_ids.length) {
    return ElMessage.warning('Sélectionnez au moins un produit.')
  }

  saving.value = true
  form
    .transform((data) => ({
      produit_ids: data.produit_ids.length ? data.produit_ids : null,
      date_inventaire: data.date_inventaire || null,
      note: data.note || null
    }))
    .post(route('inventaires.store'), {
      preserveScroll: true,
      onSuccess: () => ElMessage.success('Inventaire créé.'),
      onError: (errors) => {
        const first = Object.values(errors || {})[0]
        ElMessage.error(first || 'Erreur lors de la création.')
      },
      onFinish: () => (saving.value = false)
    })
}

const annuler = () => router.visit(route('inventaires.index'))
</script>

<template layout="AuthenticatedLayout">
  <Head title="Nouvel inventaire" />

  <div class="page-header">
    <h1 class="page-title">Nouvel inventaire</h1>
    <ElButton @click="annuler">
      <AppIcon
        icon="ri:arrow-left-line"
        style="margin-right: 4px"
      />
      Retour
    </ElButton>
  </div>

  <ElForm
    :model="form"
    label-position="top"
    @submit.prevent="submit"
  >
    <!-- INFOS GÉNÉRALES -->
    <ElCard
      shadow="never"
      class="section-card"
    >
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:information-line" />
          <span>Informations générales</span>
        </div>
      </template>

      <div class="form-grid">
        <ElFormItem
          label="Date d'inventaire"
          :error="form.errors.date_inventaire"
        >
          <ElDatePicker
            v-model="form.date_inventaire"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="Date d'inventaire"
            style="width: 100%"
          />
        </ElFormItem>
      </div>

      <ElFormItem
        label="Note"
        :error="form.errors.note"
      >
        <ElInput
          v-model="form.note"
          type="textarea"
          :rows="2"
          placeholder="Informations complémentaires..."
          maxlength="1000"
          show-word-limit
        />
      </ElFormItem>
    </ElCard>

    <!-- PRODUITS -->
    <ElCard
      shadow="never"
      class="section-card"
    >
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:file-list-3-line" />
          <span>Produits à inventorier</span>
          <ElTag
            type="info"
            effect="plain"
            round
            size="small"
          >
            {{ form.produit_ids.length }}
          </ElTag>
        </div>
      </template>

      <div class="add-line">
        <ElAutocomplete
          ref="autocompleteRef"
          v-model="valeurAutocomplete"
          :fetch-suggestions="fetchSuggestions"
          placeholder="Rechercher un produit (nom ou code-barre) — Entrée pour ajouter"
          clearable
          :trigger-on-focus="true"
          :debounce="150"
          value-key="nom"
          class="add-line__autocomplete"
          @select="ajouterProduit"
          @keyup.enter="ajouterPremiereSuggestion"
        >
          <template #default="{ item }">
            <div class="suggestion-item">
              <div class="suggestion-item__main">
                <strong>{{ item.nom }}</strong>
                <span
                  v-if="item.code_barre"
                  class="suggestion-item__code"
                >
                  {{ item.code_barre }}
                </span>
              </div>
              <div class="suggestion-item__meta">
                <ElTag
                  type="info"
                  effect="plain"
                  round
                  size="small"
                >
                  Stock : {{ item.stock_actuel }}
                </ElTag>
                <span
                  v-if="item.unite"
                  class="suggestion-item__unit"
                  >/ {{ item.unite }}</span
                >
              </div>
            </div>
          </template>
          <template #prefix><AppIcon icon="ri:search-line" /></template>
        </ElAutocomplete>

        <ElButton @click="toutAjouter">Tout ajouter</ElButton>
        <ElButton
          :disabled="!form.produit_ids.length"
          @click="toutRetirer"
        >
          Tout retirer
        </ElButton>
      </div>

      <ElAlert
        v-if="form.errors.produit_ids"
        :title="form.errors.produit_ids"
        type="error"
        :closable="false"
        show-icon
        style="margin-bottom: 12px"
      />

      <!-- TABLEAU PRODUITS SÉLECTIONNÉS -->
      <ElTable
        v-if="produitsSelectionnes.length"
        :data="produitsSelectionnes"
        stripe
        header-cell-class-name="table-header"
      >
        <ElTableColumn
          label="Produit"
          min-width="220"
        >
          <template #default="{ row }">
            <strong>{{ row.nom }}</strong>
            <div
              v-if="row.code_barre"
              class="line-meta"
            >
              {{ row.code_barre }}
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Catégorie"
          width="140"
        >
          <template #default="{ row }">{{ row.categorie.nom || '-' }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Unité"
          width="90"
          align="center"
        >
          <template #default="{ row }">{{ row.unite.nom || '-' }}</template>
        </ElTableColumn>

        <ElTableColumn
          label="Stock actuel"
          width="120"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="row.stock_actuel > 0 ? 'info' : 'danger'"
              effect="plain"
              round
            >
              {{ row.stock_actuel }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Prix achat"
          width="140"
          align="right"
        >
          <template #default="{ row }">{{ formatPrice(row.prix_achat) }}</template>
        </ElTableColumn>

        <ElTableColumn
          label=""
          width="70"
          align="center"
        >
          <template #default="{ row }">
            <ElButton
              type="danger"
              text
              size="small"
              @click="retirerProduit(row.id)"
            >
              <AppIcon icon="ri:delete-bin-line" />
            </ElButton>
          </template>
        </ElTableColumn>
      </ElTable>

      <ElEmpty
        v-else
        description="Aucun produit sélectionné"
        :image-size="80"
      />
    </ElCard>

    <!-- ACTIONS -->
    <div class="actions">
      <ElButton
        :disabled="saving"
        @click="annuler"
        >Annuler</ElButton
      >
      <ElButton
        type="primary"
        :loading="saving"
        @click="submit"
      >
        Créer l'inventaire
      </ElButton>
    </div>
  </ElForm>
</template>

<style scoped>
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.page-title {
  margin: 0;
  font-size: 22px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.section-card {
  margin-bottom: 16px;
}
.card-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.form-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
}
.form-grid :deep(.el-form-item) {
  margin-bottom: 0;
}

.add-line {
  display: flex;
  gap: 10px;
  margin-bottom: 16px;
  flex-wrap: wrap;
}
.add-line__autocomplete {
  flex: 1;
  min-width: 280px;
}

.suggestion-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  width: 100%;
}
.suggestion-item__main {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.suggestion-item__code {
  font-size: 11px;
  color: var(--el-text-color-secondary);
}
.suggestion-item__meta {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}
.suggestion-item__unit {
  font-size: 11px;
  color: var(--el-text-color-secondary);
}

.table-header {
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.line-meta {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-top: 2px;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
}

@media (max-width: 900px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 767px) {
  .page-title {
    font-size: 18px;
  }
  .add-line {
    flex-direction: column;
  }
  .add-line__autocomplete {
    width: 100%;
  }
  .actions {
    flex-direction: column-reverse;
  }
  .actions > * {
    width: 100%;
  }
}
</style>
