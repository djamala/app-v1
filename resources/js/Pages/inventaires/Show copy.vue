<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, reactive, ref } from 'vue'

const props = defineProps({
  inventaire: { type: Object, required: true }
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

const formatDate = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(date))
}
const formatDateTime = (date) => {
  if (!date) return '-'
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(date))
}

/* ==============================================================
   STATUT
   ============================================================== */
const statutOptions = [
  { value: 'brouillon', label: 'Brouillon', type: 'info' },
  { value: 'en_cours', label: 'En cours', type: 'warning' },
  { value: 'valide', label: 'Validé', type: 'success' },
  { value: 'annule', label: 'Annulé', type: 'danger' }
]
const statutTagType = (s) => statutOptions.find((o) => o.value === s)?.type || 'info'
const statutLabel = computed(() => props.inventaire.libelle_statut || statutOptions.find((o) => o.value === props.inventaire.statut)?.label || props.inventaire.statut)

/* ==============================================================
   ÉTAT DÉRIVÉ
   ============================================================== */
const peutDemarrer = computed(() => props.inventaire.statut === 'brouillon')
const peutSaisir = computed(() => props.inventaire.statut === 'en_cours')
const peutValider = computed(() => props.inventaire.statut === 'en_cours')
const peutAnnuler = computed(() => ['brouillon', 'en_cours'].includes(props.inventaire.statut))

/* ==============================================================
   ACTIONS GÉNÉRALES
   ============================================================== */
const processing = ref(false)

const retourListe = () => router.visit(route('inventaires.index'))

const demarrerInventaire = async () => {
  try {
    await ElMessageBox.confirm(
      `Démarrer l'inventaire « ${props.inventaire.reference} » ?\n\n` + `Le statut passera à « En cours » et vous pourrez saisir les quantités physiques.`,
      "Démarrer l'inventaire",
      { confirmButtonText: 'Démarrer', cancelButtonText: 'Annuler', type: 'warning' }
    )
  } catch {
    return
  }

  router.post(
    route('inventaires.demarrer', props.inventaire.id),
    {},
    {
      preserveScroll: true,
      onStart: () => (processing.value = true),
      onSuccess: () => ElMessage.success('Inventaire démarré.'),
      onError: (errors) => ElMessage.error(Object.values(errors || {})[0] || 'Erreur.'),
      onFinish: () => (processing.value = false)
    }
  )
}

const validerInventaire = async () => {
  try {
    await ElMessageBox.confirm(
      `Valider l'inventaire « ${props.inventaire.reference} » ?\n\n` + `⚠️ Le stock sera ajusté selon les quantités physiques saisies. Cette action est irréversible.`,
      "Valider l'inventaire",
      { confirmButtonText: 'Valider', cancelButtonText: 'Annuler', type: 'warning' }
    )
  } catch {
    return
  }

  router.post(
    route('inventaires.valider', props.inventaire.id),
    {},
    {
      preserveScroll: true,
      onStart: () => (processing.value = true),
      onSuccess: () => ElMessage.success('Inventaire validé. Stock ajusté.'),
      onError: (errors) => ElMessage.error(Object.values(errors || {})[0] || 'Erreur.'),
      onFinish: () => (processing.value = false)
    }
  )
}

const dialogAnnuler = ref(false)
const savingAnnuler = ref(false)
const annulerForm = reactive({ motif: '' })

const ouvrirAnnuler = () => {
  annulerForm.motif = ''
  dialogAnnuler.value = true
}

const envoyerAnnuler = () => {
  if ((annulerForm.motif || '').trim().length < 5) {
    return ElMessage.warning('Le motif doit contenir au moins 5 caractères.')
  }
  savingAnnuler.value = true
  router.post(
    route('inventaires.annuler', props.inventaire.id),
    { motif: annulerForm.motif.trim() },
    {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success('Inventaire annulé.')
        dialogAnnuler.value = false
      },
      onError: (errors) => ElMessage.error(Object.values(errors || {})[0] || 'Erreur.'),
      onFinish: () => (savingAnnuler.value = false)
    }
  )
}

/* ==============================================================
   SAISIE D'UNE LIGNE
   ============================================================== */
const dialogSaisie = ref(false)
const savingSaisie = ref(false)
const saisieForm = reactive({ ligne: null, quantite_physique: 0, note: '' })

const ouvrirSaisie = (ligne) => {
  saisieForm.ligne = ligne
  saisieForm.quantite_physique = ligne.quantite_physique ?? ligne.quantite_theorique ?? 0
  saisieForm.note = ligne.note || ''
  dialogSaisie.value = true
}

const ecartPreview = computed(() => {
  if (!saisieForm.ligne) return 0
  return Number(saisieForm.quantite_physique || 0) - Number(saisieForm.ligne.quantite_theorique || 0)
})

const envoyerSaisie = () => {
  if (!saisieForm.ligne) return
  savingSaisie.value = true
  router.post(
    route('inventaires.lignes.saisir', {
      inventaire: props.inventaire.id,
      ligne: saisieForm.ligne.id
    }),
    {
      quantite_physique: Number(saisieForm.quantite_physique),
      note: saisieForm.note || null
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success('Ligne mise à jour.')
        dialogSaisie.value = false
      },
      onError: (errors) => ElMessage.error(Object.values(errors || {})[0] || 'Erreur.'),
      onFinish: () => (savingSaisie.value = false)
    }
  )
}

/* ==============================================================
   TOTAUX
   ============================================================== */
const lignesAvecEcart = computed(() => props.inventaire.lignes.filter((l) => l.avec_ecart))
const nbManques = computed(() => props.inventaire.lignes.filter((l) => l.est_manque).length)
const nbSurplus = computed(() => props.inventaire.lignes.filter((l) => l.est_surplus).length)
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Inventaire ${inventaire.reference}`" />

  <!-- EN-TÊTE -->
  <div class="page-header">
    <div class="page-header__left">
      <ElButton
        text
        @click="retourListe"
      >
        <AppIcon
          icon="ri:arrow-left-line"
          style="margin-right: 4px"
        />
        Retour
      </ElButton>
      <h1 class="page-title">Inventaire #{{ inventaire.reference }}</h1>
      <ElTag
        :type="statutTagType(inventaire.statut)"
        effect="light"
        round
      >
        {{ statutLabel }}
      </ElTag>
    </div>

    <div class="page-header__actions">
      <ElButton
        v-if="peutDemarrer"
        type="primary"
        :loading="processing"
        @click="demarrerInventaire"
      >
        <AppIcon
          icon="ri:play-line"
          style="margin-right: 4px"
        />
        Démarrer
      </ElButton>
      <ElButton
        v-if="peutValider"
        type="success"
        :loading="processing"
        @click="validerInventaire"
      >
        <AppIcon
          icon="ri:check-line"
          style="margin-right: 4px"
        />
        Valider
      </ElButton>
      <ElButton
        v-if="peutAnnuler"
        type="danger"
        @click="ouvrirAnnuler"
      >
        <AppIcon
          icon="ri:close-line"
          style="margin-right: 4px"
        />
        Annuler
      </ElButton>
    </div>
  </div>

  <!-- CARTES : INFOS + STATS -->
  <div class="cards-grid">
    <ElCard shadow="never">
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:information-line" />
          <span>Informations</span>
        </div>
      </template>
      <ElDescriptions
        :column="2"
        border
      >
        <ElDescriptionsItem label="Date d'inventaire">
          {{ formatDate(inventaire.date_inventaire) }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Date validation">
          {{ formatDateTime(inventaire.date_validation) }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Créé par">
          {{ inventaire.user?.name || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="Validé par">
          {{ inventaire.valide_par?.name || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem
          label="Note"
          :span="2"
        >
          {{ inventaire.note || '-' }}
        </ElDescriptionsItem>
      </ElDescriptions>
    </ElCard>

    <ElCard shadow="never">
      <template #header>
        <div class="card-title">
          <AppIcon icon="ri:bar-chart-line" />
          <span>Statistiques</span>
        </div>
      </template>
      <div class="stats">
        <div class="stat">
          <span class="stat__label">Produits</span>
          <span class="stat__value">{{ inventaire.nb_produits }}</span>
        </div>
        <div class="stat">
          <span class="stat__label">Écarts</span>
          <span
            class="stat__value"
            :class="{ 'stat__value--danger': inventaire.nb_ecarts > 0 }"
          >
            {{ inventaire.nb_ecarts }}
          </span>
        </div>
        <div class="stat">
          <span class="stat__label">Manques</span>
          <span class="stat__value stat__value--danger">{{ nbManques }}</span>
        </div>
        <div class="stat">
          <span class="stat__label">Surplus</span>
          <span class="stat__value stat__value--success">{{ nbSurplus }}</span>
        </div>
        <div class="stat stat--full">
          <span class="stat__label">Valeur écart</span>
          <span
            class="stat__value"
            :class="{
              'stat__value--danger': Number(inventaire.valeur_ecart) < 0,
              'stat__value--success': Number(inventaire.valeur_ecart) > 0
            }"
          >
            {{ formatPrice(inventaire.valeur_ecart) }}
          </span>
        </div>
      </div>
    </ElCard>
  </div>

  <!-- LIGNES -->
  <ElCard
    shadow="never"
    class="section-card"
  >
    <template #header>
      <div class="card-title">
        <AppIcon icon="ri:file-list-3-line" />
        <span>Lignes d'inventaire</span>
        <ElTag
          type="info"
          effect="plain"
          round
          size="small"
        >
          {{ inventaire.lignes.length }}
        </ElTag>
      </div>
    </template>

    <ElTable
      :data="inventaire.lignes"
      stripe
      header-cell-class-name="table-header"
    >
      <ElTableColumn
        label="Produit"
        min-width="220"
      >
        <template #default="{ row }">
          <strong>{{ row.produit?.nom || '-' }}</strong>
          <div
            v-if="row.produit?.code_barre"
            class="line-meta"
          >
            {{ row.produit.code_barre }}
          </div>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Unité"
        width="90"
        align="center"
      >
        <template #default="{ row }">{{ row.produit?.unite || '-' }}</template>
      </ElTableColumn>

      <ElTableColumn
        prop="quantite_theorique"
        label="Théorique"
        width="110"
        align="center"
      />

      <ElTableColumn
        prop="quantite_physique"
        label="Physique"
        width="110"
        align="center"
      >
        <template #default="{ row }">
          <span v-if="row.quantite_physique !== null">{{ row.quantite_physique }}</span>
          <ElTag
            v-else
            type="info"
            effect="plain"
            round
            size="small"
            >Non saisi</ElTag
          >
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="ecart"
        label="Écart"
        width="110"
        align="center"
      >
        <template #default="{ row }">
          <ElTag
            v-if="row.avec_ecart"
            :type="row.est_manque ? 'danger' : 'success'"
            effect="light"
            round
          >
            {{ row.est_manque ? '' : '+' }}{{ row.ecart }}
          </ElTag>
          <span
            v-else
            class="text-muted"
            >—</span
          >
        </template>
      </ElTableColumn>

      <ElTableColumn
        prop="prix_unitaire"
        label="Prix unit."
        width="130"
        align="right"
      >
        <template #default="{ row }">{{ formatPrice(row.prix_unitaire) }}</template>
      </ElTableColumn>

      <ElTableColumn
        prop="valeur_ecart"
        label="Valeur écart"
        width="140"
        align="right"
      >
        <template #default="{ row }">
          <span
            :class="{
              'text-danger': Number(row.valeur_ecart) < 0,
              'text-success': Number(row.valeur_ecart) > 0
            }"
          >
            {{ formatPrice(row.valeur_ecart) }}
          </span>
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Note"
        min-width="140"
      >
        <template #default="{ row }">{{ row.note || '-' }}</template>
      </ElTableColumn>

      <ElTableColumn
        v-if="peutSaisir"
        label=""
        width="100"
        align="center"
        fixed="right"
      >
        <template #default="{ row }">
          <ElButton
            size="small"
            type="primary"
            text
            @click="ouvrirSaisie(row)"
          >
            Saisir
          </ElButton>
        </template>
      </ElTableColumn>
    </ElTable>
  </ElCard>

  <!-- DIALOG SAISIE -->
  <ElDialog
    v-model="dialogSaisie"
    title="Saisir la quantité physique"
    width="480px"
    :close-on-click-modal="!savingSaisie"
  >
    <ElForm
      v-if="saisieForm.ligne"
      label-position="top"
    >
      <ElFormItem label="Produit">
        <strong>{{ saisieForm.ligne.produit?.nom }}</strong>
      </ElFormItem>
      <ElFormItem label="Quantité théorique">
        <span>{{ saisieForm.ligne.quantite_theorique }}</span>
      </ElFormItem>
      <ElFormItem
        label="Quantité physique"
        required
      >
        <ElInputNumber
          v-model="saisieForm.quantite_physique"
          :min="0"
          :step="1"
          controls-position="right"
          style="width: 100%"
        />
      </ElFormItem>
      <ElFormItem label="Écart (aperçu)">
        <ElTag
          :type="ecartPreview === 0 ? 'info' : ecartPreview < 0 ? 'danger' : 'success'"
          round
        >
          {{ ecartPreview > 0 ? '+' : '' }}{{ ecartPreview }}
        </ElTag>
      </ElFormItem>
      <ElFormItem label="Note">
        <ElInput
          v-model="saisieForm.note"
          type="textarea"
          :rows="2"
          maxlength="500"
          show-word-limit
        />
      </ElFormItem>
    </ElForm>

    <template #footer>
      <div class="dialog-footer">
        <ElButton
          :disabled="savingSaisie"
          @click="dialogSaisie = false"
          >Annuler</ElButton
        >
        <ElButton
          type="primary"
          :loading="savingSaisie"
          @click="envoyerSaisie"
        >
          Enregistrer
        </ElButton>
      </div>
    </template>
  </ElDialog>

  <!-- DIALOG ANNULATION -->
  <ElDialog
    v-model="dialogAnnuler"
    title="Annuler l'inventaire"
    width="480px"
    :close-on-click-modal="!savingAnnuler"
  >
    <ElForm label-position="top">
      <ElFormItem
        label="Motif d'annulation"
        required
      >
        <ElInput
          v-model="annulerForm.motif"
          type="textarea"
          :rows="3"
          maxlength="500"
          show-word-limit
          placeholder="Au moins 5 caractères"
        />
      </ElFormItem>
    </ElForm>

    <template #footer>
      <div class="dialog-footer">
        <ElButton
          :disabled="savingAnnuler"
          @click="dialogAnnuler = false"
          >Annuler</ElButton
        >
        <ElButton
          type="danger"
          :loading="savingAnnuler"
          @click="envoyerAnnuler"
        >
          Confirmer l'annulation
        </ElButton>
      </div>
    </template>
  </ElDialog>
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
.page-header__left,
.page-header__actions {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.page-title {
  margin: 0;
  font-size: 22px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.cards-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 16px;
  margin-bottom: 16px;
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

.stats {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}
.stat {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 10px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
}
.stat--full {
  grid-column: 1 / -1;
}
.stat__label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}
.stat__value {
  font-size: 18px;
  font-weight: 700;
  color: var(--el-text-color-primary);
}
.stat__value--danger {
  color: var(--el-color-danger);
}
.stat__value--success {
  color: var(--el-color-success);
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
.text-danger {
  color: var(--el-color-danger);
  font-weight: 600;
}
.text-success {
  color: var(--el-color-success);
  font-weight: 600;
}
.text-muted {
  color: var(--el-text-color-disabled);
}

.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

@media (max-width: 900px) {
  .cards-grid {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 767px) {
  .page-title {
    font-size: 18px;
  }
  .page-header {
    flex-direction: column;
    align-items: stretch;
  }
  .page-header__actions > * {
    flex: 1;
  }
  .stats {
    grid-template-columns: 1fr;
  }
}
</style>
