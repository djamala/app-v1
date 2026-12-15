<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref } from 'vue'

const props = defineProps({
  fournisseurs: { type: Array, default: () => [] },
  produits: { type: Array, default: () => [] }
})

/* ==============================================================
   FORMULAIRE
   ============================================================== */
const form = useForm({
  fournisseur_id: null,
  date_commande: new Date().toISOString().slice(0, 10),
  date_livraison_prevue: '',
  note: '',
  lignes: []
})

/* ==============================================================
   AUTOCOMPLETE PRODUITS
   ============================================================== */
const autocompleteRef = ref(null)
const valeurAutocomplete = ref('')

const fetchSuggestions = (queryString, cb) => {
  const q = (queryString || '').trim().toLowerCase()

  if (!q) {
    return cb(props.produits.slice(0, 50))
  }

  const resultats = props.produits.filter((p) => {
    return p.nom?.toLowerCase().includes(q) || p.code_barre?.toLowerCase().includes(q)
  })

  cb(resultats.slice(0, 50))
}

/* ==============================================================
   AJOUT AU PANIER
   ============================================================== */
const ajouterProduit = (produit) => {
  if (!produit) return

  const existante = form.lignes.find((l) => l.produit_id === produit.id)
  if (existante) {
    existante.quantite += 1
  } else {
    form.lignes.push({
      produit_id: produit.id,
      nom: produit.nom,
      code_barre: produit.code_barre,
      unite: produit.unite,
      stock_actuel: produit.stock_actuel,
      quantite: 1,
      prix_unitaire: Number(produit.prix_achat) || 0
    })
  }

  valeurAutocomplete.value = ''
  nextTick(() => {
    autocompleteRef.value?.inputRef?.focus?.()
  })
}

const ajouterPremiereSuggestion = () => {
  const first = autocompleteRef.value?.suggestions?.[0]
  if (first) ajouterProduit(first)
}

const supprimerLigne = (index) => {
  form.lignes.splice(index, 1)
}

/* ==============================================================
   CALCULS
   ============================================================== */
const sousTotal = (ligne) => Number(ligne.quantite || 0) * Number(ligne.prix_unitaire || 0)

const totalGeneral = computed(() => form.lignes.reduce((sum, l) => sum + sousTotal(l), 0))

const formatPrice = (value) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(value || 0))

/* ==============================================================
   SOUMISSION
   ============================================================== */
const saving = ref(false)

const submit = () => {
  if (!form.fournisseur_id) {
    return ElMessage.warning('Sélectionnez un fournisseur.')
  }
  if (!form.lignes.length) {
    return ElMessage.warning('Ajoutez au moins une ligne.')
  }

  saving.value = true
  form
    .transform((data) => ({
      fournisseur_id: data.fournisseur_id,
      date_commande: data.date_commande || null,
      date_livraison_prevue: data.date_livraison_prevue || null,
      note: data.note || null,
      lignes: data.lignes.map((l) => ({
        produit_id: l.produit_id,
        quantite: Number(l.quantite),
        prix_unitaire: Number(l.prix_unitaire)
      }))
    }))
    .post(route('commandes.store'), {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success('Commande créée avec succès.')
      },
      onError: (errors) => {
        const first = Object.values(errors || {})[0]
        ElMessage.error(first || 'Erreur lors de la création.')
      },
      onFinish: () => {
        saving.value = false
      }
    })
}

const annuler = () => router.visit(route('commandes-fournisseurs.index'))
</script>

<template layout="AuthenticatedLayout">
  <Head title="Nouvelle commande fournisseur" />

  <div class="page-header">
    <h1 class="page-title">Nouvelle commande fournisseur</h1>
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
    <!-- ==========================================================
         INFOS GÉNÉRALES
         ========================================================== -->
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
          label="Fournisseur"
          required
          :error="form.errors.fournisseur_id"
        >
          <ElSelect
            v-model="form.fournisseur_id"
            placeholder="Sélectionner un fournisseur"
            filterable
            style="width: 100%"
          >
            <ElOption
              v-for="f in fournisseurs"
              :key="f.id"
              :label="f.nom"
              :value="f.id"
            />
          </ElSelect>
        </ElFormItem>

        <ElFormItem
          label="Date de commande"
          :error="form.errors.date_commande"
        >
          <ElDatePicker
            v-model="form.date_commande"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="Date de commande"
            style="width: 100%"
          />
        </ElFormItem>

        <ElFormItem
          label="Livraison prévue"
          :error="form.errors.date_livraison_prevue"
        >
          <ElDatePicker
            v-model="form.date_livraison_prevue"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="Date de livraison prévue"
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

    <!-- ==========================================================
         LIGNES
         ========================================================== -->
    <ElCard
      shadow="never"
      class="section-card"
    >
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:file-list-3-line" />
          <span>Lignes de commande</span>
          <ElTag
            type="info"
            effect="plain"
            round
            size="small"
          >
            {{ form.lignes.length }}
          </ElTag>
        </div>
      </template>

      <!-- Ajout d'un produit via autocomplete -->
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
                <span class="suggestion-item__price">{{ formatPrice(item.prix_achat) }}</span>
                <ElTag
                  :type="item.stock_actuel > 0 ? 'info' : 'danger'"
                  effect="plain"
                  round
                  size="small"
                >
                  Stock : {{ item.stock_actuel }}
                </ElTag>
                <span
                  v-if="item.unite"
                  class="suggestion-item__unit"
                >
                  / {{ item.unite.nom }}
                </span>
              </div>
            </div>
          </template>

          <template #prefix>
            <AppIcon icon="ri:search-line" />
          </template>
        </ElAutocomplete>
      </div>

      <ElAlert
        v-if="form.errors.lignes"
        :title="form.errors.lignes"
        type="error"
        :closable="false"
        show-icon
        style="margin-bottom: 12px"
      />

      <!-- Tableau des lignes -->
      <ElTable
        v-if="form.lignes.length"
        :data="form.lignes"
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
          label="Unité"
          width="100"
          align="center"
        >
          <template #default="{ row }">
            {{ row.unite.nom || '-' }}
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Stock"
          width="100"
          align="center"
        >
          <template #default="{ row }">
            <ElTag
              :type="row.stock_actuel > 0 ? 'info' : 'danger'"
              effect="plain"
              round
              size="small"
            >
              {{ row.stock_actuel }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Quantité"
          width="140"
        >
          <template #default="{ row, $index }">
            <ElInputNumber
              v-model="row.quantite"
              :min="1"
              :step="1"
              size="small"
              controls-position="right"
              style="width: 100%"
            />
            <div
              v-if="form.errors[`lignes.${$index}.quantite`]"
              class="line-error"
            >
              {{ form.errors[`lignes.${$index}.quantite`] }}
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Prix unitaire"
          width="160"
        >
          <template #default="{ row, $index }">
            <ElInputNumber
              v-model="row.prix_unitaire"
              :min="0"
              :step="100"
              :precision="0"
              size="small"
              controls-position="right"
              style="width: 100%"
            />
            <div
              v-if="form.errors[`lignes.${$index}.prix_unitaire`]"
              class="line-error"
            >
              {{ form.errors[`lignes.${$index}.prix_unitaire`] }}
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label="Sous-total"
          width="150"
          align="right"
        >
          <template #default="{ row }">
            <strong>{{ formatPrice(sousTotal(row)) }}</strong>
          </template>
        </ElTableColumn>

        <ElTableColumn
          label=""
          width="70"
          align="center"
        >
          <template #default="{ $index }">
            <ElButton
              type="danger"
              text
              size="small"
              @click="supprimerLigne($index)"
            >
              <AppIcon icon="ri:delete-bin-line" />
            </ElButton>
          </template>
        </ElTableColumn>
      </ElTable>

      <ElEmpty
        v-else
        description="Aucune ligne ajoutée"
        :image-size="80"
      />

      <!-- Total -->
      <div
        v-if="form.lignes.length"
        class="total-row"
      >
        <span class="total-label">Total général</span>
        <span class="total-value">{{ formatPrice(totalGeneral) }}</span>
      </div>
    </ElCard>

    <!-- ==========================================================
         ACTIONS
         ========================================================== -->
    <div class="actions">
      <ElButton
        :disabled="saving"
        @click="annuler"
      >
        Annuler
      </ElButton>
      <ElButton
        type="primary"
        :loading="saving"
        @click="submit"
      >
        Créer la commande
      </ElButton>
    </div>
  </ElForm>
</template>

<style scoped>
/* ==============================================================
   EN-TÊTE
   ============================================================== */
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

/* ==============================================================
   CARTES / SECTIONS
   ============================================================== */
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

/* ==============================================================
   GRILLE FORM
   ============================================================== */
.form-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
}
.form-grid :deep(.el-form-item) {
  margin-bottom: 0;
}

/* ==============================================================
   AUTOCOMPLETE / AJOUT
   ============================================================== */
.add-line {
  display: flex;
  gap: 10px;
  margin-bottom: 16px;
}
.add-line__autocomplete {
  flex: 1;
  min-width: 280px;
}

/* Personnalisation des suggestions */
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
.suggestion-item__price {
  font-weight: 600;
  color: var(--el-color-primary);
  font-size: 13px;
}
.suggestion-item__unit {
  font-size: 11px;
  color: var(--el-text-color-secondary);
}

/* ==============================================================
   TABLEAU
   ============================================================== */
.table-header {
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.line-meta {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-top: 2px;
}
.line-error {
  font-size: 11px;
  color: var(--el-color-danger);
  margin-top: 4px;
}

/* ==============================================================
   TOTAL
   ============================================================== */
.total-row {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 16px;
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px solid var(--el-border-color-lighter);
}
.total-label {
  font-weight: 600;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  font-size: 13px;
}
.total-value {
  font-size: 22px;
  font-weight: 700;
  color: var(--el-color-primary);
}

/* ==============================================================
   ACTIONS
   ============================================================== */
.actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
}

/* ==============================================================
   RESPONSIVE
   ============================================================== */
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
