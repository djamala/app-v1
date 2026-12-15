<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { computed, watch } from 'vue'

const props = defineProps({
  mode: { type: String, default: 'libre' },
  receptionSource: { type: Object, default: null },
  receptionsNonFacturees: { type: Array, default: () => [] },
  fournisseurs: { type: Array, default: () => [] }
})

const TAUX_TVA_DEFAUT = 18

const estDepuisReception = computed(() => props.mode === 'depuis_reception')

/* ============================================================
   FOURNISSEURS — options
   ============================================================ */
const fournisseursOptions = computed(() => {
  const map = new Map()
  const ajouter = (f) => f?.id != null && !map.has(f.id) && map.set(f.id, { id: f.id, nom: f.nom })

  props.fournisseurs.forEach(ajouter)
  ajouter(props.receptionSource?.fournisseur)
  props.receptionsNonFacturees.forEach((g) => ajouter(g.fournisseur))

  return [...map.values()].sort((a, b) => a.nom.localeCompare(b.nom, 'fr'))
})

/* ============================================================
   FORMULAIRE
   ============================================================ */
const form = useForm({
  numero_facture: '',
  fournisseur_id: props.receptionSource?.fournisseur?.id ?? null,
  commande_fournisseur_id: props.receptionSource?.commande_id ?? props.receptionSource?.commande?.id ?? null,
  date_facture: new Date().toISOString().slice(0, 10),
  date_echeance: '',
  montant_ht: Number(props.receptionSource?.montant_total ?? 0),
  montant_tva: 0,
  note: '',
  reception_ids: props.receptionSource ? [props.receptionSource.id] : []
})

/* ============================================================
   FORMATAGE
   ============================================================ */
const formatPrice = (value) =>
  new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'XOF',
    maximumFractionDigits: 0
  }).format(Number(value || 0))

const formatDate = (value) => {
  if (!value) return '—'
  const d = new Date(value)
  return Number.isNaN(d.getTime()) ? value : d.toLocaleDateString('fr-FR')
}

/* ============================================================
   MONTANTS
   ============================================================ */
const montantTtc = computed(() => Number(form.montant_ht || 0) + Number(form.montant_tva || 0))

const tauxEffectif = computed(() => {
  const ht = Number(form.montant_ht || 0)
  return ht > 0 ? ((Number(form.montant_tva || 0) / ht) * 100).toFixed(1) : '0.0'
})

const appliquerTva = (taux = TAUX_TVA_DEFAUT) => {
  form.montant_tva = Math.round(Number(form.montant_ht || 0) * taux) / 100
}

/* ============================================================
   ÉCHÉANCE
   ============================================================ */
const echeanceInvalide = computed(() => !!form.date_echeance && !!form.date_facture && form.date_echeance < form.date_facture)

const definirEcheance = (jours) => {
  const base = form.date_facture ? new Date(form.date_facture) : new Date()
  base.setDate(base.getDate() + jours)
  form.date_echeance = base.toISOString().slice(0, 10)
}

const dateEcheanceDesactivee = (date) => {
  if (!form.date_facture) return false
  const min = new Date(form.date_facture)
  min.setHours(0, 0, 0, 0)
  return date.getTime() < min.getTime()
}

/* ============================================================
   RÉCEPTIONS
   ============================================================ */
const groupesAffiches = computed(() => {
  if (!form.fournisseur_id) return props.receptionsNonFacturees
  return props.receptionsNonFacturees.filter((g) => g.fournisseur.id === form.fournisseur_id)
})

const receptionsSelectionnees = computed(() => props.receptionsNonFacturees.flatMap((g) => g.receptions).filter((r) => form.reception_ids.includes(r.id)))

const totalReceptions = computed(() => receptionsSelectionnees.value.reduce((sum, r) => sum + Number(r.montant || 0), 0))

const ecartReceptions = computed(() => {
  if (!receptionsSelectionnees.value.length) return 0
  return Number(form.montant_ht || 0) - totalReceptions.value
})

const appliquerTotalReceptions = () => {
  form.montant_ht = totalReceptions.value
}

/* ============================================================
   COMMANDES DISPONIBLES (mode libre)
   ============================================================ */
const commandesDisponibles = computed(() => {
  if (!form.fournisseur_id) return []
  const groupe = props.receptionsNonFacturees.find((g) => g.fournisseur.id === form.fournisseur_id)
  if (!groupe) return []

  const map = new Map()
  groupe.receptions.forEach((r) => {
    if (r.commande_id && !map.has(r.commande_id)) {
      map.set(r.commande_id, {
        id: r.commande_id,
        numero_commande: r.commande_numero ?? `CMD-${r.commande_id}`,
        total: r.commande_total ?? 0
      })
    }
  })
  return [...map.values()]
})

/* ============================================================
   WATCH — sélection de réceptions
   ============================================================ */
watch(
  () => form.reception_ids,
  (ids) => {
    if (estDepuisReception.value || !ids.length) return

    // 1. Si aucun fournisseur choisi, le déduire du groupe
    if (!form.fournisseur_id) {
      const groupe = props.receptionsNonFacturees.find((g) => g.receptions.some((r) => ids.includes(r.id)))
      if (groupe) form.fournisseur_id = groupe.fournisseur.id
    }

    // 2. Si une seule réception sélectionnée, déduire sa commande
    if (ids.length === 1 && !form.commande_fournisseur_id) {
      const reception = props.receptionsNonFacturees.flatMap((g) => g.receptions).find((r) => r.id === ids[0])
      if (reception?.commande_id) {
        form.commande_fournisseur_id = reception.commande_id
      }
    }

    // 3. Si plusieurs réceptions de commandes différentes, effacer
    if (ids.length > 1) {
      const commandes = new Set(
        props.receptionsNonFacturees
          .flatMap((g) => g.receptions)
          .filter((r) => ids.includes(r.id))
          .map((r) => r.commande_id)
          .filter(Boolean)
      )
      form.commande_fournisseur_id = commandes.size === 1 ? [...commandes][0] : null
    }
  }
)

/* ============================================================
   WATCH — changement de fournisseur
   ============================================================ */
watch(
  () => form.fournisseur_id,
  (id) => {
    if (estDepuisReception.value) return

    // Retirer les réceptions des autres fournisseurs
    const autorisees = props.receptionsNonFacturees.find((g) => g.fournisseur.id === id)?.receptions.map((r) => r.id) ?? []
    form.reception_ids = form.reception_ids.filter((rid) => autorisees.includes(rid))

    // Réinitialiser la commande liée si elle n'appartient plus au fournisseur
    const commandesDuFournisseur = new Set(
      props.receptionsNonFacturees
        .find((g) => g.fournisseur.id === id)
        ?.receptions.map((r) => r.commande_id)
        .filter(Boolean) ?? []
    )
    if (form.commande_fournisseur_id && !commandesDuFournisseur.has(form.commande_fournisseur_id)) {
      form.commande_fournisseur_id = null
    }
  }
)

/* ============================================================
   SOUMISSION
   ============================================================ */
const peutSoumettre = computed(() => !!form.numero_facture.trim() && !!form.fournisseur_id && !!form.date_facture && Number(form.montant_ht) > 0 && !echeanceInvalide.value)

const soumettre = () => {
  if (!peutSoumettre.value) {
    ElMessage.warning('Veuillez compléter les champs obligatoires.')
    return
  }
  form.post(route('factures-fournisseurs.store'), {
    preserveScroll: true,
    onSuccess: () => ElMessage.success('Facture enregistrée.'),
    onError: (errors) => {
      ElMessage.error(Object.values(errors || {}).flat()[0] || "Erreur lors de l'enregistrement.")
    }
  })
}

const annuler = () => {
  if (props.receptionSource?.id) {
    router.visit(route('receptions.show', props.receptionSource.id))
  } else {
    router.visit(route('factures-fournisseurs.index'))
  }
}
</script>

<template layout="AuthenticatedLayout">
  <Head title="Nouvelle facture fournisseur" />

  <div class="page-header">
    <div class="page-header__left">
      <ElButton
        text
        @click="annuler"
      >
        <AppIcon
          icon="ri:arrow-left-line"
          style="margin-right: 4px"
        />
        Retour
      </ElButton>
    </div>
    <div class="page-header__titles">
      <h1 class="page-title">Nouvelle facture fournisseur</h1>
      <p class="page-subtitle">Saisissez les informations figurant sur la facture reçue du fournisseur.</p>
    </div>
  </div>

  <!-- Bandeau contextuel si depuis une réception -->
  <ElAlert
    v-if="estDepuisReception && receptionSource"
    type="info"
    :closable="false"
    show-icon
    class="context-alert"
  >
    <template #title> Facture générée depuis la réception #{{ receptionSource.numero_reception }} </template>
    <template #default>
      <p class="context-alert__text">
        Fournisseur : <strong>{{ receptionSource.fournisseur?.nom }}</strong> · Commande : <strong>#{{ receptionSource.commande?.numero_commande }}</strong>
        · Montant HT :
        <strong>{{ formatPrice(receptionSource.montant_total) }}</strong>
      </p>
    </template>
  </ElAlert>

  <ElForm
    label-position="top"
    class="facture-form"
    @submit.prevent="soumettre"
  >
    <div class="layout">
      <!-- ===== Colonne principale ===== -->
      <div class="layout__main">
        <!-- Identification -->
        <ElCard
          shadow="never"
          class="section-card"
        >
          <template #header>
            <div class="card-title">
              <AppIcon icon="ri:file-text-line" />
              <span>Identification</span>
            </div>
          </template>

          <div class="form-grid">
            <ElFormItem
              label="N° de facture (fournisseur)"
              required
              :error="form.errors.numero_facture"
            >
              <ElInput
                v-model="form.numero_facture"
                placeholder="Ex. F2026-042"
                maxlength="100"
                clearable
              />
            </ElFormItem>

            <ElFormItem
              label="Fournisseur"
              required
              :error="form.errors.fournisseur_id"
            >
              <ElSelect
                v-model="form.fournisseur_id"
                placeholder="Sélectionner un fournisseur"
                :disabled="estDepuisReception"
                filterable
                style="width: 100%"
              >
                <ElOption
                  v-for="f in fournisseursOptions"
                  :key="f.id"
                  :label="f.nom"
                  :value="f.id"
                />
              </ElSelect>
            </ElFormItem>

            <ElFormItem
              label="Date de facture"
              required
              :error="form.errors.date_facture"
            >
              <ElDatePicker
                v-model="form.date_facture"
                type="date"
                format="DD/MM/YYYY"
                value-format="YYYY-MM-DD"
                :clearable="false"
                style="width: 100%"
              />
            </ElFormItem>

            <ElFormItem
              label="Date d'échéance"
              :error="form.errors.date_echeance || (echeanceInvalide ? 'L\'échéance ne peut pas précéder la date de facture.' : '')"
            >
              <ElDatePicker
                v-model="form.date_echeance"
                type="date"
                format="DD/MM/YYYY"
                value-format="YYYY-MM-DD"
                :disabled-date="dateEcheanceDesactivee"
                style="width: 100%"
              />
              <div class="quick-actions">
                <span class="quick-actions__label">Raccourcis :</span>
                <ElButton
                  size="small"
                  text
                  type="primary"
                  @click="definirEcheance(0)"
                >
                  Comptant
                </ElButton>
                <ElButton
                  size="small"
                  text
                  type="primary"
                  @click="definirEcheance(30)"
                >
                  30 jours
                </ElButton>
                <ElButton
                  size="small"
                  text
                  type="primary"
                  @click="definirEcheance(60)"
                >
                  60 jours
                </ElButton>
              </div>
            </ElFormItem>

            <!-- Commande liée (mode libre uniquement) -->
            <ElFormItem
              v-if="!estDepuisReception"
              label="Commande liée (facultatif)"
              :error="form.errors.commande_fournisseur_id"
            >
              <ElSelect
                v-model="form.commande_fournisseur_id"
                placeholder="Aucune commande"
                clearable
                filterable
                :disabled="!form.fournisseur_id"
                style="width: 100%"
              >
                <ElOption
                  v-for="cmd in commandesDisponibles"
                  :key="cmd.id"
                  :label="`#${cmd.numero_commande} — ${formatPrice(cmd.total)}`"
                  :value="cmd.id"
                />
              </ElSelect>
            </ElFormItem>
          </div>
        </ElCard>

        <!-- Réceptions (mode libre) -->
        <ElCard
          v-if="!estDepuisReception"
          shadow="never"
          class="section-card"
        >
          <template #header>
            <div class="card-title card-title--spread">
              <div class="card-title__left">
                <AppIcon icon="ri:inbox-archive-line" />
                <span>Réceptions rattachées</span>
              </div>
              <ElTag
                v-if="form.reception_ids.length"
                type="primary"
                effect="light"
                round
              >
                {{ form.reception_ids.length }} sélectionnée(s)
              </ElTag>
            </div>
          </template>

          <ElEmpty
            v-if="!groupesAffiches.length"
            description="Aucune réception non facturée"
            :image-size="60"
          />

          <div
            v-else
            class="receptions-selector"
          >
            <div
              v-for="group in groupesAffiches"
              :key="group.fournisseur.id"
              class="receptions-group"
            >
              <div class="receptions-group__title">
                <AppIcon icon="ri:building-line" />
                {{ group.fournisseur.nom }}
              </div>

              <ElCheckboxGroup
                v-model="form.reception_ids"
                class="receptions-group__list"
              >
                <ElCheckbox
                  v-for="r in group.receptions"
                  :key="r.id"
                  :value="r.id"
                  class="reception-item"
                  border
                >
                  <span class="reception-item__content">
                    <span class="reception-item__num">#{{ r.numero_reception }}</span>
                    <span class="reception-item__date">
                      {{ formatDate(r.date_reception) }}
                    </span>
                    <span class="reception-item__amount">
                      {{ formatPrice(r.montant) }}
                    </span>
                  </span>
                </ElCheckbox>
              </ElCheckboxGroup>
            </div>
          </div>

          <!-- Rapprochement -->
          <ElAlert
            v-if="receptionsSelectionnees.length && ecartReceptions !== 0"
            type="warning"
            :closable="false"
            show-icon
            class="reconcile-alert"
          >
            <template #title>
              Écart de {{ formatPrice(Math.abs(ecartReceptions)) }} {{ ecartReceptions > 0 ? 'au-dessus' : 'en dessous' }} du total des réceptions ({{
                formatPrice(totalReceptions)
              }})
            </template>
            <ElButton
              size="small"
              type="warning"
              plain
              @click="appliquerTotalReceptions"
            >
              Utiliser le total des réceptions
            </ElButton>
          </ElAlert>
        </ElCard>

        <!-- Note -->
        <ElCard
          shadow="never"
          class="section-card"
        >
          <template #header>
            <div class="card-title">
              <AppIcon icon="ri:sticky-note-line" />
              <span>Note interne</span>
            </div>
          </template>

          <ElFormItem
            :error="form.errors.note"
            class="no-margin"
          >
            <ElInput
              v-model="form.note"
              type="textarea"
              :rows="3"
              maxlength="2000"
              show-word-limit
              placeholder="Informations complémentaires (facultatif)"
            />
          </ElFormItem>
        </ElCard>
      </div>

      <!-- ===== Colonne latérale : montants ===== -->
      <aside class="layout__side">
        <ElCard
          shadow="never"
          class="section-card summary-card"
        >
          <template #header>
            <div class="card-title">
              <AppIcon icon="ri:calculator-line" />
              <span>Montants</span>
            </div>
          </template>

          <ElFormItem
            label="Montant HT"
            required
            :error="form.errors.montant_ht"
          >
            <ElInputNumber
              v-model="form.montant_ht"
              :min="0"
              :precision="2"
              :step="100"
              controls-position="right"
              style="width: 100%"
            />
          </ElFormItem>

          <ElFormItem
            label="Montant TVA"
            :error="form.errors.montant_tva"
          >
            <ElInputNumber
              v-model="form.montant_tva"
              :min="0"
              :precision="2"
              :step="100"
              controls-position="right"
              style="width: 100%"
            />
            <div class="quick-actions">
              <ElButton
                size="small"
                text
                type="primary"
                @click="appliquerTva(TAUX_TVA_DEFAUT)"
              >
                Calculer à {{ TAUX_TVA_DEFAUT }} %
              </ElButton>
              <ElButton
                size="small"
                text
                @click="form.montant_tva = 0"
              >
                Exonéré
              </ElButton>
            </div>
          </ElFormItem>

          <ElDivider />

          <dl class="summary-lines">
            <div class="summary-lines__row">
              <dt>Total HT</dt>
              <dd>{{ formatPrice(form.montant_ht) }}</dd>
            </div>
            <div class="summary-lines__row">
              <dt>TVA ({{ tauxEffectif }} %)</dt>
              <dd>{{ formatPrice(form.montant_tva) }}</dd>
            </div>
            <div class="summary-lines__row summary-lines__row--total">
              <dt>Total TTC</dt>
              <dd class="ttc-value">{{ formatPrice(montantTtc) }}</dd>
            </div>
          </dl>

          <div class="form-actions">
            <ElButton
              type="primary"
              size="large"
              native-type="submit"
              :loading="form.processing"
              :disabled="!peutSoumettre"
              style="width: 100%"
            >
              <AppIcon
                icon="ri:save-line"
                style="margin-right: 6px"
              />
              Enregistrer la facture
            </ElButton>
            <ElButton
              size="large"
              style="width: 100%; margin-left: 0"
              :disabled="form.processing"
              @click="annuler"
            >
              Annuler
            </ElButton>
          </div>
        </ElCard>
      </aside>
    </div>
  </ElForm>
</template>

<style scoped>
/* ============================================================
   HEADER
   ============================================================ */
.page-header {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 16px;
}

.page-title {
  margin: 0;
  font-size: 22px;
  font-weight: 600;
}

.page-subtitle {
  margin: 0;
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

/* ============================================================
   CONTEXT ALERT
   ============================================================ */
.context-alert {
  margin-bottom: 16px;
}

.context-alert__text {
  margin: 4px 0 0;
  font-size: 13px;
}

/* ============================================================
   LAYOUT
   ============================================================ */
.layout {
  display: grid;
  grid-template-columns: 1fr 380px;
  gap: 16px;
  align-items: start;
}

@media (max-width: 1024px) {
  .layout {
    grid-template-columns: 1fr;
  }
}

/* ============================================================
   CARTES
   ============================================================ */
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

.card-title--spread {
  justify-content: space-between;
}

.card-title__left {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* ============================================================
   FORM GRID
   ============================================================ */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px 16px;
}

@media (max-width: 767px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}

/* ============================================================
   QUICK ACTIONS
   ============================================================ */
.quick-actions {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
  margin-top: 6px;
}

.quick-actions__label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

/* ============================================================
   RÉCEPTIONS
   ============================================================ */
.receptions-selector {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.receptions-group__title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
  margin-bottom: 8px;
  color: var(--el-text-color-primary);
  font-size: 13px;
}

.receptions-group__list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.reception-item {
  margin: 0 !important;
}

.reception-item__content {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
}

.reception-item__num {
  font-weight: 600;
  color: var(--el-color-primary);
}

.reception-item__date {
  color: var(--el-text-color-secondary);
}

.reception-item__amount {
  font-weight: 600;
  color: var(--el-color-success);
}

.reconcile-alert {
  margin-top: 12px;
}

/* ============================================================
   SUMMARY
   ============================================================ */
.summary-card {
  position: sticky;
  top: 16px;
}

.summary-lines {
  margin: 0;
  padding: 0;
}

.summary-lines__row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 6px 0;
  font-size: 14px;
}

.summary-lines__row dt {
  color: var(--el-text-color-secondary);
}

.summary-lines__row dd {
  margin: 0;
  font-weight: 500;
}

.summary-lines__row--total {
  border-top: 1px solid var(--el-border-color-lighter);
  padding-top: 12px;
  margin-top: 8px;
  font-size: 16px;
}

.ttc-value {
  font-size: 20px;
  font-weight: 700;
  color: var(--el-color-success);
}

/* ============================================================
   ACTIONS
   ============================================================ */
.form-actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: 16px;
}

.no-margin {
  margin-bottom: 0;
}
</style>
