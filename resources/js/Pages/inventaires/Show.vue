<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue'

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

const peutDemarrer = computed(() => props.inventaire.statut === 'brouillon')
const peutSaisir = computed(() => props.inventaire.statut === 'en_cours')
const peutValider = computed(() => props.inventaire.statut === 'en_cours')
const peutAnnuler = computed(() => ['brouillon', 'en_cours'].includes(props.inventaire.statut))

/* ==============================================================
   ÉDITION INLINE
   ============================================================== */
const saisie = reactive({})

const initialiserSaisie = () => {
  Object.keys(saisie).forEach((k) => delete saisie[k])
  props.inventaire.lignes.forEach((l) => {
    saisie[l.id] = {
      quantite_physique: l.quantite_physique !== null && l.quantite_physique !== undefined ? Number(l.quantite_physique) : Number(l.quantite_theorique || 0),
      note: l.note || '',
      initial: l.quantite_physique ?? null,
      initialNote: l.note || ''
    }
  })
}

watch(() => props.inventaire.id, initialiserSaisie, { immediate: true })

const ligneModifiee = (ligne) => {
  const s = saisie[ligne.id]
  if (!s) return false
  if (s.initial === null) return true
  return Number(s.quantite_physique) !== Number(s.initial) || (s.note || '') !== (s.initialNote || '')
}

const ecartPreview = (ligne) => {
  const s = saisie[ligne.id]
  if (!s) return 0
  return Number(s.quantite_physique || 0) - Number(ligne.quantite_theorique || 0)
}

/* ==============================================================
   FILTRES LOCAUX
   ============================================================== */
const filtre = ref('')
const seulementNonSaisies = ref(false)
const seulementAvecEcart = ref(false)

const lignesFiltrees = computed(() => {
  const q = filtre.value.trim().toLowerCase()
  return props.inventaire.lignes.filter((l) => {
    if (q) {
      const nom = (l.produit?.nom || '').toLowerCase()
      const code = (l.produit?.code_barre || '').toLowerCase()
      if (!nom.includes(q) && !code.includes(q)) return false
    }
    if (seulementNonSaisies.value) {
      const s = saisie[l.id]
      if (s && s.initial !== null) return false
    }
    if (seulementAvecEcart.value) {
      if (ecartPreview(l) === 0) return false
    }
    return true
  })
})

const resetFiltres = () => {
  filtre.value = ''
  seulementNonSaisies.value = false
  seulementAvecEcart.value = false
}

const nbAffichees = computed(() => lignesFiltrees.value.length)
const nbTotal = computed(() => props.inventaire.lignes.length)

/* ==============================================================
   LIGNES MODIFIÉES + STATS LIVE
   ============================================================== */
const lignesModifiees = computed(() => props.inventaire.lignes.filter((l) => ligneModifiee(l)))
const nbLignesModifiees = computed(() => lignesModifiees.value.length)

const statsLive = computed(() => {
  let manques = 0
  let surplus = 0
  let valeurEcart = 0
  props.inventaire.lignes.forEach((l) => {
    const e = ecartPreview(l)
    if (e < 0) manques++
    if (e > 0) surplus++
    valeurEcart += e * Number(l.prix_unitaire || 0)
  })
  return { manques, surplus, valeurEcart }
})

/* ==============================================================
   NAVIGATION CLAVIER
   ==============================================================
   - Enter / ↓ : ligne suivante
   - ↑ : ligne précédente
   - Shift + Enter : ligne précédente
   On garde une ref sur les inputs via une fonction de focus
   indexée sur l'ORDRE AFFICHÉ (lignesFiltrees).
   ============================================================== */
const inputRefs = ref([]) // rempli par :ref sur chaque ElInputNumber

const focusLigne = async (index) => {
  if (index < 0 || index >= lignesFiltrees.value.length) return
  await nextTick()
  const el = inputRefs.value[index]
  // ElInputNumber expose .focus() (proxy vers l'input interne)
  el?.focus?.()
  // Sélectionne le texte pour frappe rapide
  const innerInput = el?.$el?.querySelector?.('input')
  innerInput?.select?.()
  // Scroll dans la vue
  el?.$el?.scrollIntoView?.({ block: 'center', behavior: 'smooth' })
}

const onKeydownPhysique = (event, index) => {
  if (event.key === 'Enter') {
    event.preventDefault()
    focusLigne(event.shiftKey ? index - 1 : index + 1)
  } else if (event.key === 'ArrowDown') {
    event.preventDefault()
    focusLigne(index + 1)
  } else if (event.key === 'ArrowUp') {
    event.preventDefault()
    focusLigne(index - 1)
  }
}

// Reset la liste de refs quand les filtres changent
watch(lignesFiltrees, () => {
  inputRefs.value = []
})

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
      preserveState: false,
      only: ['inventaire'],
      onStart: () => (processing.value = true),
      onSuccess: () => ElMessage.success('Inventaire démarré.'),
      onError: (errors) => ElMessage.error(Object.values(errors || {})[0] || 'Erreur.'),
      onFinish: () => (processing.value = false)
    }
  )
}

const validerInventaire = async () => {
  if (nbLignesModifiees.value > 0) {
    try {
      await ElMessageBox.confirm(
        `Il reste ${nbLignesModifiees.value} ligne(s) non enregistrée(s).\n\n` + `Voulez-vous les enregistrer avant de valider ?`,
        'Modifications en attente',
        {
          confirmButtonText: 'Enregistrer puis valider',
          cancelButtonText: 'Annuler',
          type: 'warning'
        }
      )
      const ok = await enregistrerModifications({ silent: true })
      if (!ok) return
    } catch {
      return
    }
  }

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

/* ==============================================================
   ENREGISTREMENT EN LOT (1 seul POST)
   ============================================================== */
const savingSaisie = ref(false)

const enregistrerModifications = async ({ silent = false } = {}) => {
  const modifiees = lignesModifiees.value
  if (!modifiees.length) {
    if (!silent) ElMessage.info('Aucune modification à enregistrer.')
    return true
  }

  const payload = {
    lignes: modifiees.map((l) => ({
      ligne_id: l.id,
      quantite_physique: Number(saisie[l.id].quantite_physique),
      note: saisie[l.id].note || null
    }))
  }

  return new Promise((resolve) => {
    savingSaisie.value = true
    router.post(route('inventaires.lignes.saisir-lot', props.inventaire.id), payload, {
      preserveScroll: true,
      preserveState: true,
      only: ['inventaire'],
      onSuccess: () => {
        if (!silent) ElMessage.success(`${modifiees.length} ligne(s) enregistrée(s).`)
        // Rafraîchit l'état "initial" pour que les lignes ne soient plus
        // marquées "modifiées" après enregistrement
        initialiserSaisie()
        resolve(true)
      },
      onError: (errors) => {
        ElMessage.error(Object.values(errors || {})[0] || 'Erreur lors de l’enregistrement.')
        resolve(false)
      },
      onFinish: () => {
        savingSaisie.value = false
      }
    })
  })
}

const annulerModifications = async () => {
  if (!nbLignesModifiees.value) return
  try {
    await ElMessageBox.confirm(`Annuler les ${nbLignesModifiees.value} modification(s) non enregistrée(s) ?`, 'Annuler les modifications', {
      confirmButtonText: 'Oui, annuler',
      cancelButtonText: 'Non',
      type: 'warning'
    })
  } catch {
    return
  }
  initialiserSaisie()
}

/* ==============================================================
   ANNULATION INVENTAIRE
   ============================================================== */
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
   AVERTISSEMENT SI ON QUITTE
   ============================================================== */
const beforeUnload = (e) => {
  if (nbLignesModifiees.value > 0) {
    e.preventDefault()
    e.returnValue = ''
  }
}
window.addEventListener('beforeunload', beforeUnload)
onBeforeUnmount(() => window.removeEventListener('beforeunload', beforeUnload))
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

  <!-- BANNIÈRE MODE ÉDITION -->
  <ElAlert
    v-if="peutSaisir"
    type="info"
    :closable="false"
    show-icon
    style="margin-bottom: 16px"
  >
    <strong>Mode saisie activé.</strong>
    Modifiez les quantités physiques directement dans le tableau.
    <kbd>Enter</kbd> / <kbd>↓</kbd> → ligne suivante · <kbd>↑</kbd> → ligne précédente. Les modifications sont envoyées <strong>en une seule fois</strong>.
  </ElAlert>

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
          <span>Statistiques {{ peutSaisir ? '(live)' : '' }}</span>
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
            :class="{
              'stat__value--danger': (peutSaisir ? statsLive.manques + statsLive.surplus : inventaire.nb_ecarts) > 0
            }"
          >
            {{ peutSaisir ? statsLive.manques + statsLive.surplus : inventaire.nb_ecarts }}
          </span>
        </div>
        <div class="stat">
          <span class="stat__label">Manques</span>
          <span class="stat__value stat__value--danger">
            {{ peutSaisir ? statsLive.manques : 0 }}
          </span>
        </div>
        <div class="stat">
          <span class="stat__label">Surplus</span>
          <span class="stat__value stat__value--success">
            {{ peutSaisir ? statsLive.surplus : 0 }}
          </span>
        </div>
        <div class="stat stat--full">
          <span class="stat__label">Valeur écart</span>
          <span
            class="stat__value"
            :class="{
              'stat__value--danger': Number(peutSaisir ? statsLive.valeurEcart : inventaire.valeur_ecart) < 0,
              'stat__value--success': Number(peutSaisir ? statsLive.valeurEcart : inventaire.valeur_ecart) > 0
            }"
          >
            {{ formatPrice(peutSaisir ? statsLive.valeurEcart : inventaire.valeur_ecart) }}
          </span>
        </div>
      </div>
    </ElCard>
  </div>

  <!-- TABLEAU -->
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
          {{ nbAffichees }} / {{ nbTotal }}
        </ElTag>
        <ElTag
          v-if="peutSaisir"
          type="warning"
          effect="plain"
          round
          size="small"
        >
          Édition active
        </ElTag>
      </div>
    </template>

    <!-- BARRE DE FILTRES LOCAUX -->
    <div class="filters">
      <ElInput
        v-model="filtre"
        placeholder="Filtrer par produit ou code-barre..."
        clearable
        class="filter-search"
      >
        <template #prefix>
          <AppIcon icon="ri:search-line" />
        </template>
      </ElInput>

      <ElCheckbox
        v-if="peutSaisir"
        v-model="seulementNonSaisies"
      >
        Uniquement non saisies
      </ElCheckbox>

      <ElCheckbox v-model="seulementAvecEcart"> Uniquement avec écart </ElCheckbox>

      <ElButton
        v-if="filtre || seulementNonSaisies || seulementAvecEcart"
        text
        @click="resetFiltres"
      >
        Réinitialiser
      </ElButton>
    </div>

    <ElTable
      :data="lignesFiltrees"
      stripe
      :row-class-name="({ row }) => (peutSaisir && ligneModifiee(row) ? 'row-modified' : '')"
      header-cell-class-name="table-header"
      max-height="60vh"
    >
      <template #empty>
        <ElEmpty
          :description="nbTotal === 0 ? 'Aucune ligne' : 'Aucune ligne ne correspond aux filtres'"
          :image-size="80"
        />
      </template>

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
        label="Physique"
        width="160"
        align="center"
      >
        <template #default="{ row, $index }">
          <ElInputNumber
            v-if="peutSaisir"
            :ref="(el) => (inputRefs[$index] = el)"
            v-model="saisie[row.id].quantite_physique"
            :min="0"
            :step="1"
            size="small"
            controls-position="right"
            style="width: 100%"
            class="physique-input"
            @keydown="(e) => onKeydownPhysique(e, $index)"
          />
          <template v-else>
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
        </template>
      </ElTableColumn>

      <ElTableColumn
        label="Écart"
        width="110"
        align="center"
      >
        <template #default="{ row }">
          <template v-if="peutSaisir">
            <ElTag
              :type="ecartPreview(row) === 0 ? 'info' : ecartPreview(row) < 0 ? 'danger' : 'success'"
              effect="light"
              round
              size="small"
            >
              {{ ecartPreview(row) > 0 ? '+' : '' }}{{ ecartPreview(row) }}
            </ElTag>
          </template>
          <template v-else>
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
        min-width="160"
      >
        <template #default="{ row }">
          <ElInput
            v-if="peutSaisir"
            v-model="saisie[row.id].note"
            size="small"
            placeholder="Note (optionnel)"
            maxlength="500"
          />
          <template v-else>
            {{ row.note || '-' }}
          </template>
        </template>
      </ElTableColumn>

      <ElTableColumn
        v-if="peutSaisir"
        label="État"
        width="110"
        align="center"
        fixed="right"
      >
        <template #default="{ row }">
          <ElTag
            v-if="saisie[row.id].initial === null"
            type="warning"
            effect="plain"
            round
            size="small"
          >
            À saisir
          </ElTag>
          <ElTag
            v-else-if="ligneModifiee(row)"
            type="primary"
            effect="plain"
            round
            size="small"
          >
            Modifiée
          </ElTag>
          <ElTag
            v-else
            type="info"
            effect="plain"
            round
            size="small"
            >Inchangée</ElTag
          >
        </template>
      </ElTableColumn>
    </ElTable>

    <!-- ESPACE POUR LA BARRE STICKY -->
    <div
      v-if="peutSaisir"
      style="height: 70px"
    />
  </ElCard>

  <!-- ==========================================================
       BARRE STICKY EN BAS (uniquement si modifs)
       ========================================================== -->
  <Transition name="slide-up">
    <div
      v-if="peutSaisir && nbLignesModifiees > 0"
      class="sticky-bar"
    >
      <div class="sticky-bar__info">
        <AppIcon icon="ri:edit-line" />
        <span>
          <strong>{{ nbLignesModifiees }}</strong>
          ligne(s) en attente d'enregistrement
        </span>
      </div>
      <div class="sticky-bar__actions">
        <ElButton
          :disabled="savingSaisie"
          @click="annulerModifications"
        >
          Annuler
        </ElButton>
        <ElButton
          type="primary"
          :loading="savingSaisie"
          @click="enregistrerModifications()"
        >
          <AppIcon
            icon="ri:save-line"
            style="margin-right: 4px"
          />
          Enregistrer tout
        </ElButton>
      </div>
    </div>
  </Transition>

  <!-- DIALOG ANNULATION INVENTAIRE -->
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

/* STATS */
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

/* FILTRES LOCAUX */
.filters {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}
.filters .filter-search {
  width: 280px;
}

/* TABLE */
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

:deep(.row-modified) {
  background-color: var(--el-color-warning-light-9) !important;
}

/* CHAMP PHYSIQUE : focus plus visible */
.physique-input :deep(.el-input__wrapper.is-focus) {
  box-shadow: 0 0 0 2px var(--el-color-primary-light-5) inset !important;
}

/* BARRE STICKY */
.sticky-bar {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 100;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px 20px;
  background: var(--el-bg-color-overlay);
  border-top: 1px solid var(--el-border-color);
  box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.08);
  backdrop-filter: blur(8px);
}
.sticky-bar__info {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--el-text-color-regular);
}
.sticky-bar__info strong {
  color: var(--el-color-warning);
}
.sticky-bar__actions {
  display: flex;
  gap: 8px;
}

/* TRANSITION */
.slide-up-enter-active,
.slide-up-leave-active {
  transition:
    transform 0.2s ease,
    opacity 0.2s ease;
}
.slide-up-enter-from,
.slide-up-leave-to {
  transform: translateY(100%);
  opacity: 0;
}

.dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

kbd {
  display: inline-block;
  padding: 1px 6px;
  font-family: monospace;
  font-size: 12px;
  background: var(--el-fill-color-light);
  border: 1px solid var(--el-border-color);
  border-radius: 4px;
}

/* RESPONSIVE */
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
  .filters .filter-search {
    width: 100%;
  }
  .sticky-bar {
    flex-direction: column;
    align-items: stretch;
  }
  .sticky-bar__actions > * {
    flex: 1;
  }
}
</style>
