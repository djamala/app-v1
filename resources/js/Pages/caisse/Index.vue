<script setup>
import { Delete, Search, ShoppingCart, Wallet } from '@element-plus/icons-vue'
import { Head, router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'

import { computed, onMounted, onUnmounted, ref, watch } from 'vue'

const props = defineProps({
  produits: { type: Array, default: () => [] },
  clients: { type: Array, default: () => [] },
  moyens: { type: Array, default: () => [] }
})

// ---------------------------------------------------------------
// État
// ---------------------------------------------------------------
const recherche = ref('')
const lignes = ref([])
const dialogPaiement = ref(false)
const dialogRecu = ref(false)
const recu = ref(null)
const zoneRecu = ref(null)
const enCours = ref(false)

const mode = ref('comptant')
const clientId = ref(null)
const montantPaye = ref(0) // montant remis par le client
const note = ref('')

const online = ref(navigator.onLine)
const now = ref(new Date().toLocaleString('fr-FR'))
const ventesEnAttente = ref(lireEnAttente())
const enAttenteSync = computed(() => ventesEnAttente.value.length)
let syncEnCours = false

let timer

// ---------------------------------------------------------------
// Cycle de vie
// ---------------------------------------------------------------
onMounted(() => {
  window.addEventListener('online', updateOnline)
  window.addEventListener('offline', updateOnline)
  timer = setInterval(() => (now.value = new Date().toLocaleString('fr-FR')), 1000)
  if (online.value) synchroniser()
})

onUnmounted(() => {
  window.removeEventListener('online', updateOnline)
  window.removeEventListener('offline', updateOnline)
  clearInterval(timer)
})

function updateOnline() {
  online.value = navigator.onLine
  if (online.value) synchroniser()
}

// ---------------------------------------------------------------
// Nombres et stock
// ---------------------------------------------------------------
// Laravel renvoie souvent les décimaux sous forme de texte ("500.00")
function nombre(v) {
  return Number(v) || 0
}

// Quantités vendues hors ligne, pas encore connues du serveur
const reserve = computed(() => {
  const r = {}
  for (const vente of ventesEnAttente.value) {
    for (const l of vente.lignes) r[l.produit_id] = (r[l.produit_id] || 0) + nombre(l.quantite)
  }
  return r
})

function stockDe(p) {
  return Math.max(0, nombre(p.quantite) - (reserve.value[p.id] || 0))
}

function stockBas(p) {
  return stockDe(p) <= nombre(p.seuil_alerte)
}

// ---------------------------------------------------------------
// Recherche
// ---------------------------------------------------------------
// Ignore les majuscules, les accents et les valeurs vides ; accepte les nombres
function normaliser(v) {
  return String(v ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()
}

const produitsAffiches = computed(() => {
  const t = normaliser(recherche.value)
  if (!t) return props.produits
  return props.produits.filter((p) => normaliser(p.nom).includes(t) || normaliser(p.code_barre).includes(t))
})

function validerRecherche() {
  const t = normaliser(recherche.value)
  if (!t) return
  const exact = props.produits.find((p) => normaliser(p.code_barre) === t)
  const produit = exact || (produitsAffiches.value.length === 1 ? produitsAffiches.value[0] : null)
  if (produit && ajouterProduit(produit)) recherche.value = ''
}

// ---------------------------------------------------------------
// Panier
// ---------------------------------------------------------------
const total = computed(() => lignes.value.reduce((s, l) => s + l.sous_total, 0))
const nombreArticles = computed(() => lignes.value.reduce((s, l) => s + l.quantite, 0))

function ajouterProduit(produit) {
  const existante = lignes.value.find((l) => l.produit_id === produit.id)
  const nouvelleQte = (existante?.quantite ?? 0) + 1

  if (nouvelleQte > stockDe(produit)) {
    ElMessage.error(`Stock insuffisant pour « ${produit.nom} »`)
    return false
  }

  if (existante) {
    existante.quantite = nouvelleQte
    recalculerLigne(existante)
  } else {
    const ligne = { produit_id: produit.id, produit, quantite: 1, type_prix: 'auto' }
    recalculerLigne(ligne)
    lignes.value.push(ligne)
  }
  return true
}

function recalculerLigne(ligne) {
  const p = ligne.produit
  const prixGros = nombre(p.prix_vente_gros)
  const seuil = nombre(p.seuil_gros)

  let type = ligne.type_prix
  // Sans seuil défini, le prix de gros n'est pas appliqué automatiquement
  if (type === 'auto') type = seuil > 0 && ligne.quantite >= seuil ? 'gros' : 'detail'
  if (prixGros <= 0) type = 'detail'

  ligne.type_prix_applique = type
  ligne.prix_unitaire = type === 'gros' ? prixGros : nombre(p.prix_vente_detail)
  ligne.sous_total = ligne.prix_unitaire * ligne.quantite
}

function changerQuantite(ligne, val) {
  if (!val) return // champ en cours de saisie : on ne supprime pas la ligne
  ligne.quantite = Math.min(val, stockDe(ligne.produit))
  recalculerLigne(ligne)
}

function basculerTypePrix(ligne) {
  if (nombre(ligne.produit.prix_vente_gros) <= 0) return
  ligne.type_prix = ligne.type_prix_applique === 'gros' ? 'detail' : 'gros'
  recalculerLigne(ligne)
}

function retirerLigne(index) {
  lignes.value.splice(index, 1)
}

function viderPanier() {
  lignes.value = []
}

// ---------------------------------------------------------------
// Encaissement
// ---------------------------------------------------------------
const montantEncaisse = computed(() => {
  if (mode.value === 'credit') return 0
  return Math.min(nombre(montantPaye.value), total.value)
})
const monnaie = computed(() => (mode.value === 'comptant' ? Math.max(0, nombre(montantPaye.value) - total.value) : 0))
const resteAPayer = computed(() => Math.max(0, total.value - montantEncaisse.value))

watch(mode, (m) => {
  montantPaye.value = m === 'comptant' ? total.value : 0
  if (m === 'comptant') clientId.value = null
})

// Billets proposés en un clic : montant exact, puis arrondis supérieurs
const montantsRapides = computed(() => {
  const arrondis = [500, 1000, 5000, 10000].map((b) => Math.ceil(total.value / b) * b)
  return [...new Set([total.value, ...arrondis])].slice(0, 4)
})

// function ouvrirPaiement() {
//   if (lignes.value.length === 0) return
//   mode.value = 'comptant'
//   clientId.value = null
//   montantPaye.value = total.value
//   note.value = ''
//   dialogPaiement.value = true
// }

function ouvrirPaiement() {
  if (lignes.value.length === 0) return
  mode.value = 'comptant'
  clientId.value = null
  montantPaye.value = total.value
  note.value = ''
  moyenId.value = props.moyens[0]?.id ?? null
  dialogPaiement.value = true
}

// crypto.randomUUID n'existe qu'en HTTPS ou sur localhost
function genererUuid() {
  if (crypto.randomUUID) return crypto.randomUUID()
  return '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (+c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (+c / 4)))).toString(16))
}

function validerVente() {
  if (enCours.value) return

  // Moyen de paiement requis seulement hors crédit
  if (mode.value !== 'credit' && !moyenId.value) {
    return ElMessage.warning('Sélectionnez un moyen de paiement.')
  }
  if (mode.value !== 'comptant' && !clientId.value) {
    return ElMessage.warning('Sélectionnez un client pour un paiement à crédit ou partiel.')
  }
  if (mode.value === 'comptant' && nombre(montantPaye.value) < total.value) {
    return ElMessage.warning('Le montant reçu est inférieur au total.')
  }
  if (mode.value === 'partiel' && (montantEncaisse.value <= 0 || montantEncaisse.value >= total.value)) {
    return ElMessage.warning('Un paiement partiel doit être entre 0 et le total.')
  }

  const payload = {
    uuid: genererUuid(),
    client_id: clientId.value,
    moyen_paiement_id: mode.value === 'credit' ? null : moyenId.value,
    mode_paiement: mode.value,
    montant_paye: montantEncaisse.value,
    note: note.value,
    lignes: lignes.value.map((l) => ({
      produit_id: l.produit_id,
      quantite: l.quantite,
      type_prix: l.type_prix_applique
    }))
  }

  // Copie complète pour le reçu, faite avant de vider le panier
  const ticket = {
    uuid: payload.uuid,
    date: new Date().toLocaleString('fr-FR'),
    lignes: lignes.value.map((l) => ({
      nom: l.produit.nom,
      quantite: l.quantite,
      prix_unitaire: l.prix_unitaire,
      sous_total: l.sous_total
    })),
    total: total.value,
    montant_paye: montantEncaisse.value,
    monnaie: monnaie.value,
    reste_a_payer: resteAPayer.value
  }

  if (!online.value) {
    ventesEnAttente.value.push(payload)
    ecrireEnAttente()
    ElMessage.success('Vente enregistrée hors ligne (sync en attente)')
    finaliserVente(ticket)
    return
  }

  enCours.value = true
  router.post(route('pos.ventes.store'), payload, {
    preserveScroll: true,
    onSuccess: (page) => {
      ElMessage.success('Vente enregistrée')
      finaliserVente({ ...ticket, numero_recu: page.props.vente?.numero_recu })
    },
    onError: (errors) => ElMessage.error(Object.values(errors)[0] || 'Erreur'),
    onFinish: () => (enCours.value = false)
  })
}

// const paiementValide = computed(() => {
//   if (!moyenId.value) return false
//   if (mode.value === 'comptant') return nombre(montantPaye.value) >= total.value
//   if (mode.value === 'partiel') return !!clientId.value && montantEncaisse.value > 0 && montantEncaisse.value < total.value
//   if (mode.value === 'credit') return !!clientId.value
//   return false
// })

const paiementValide = computed(() => {
  if (mode.value === 'comptant') {
    return !!moyenId.value && nombre(montantPaye.value) >= total.value
  }
  if (mode.value === 'partiel') {
    return !!moyenId.value && !!clientId.value && montantEncaisse.value > 0 && montantEncaisse.value < total.value
  }
  if (mode.value === 'credit') {
    return !!clientId.value // ← pas de moyen requis
  }
  return false
})

function finaliserVente(ticket) {
  dialogPaiement.value = false
  viderPanier()
  recherche.value = ''
  recu.value = ticket
  dialogRecu.value = true
}

const moyenId = ref(null)

// Sélection par défaut du premier moyen actif
watch(
  () => props.moyens,
  (list) => {
    if (!moyenId.value && list.length) moyenId.value = list[0].id
  },
  { immediate: true }
)

function imprimerRecu() {
  if (!recu.value) return

  const contenu = `
    <html>
      <head>
        <title>Reçu ${recu.value.numero_recu || recu.value.uuid?.slice(0, 8)}</title>
        <style>
          body { font-family: monospace; font-size: 12px; padding: 10px; width: 300px; }
          h3 { text-align: center; margin: 0 0 4px; }
          p { margin: 4px 0; }
          hr { border: none; border-top: 1px dashed #000; }
          table { width: 100%; }
          .center { text-align: center; }
        </style>
      </head>
      <body>
        <h3>BOUTIQUE</h3>
        <p class="center">Reçu de vente</p>
        <p>N° : ${recu.value.numero_recu || recu.value.uuid?.slice(0, 8)}</p>
        <p>Date : ${new Date().toLocaleString('fr-FR')}</p>
        <hr />
        <table>
          ${(recu.value.lignes || [])
            .map(
              (l) => `
            <tr>
              <td>${l.quantite} ×</td>
              <td>${l.prix_unitaire} F</td>
              <td align="right">${l.sous_total} F</td>
            </tr>
          `
            )
            .join('')}
        </table>
        <hr />
        <p><strong>Total : ${formatPrix(recu.value.total)}</strong></p>
        <p>Payé : ${formatPrix(recu.value.montant_paye)}</p>
        ${recu.value.reste_a_payer > 0 ? `<p>Reste : ${formatPrix(recu.value.reste_a_payer)}</p>` : ''}
        <p class="center" style="margin-top: 12px;">Merci de votre visite !</p>
      </body>
    </html>
  `

  const w = window.open('', '_blank', 'width=400,height=600')
  w.document.write(contenu)
  w.document.close()
  w.focus()
  w.print()
}

// ---------------------------------------------------------------
// Hors ligne (localStorage)
// ---------------------------------------------------------------
function lireEnAttente() {
  try {
    return JSON.parse(localStorage.getItem('ventesEnAttente')) || []
  } catch {
    return []
  }
}

function ecrireEnAttente() {
  localStorage.setItem('ventesEnAttente', JSON.stringify(ventesEnAttente.value))
}

function synchroniser() {
  if (syncEnCours || !ventesEnAttente.value.length) return
  syncEnCours = true
  const envoyees = [...ventesEnAttente.value]
  const uuids = new Set(envoyees.map((v) => v.uuid))

  router.post(
    route('pos.sync'),
    { ventes: envoyees },
    {
      preserveScroll: true,
      onSuccess: (page) => {
        // On garde les ventes ajoutées pendant la synchronisation
        ventesEnAttente.value = ventesEnAttente.value.filter((v) => !uuids.has(v.uuid))
        ecrireEnAttente()
        const rapport = page.props.rapport
        ElMessage.success(rapport ? `Synchronisation : ${rapport.creees} créée(s), ${rapport.ignorees} ignorée(s)` : 'Synchronisation terminée')
      },
      onError: () => ElMessage.error('Échec de la synchronisation'),
      onFinish: () => (syncEnCours = false)
    }
  )
}

// ---------------------------------------------------------------
// Format et images
// ---------------------------------------------------------------
function formatPrix(v) {
  return new Intl.NumberFormat('fr-FR').format(nombre(v)) + ' F'
}

const placeholderImage =
  'data:image/svg+xml;utf8,' +
  encodeURIComponent(`
  <svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 120 120">
    <rect width="120" height="120" fill="#f3f4f6"/>
    <path d="M40 75l12-15 9 11 8-9 11 13H40z" fill="#9ca3af"/>
    <circle cx="48" cy="48" r="7" fill="#9ca3af"/>
  </svg>
`)

function imageProduit(p) {
  return p.image_url || placeholderImage
}

function imageErreur(e) {
  if (e.target.src !== placeholderImage) e.target.src = placeholderImage
}

watch(mode, (m) => {
  montantPaye.value = m === 'comptant' ? total.value : 0
  if (m === 'comptant') clientId.value = null

  if (m === 'credit') {
    moyenId.value = null
  } else if (!moyenId.value && props.moyens.length) {
    moyenId.value = props.moyens[0].id
  }
})
</script>

<template layout="AuthenticatedLayout">
  <Head title="Caisse" />

  <div class="caisse">
    <header class="entete">
      <div>
        <h1>Caisse</h1>
        <p>{{ now }}</p>
      </div>
      <div class="etats">
        <span
          v-if="enAttenteSync"
          class="pastille attente"
          >{{ enAttenteSync }} vente(s) à synchroniser</span
        >
        <span
          class="pastille"
          :class="online ? 'ok' : 'ko'"
          >{{ online ? 'En ligne' : 'Hors ligne' }}</span
        >
      </div>
    </header>

    <div class="colonnes">
      <section class="panneau">
        <div class="barre">
          <ElInput
            v-model="recherche"
            size="large"
            placeholder="Rechercher un produit ou scanner un code-barre"
            clearable
            autofocus
            @keyup.enter="validerRecherche"
          >
            <template #prefix>
              <ElIcon><Search /></ElIcon>
            </template>
          </ElInput>
          <span class="compteur">{{ produitsAffiches.length }} produit(s)</span>
        </div>

        <div class="defile">
          <ElEmpty
            v-if="produitsAffiches.length === 0"
            description="Aucun produit trouvé"
            :image-size="80"
          />
          <div
            v-else
            class="grille"
          >
            <button
              v-for="p in produitsAffiches"
              :key="p.id"
              type="button"
              class="produit"
              :class="{ rupture: stockDe(p) <= 0 }"
              :disabled="stockDe(p) <= 0"
              @click="ajouterProduit(p)"
            >
              <span class="visuel">
                <img
                  :src="imageProduit(p)"
                  :alt="p.nom"
                  loading="lazy"
                  @error="imageErreur"
                />
              </span>
              <span class="infos">
                <span
                  class="nom"
                  :title="p.nom"
                  >{{ p.nom }}</span
                >
                <span class="prix">{{ formatPrix(p.prix_vente_detail) }}</span>
                <span class="gros">{{ Number(p.prix_vente_gros) > 0 ? `Gros : ${formatPrix(p.prix_vente_gros)}` : '\u00a0' }}</span>
                <span
                  class="stock"
                  :class="{ bas: stockBas(p) }"
                  >{{ stockDe(p) <= 0 ? 'Rupture' : `${stockDe(p)} ${p.unite || ''} en stock` }}</span
                >
              </span>
            </button>
          </div>
        </div>
      </section>

      <aside class="panneau">
        <div class="barre entre">
          <h2>
            Panier <span class="compteur">{{ nombreArticles }} article(s)</span>
          </h2>
          <ElButton
            text
            type="danger"
            :disabled="lignes.length === 0"
            @click="viderPanier"
          >
            Vider
          </ElButton>
        </div>

        <div class="defile">
          <div
            v-if="lignes.length === 0"
            class="vide"
          >
            <ElIcon :size="40"><ShoppingCart /></ElIcon>
            <p>Panier vide<br /><small>Touchez un produit pour l'ajouter</small></p>
          </div>

          <div
            v-for="(l, i) in lignes"
            :key="l.produit_id"
            class="ligne"
          >
            <img
              :src="imageProduit(l.produit)"
              :alt="l.produit.nom"
              @error="imageErreur"
            />
            <div class="detail">
              <div class="entre">
                <span class="nom">{{ l.produit.nom }}</span>
                <ElButton
                  text
                  circle
                  size="small"
                  :icon="Delete"
                  aria-label="Retirer"
                  @click="retirerLigne(i)"
                />
              </div>
              <div class="unitaire">
                {{ formatPrix(l.prix_unitaire) }}
                <button
                  type="button"
                  class="type"
                  :class="{ 'type-gros': l.type_prix_applique === 'gros' }"
                  title="Changer le type de prix"
                  @click="basculerTypePrix(l)"
                >
                  {{ l.type_prix_applique === 'gros' ? 'Gros' : 'Détail' }}
                </button>
              </div>
              <div class="entre">
                <ElInputNumber
                  :model-value="l.quantite"
                  :min="1"
                  :max="stockDe(l.produit)"
                  :precision="0"
                  size="small"
                  @change="(val) => changerQuantite(l, val)"
                />
                <strong class="montant">{{ formatPrix(l.sous_total) }}</strong>
              </div>
            </div>
          </div>
        </div>

        <footer class="pied">
          <div class="entre total">
            <span>Total à payer</span>
            <strong>{{ formatPrix(total) }}</strong>
          </div>
          <ElButton
            type="primary"
            size="large"
            class="encaisser"
            :icon="Wallet"
            :disabled="lignes.length === 0"
            @click="ouvrirPaiement"
          >
            Encaisser
          </ElButton>
        </footer>
      </aside>
    </div>
  </div>

  <!-- DIALOG PAIEMENT -->
  <!-- DIALOG PAIEMENT -->
  <ElDialog
    v-model="dialogPaiement"
    class="dialogue-caisse"
    title="Encaissement"
    width="min(560px, 96vw)"
    :close-on-click-modal="false"
    destroy-on-close
  >
    <!-- Bandeau total -->
    <div class="caisse-total">
      <div class="caisse-total__label">
        <ElIcon><ShoppingCart /></ElIcon>
        <span>Total · {{ nombreArticles }} article(s)</span>
      </div>
      <strong class="caisse-total__montant">{{ formatPrix(total) }}</strong>
    </div>

    <ElForm
      label-position="top"
      class="caisse-form"
    >
      <!-- Type de règlement -->
      <ElFormItem label="Type de règlement">
        <ElRadioGroup
          v-model="mode"
          class="mode-group"
        >
          <ElRadioButton value="comptant">Comptant</ElRadioButton>
          <ElRadioButton value="partiel">Partiel</ElRadioButton>
          <ElRadioButton value="credit">Crédit</ElRadioButton>
        </ElRadioGroup>
      </ElFormItem>

      <!-- Moyen de paiement dynamique — masqué en crédit pur -->
      <ElFormItem
        v-if="mode !== 'credit'"
        label="Moyen de paiement"
      >
        <div class="moyens-grid">
          <button
            v-for="m in moyens"
            :key="m.id"
            type="button"
            class="moyen-btn"
            :class="{ 'moyen-btn--active': moyenId === m.id }"
            @click="moyenId = m.id"
          >
            <ElIcon
              v-if="m.icone"
              class="moyen-btn__icon"
            >
              <component :is="m.icone" />
            </ElIcon>
            <span class="moyen-btn__label">{{ m.nom }}</span>
          </button>
        </div>
        <ElText
          v-if="!moyens.length"
          type="warning"
          size="small"
        >
          Aucun moyen de paiement actif — configurez-en un dans les paramètres.
        </ElText>
      </ElFormItem>

      <!-- Bandeau explicatif en crédit -->
      <ElAlert
        v-else
        type="info"
        :closable="false"
        show-icon
        title="Vente à crédit"
        description="Aucun encaissement immédiat. La dette sera ajoutée au solde du client."
        style="margin-bottom: 16px"
      />

      <!-- Client (partiel / crédit) -->
      <ElFormItem
        v-if="mode !== 'comptant'"
        label="Client"
      >
        <ElSelect
          v-model="clientId"
          filterable
          placeholder="Rechercher un client…"
          style="width: 100%"
        >
          <ElOption
            v-for="c in clients"
            :key="c.id"
            :label="c.nom"
            :value="c.id"
          >
            <div class="client-option">
              <span>{{ c.nom }}</span>
              <span
                class="client-option__solde"
                :class="{ 'client-option__solde--dette': nombre(c.solde_actuel) > 0 }"
              >
                {{ formatPrix(c.solde_actuel) }} dû
              </span>
            </div>
          </ElOption>
        </ElSelect>
      </ElFormItem>

      <!-- Montant -->
      <ElFormItem
        v-if="mode !== 'credit'"
        :label="mode === 'comptant' ? 'Montant reçu' : 'Montant payé'"
      >
        <ElInputNumber
          v-model="montantPaye"
          :min="0"
          :max="mode === 'partiel' ? total : Infinity"
          :step="100"
          :precision="0"
          controls-position="right"
          size="large"
          style="width: 100%"
        />
      </ElFormItem>

      <!-- Montants rapides -->
      <ElFormItem
        v-if="mode === 'comptant'"
        label="Montants rapides"
      >
        <div class="rapides">
          <ElButton
            v-for="m in montantsRapides"
            :key="m"
            class="rapide-btn"
            @click="montantPaye = m"
          >
            {{ formatPrix(m) }}
          </ElButton>
          <ElButton
            class="rapide-btn rapide-btn--exact"
            @click="montantPaye = total"
          >
            Exact
          </ElButton>
        </div>
      </ElFormItem>

      <!-- Récapitulatif -->
      <div class="caisse-recap">
        <div class="caisse-recap__row">
          <span>Total</span>
          <strong>{{ formatPrix(total) }}</strong>
        </div>
        <div
          v-if="mode !== 'credit'"
          class="caisse-recap__row"
        >
          <span>Reçu</span>
          <strong>{{ formatPrix(nombre(montantPaye)) }}</strong>
        </div>
        <div
          class="caisse-recap__row caisse-recap__row--highlight"
          :class="{
            'caisse-recap__row--ok': mode === 'comptant' && monnaie >= 0,
            'caisse-recap__row--warn': mode !== 'comptant' && resteAPayer > 0
          }"
        >
          <span>{{ mode === 'comptant' ? 'Monnaie rendue' : 'Reste à payer' }}</span>
          <strong>
            {{ formatPrix(mode === 'comptant' ? monnaie : resteAPayer) }}
          </strong>
        </div>
      </div>

      <!-- Note -->
      <ElFormItem label="Note (optionnel)">
        <ElInput
          v-model="note"
          type="textarea"
          :rows="2"
          placeholder="Commentaire sur la vente…"
          maxlength="200"
          show-word-limit
        />
      </ElFormItem>
    </ElForm>

    <template #footer>
      <div class="caisse-footer">
        <ElButton
          size="large"
          @click="dialogPaiement = false"
        >
          Annuler
        </ElButton>
        <ElButton
          type="primary"
          size="large"
          :loading="enCours"
          :disabled="!paiementValide"
          @click="validerVente"
        >
          <ElIcon v-if="!enCours"><Wallet /></ElIcon>
          Valider la vente
        </ElButton>
      </div>
    </template>
  </ElDialog>

  <!-- DIALOG REÇU -->
  <ElDialog
    v-model="dialogRecu"
    class="dialogue-caisse"
    title="Reçu"
    width="min(380px, 95vw)"
  >
    <div
      v-if="recu"
      ref="zoneRecu"
      style="font-family: monospace; font-size: 13px"
    >
      <h3 style="text-align: center; margin: 0">BOUTIQUE</h3>
      <p style="text-align: center">Reçu de vente</p>
      <p>N° : {{ recu.numero_recu || recu.uuid.slice(0, 8) }}</p>
      <p>Date : {{ recu.date }}</p>
      <hr />
      <table style="width: 100%">
        <tbody>
          <tr
            v-for="(l, i) in recu.lignes"
            :key="i"
          >
            <td>{{ l.nom }}<br />{{ l.quantite }} × {{ formatPrix(l.prix_unitaire) }}</td>
            <td align="right">{{ formatPrix(l.sous_total) }}</td>
          </tr>
        </tbody>
      </table>
      <hr />
      <p>
        <strong>Total : {{ formatPrix(recu.total) }}</strong>
      </p>
      <p>Payé : {{ formatPrix(recu.montant_paye) }}</p>
      <p v-if="recu.monnaie > 0">Monnaie : {{ formatPrix(recu.monnaie) }}</p>
      <p v-if="recu.reste_a_payer > 0">Reste : {{ formatPrix(recu.reste_a_payer) }}</p>
      <p style="text-align: center">Merci de votre visite !</p>
    </div>

    <template #footer>
      <ElButton @click="dialogRecu = false">Fermer</ElButton>
      <ElButton
        type="primary"
        @click="imprimerRecu"
        >Imprimer</ElButton
      >
    </template>
  </ElDialog>
</template>

<style scoped>
.caisse {
  --accent: #0f766e;
  --encre: #0f172a;
  --gris: #64748b;
  --trait: #e2e8f0;
  --el-color-primary: var(--accent);
  --el-color-primary-light-3: #3f918b;
  --el-color-primary-light-5: #87bbb7;
  --el-color-primary-light-7: #b7d6d4;
  --el-color-primary-light-9: #e7f1f1;
  --el-color-primary-dark-2: #0c5e58;
  height: calc(100vh - 64px);
  box-sizing: border-box;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  background: #f8fafc;
  color: var(--encre);
  font-variant-numeric: tabular-nums;
}
h1,
h2,
p {
  margin: 0;
}
h1 {
  font-size: 22px;
}
h2 {
  font-size: 16px;
}
.entete,
.entre,
.etats {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.entete p,
.compteur {
  font-size: 13px;
  font-weight: 400;
  color: var(--gris);
  white-space: nowrap;
}
.pastille {
  padding: 5px 12px;
  border-radius: 99px;
  font-size: 12px;
  font-weight: 600;
}
.ok {
  background: #dcfce7;
  color: #166534;
}
.ko {
  background: #fee2e2;
  color: #991b1b;
}
.attente {
  background: #fef3c7;
  color: #92400e;
}
.colonnes {
  flex: 1;
  min-height: 0;
  display: grid;
  grid-template-columns: minmax(0, 1fr) 380px;
  grid-template-rows: minmax(0, 1fr);
  gap: 16px;
}
.panneau {
  display: flex;
  flex-direction: column;
  min-height: 0;
  background: #fff;
  border: 1px solid var(--trait);
  border-radius: 14px;
  overflow: hidden;
}
.barre {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 40px;
  padding: 14px 16px;
  border-bottom: 1px solid var(--trait);
}
.defile {
  flex: 1;
  min-height: 0;
  overflow: auto;
  padding: 16px;
}
.grille {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
  gap: 14px;
}
.produit {
  display: flex;
  flex-direction: column;
  padding: 0;
  overflow: hidden;
  text-align: left;
  font: inherit;
  color: inherit;
  background: #fff;
  border: 1px solid var(--trait);
  border-radius: 12px;
  cursor: pointer;
  transition:
    border-color 0.15s,
    box-shadow 0.15s;
}
.produit:hover:enabled,
.produit:focus-visible {
  border-color: var(--accent);
  box-shadow: 0 6px 18px rgb(15 23 42 / 10%);
}
.visuel {
  display: block;
  height: 120px;
  background: #f1f5f9;
}
.visuel img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.infos {
  display: flex;
  flex-direction: column;
  gap: 3px;
  padding: 12px;
  min-width: 0;
}
.nom {
  font-size: 14px;
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.prix {
  font-size: 17px;
  font-weight: 700;
  color: var(--accent);
}
.gros,
.stock,
.unitaire {
  font-size: 12px;
  color: var(--gris);
}
.stock {
  margin-top: 4px;
}
.stock.bas {
  color: #b91c1c;
  font-weight: 600;
}
.rupture {
  opacity: 0.5;
  cursor: not-allowed;
}
.vide {
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  text-align: center;
  color: var(--gris);
}
.ligne {
  display: flex;
  gap: 12px;
  padding: 12px 0;
  border-bottom: 1px solid var(--trait);
}
.ligne:first-child {
  padding-top: 0;
}
.ligne img {
  width: 44px;
  height: 44px;
  object-fit: cover;
  border-radius: 8px;
}
.detail {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.type {
  margin-left: 6px;
  padding: 1px 8px;
  border: 0;
  border-radius: 99px;
  font-size: 11px;
  background: #f1f5f9;
  color: var(--gris);
  cursor: pointer;
}
.type.type-gros {
  background: #fef3c7;
  color: #92400e;
}
.montant {
  white-space: nowrap;
}
.pied {
  padding: 16px;
  background: #f8fafc;
  border-top: 1px solid var(--trait);
}
.total strong {
  font-size: 28px;
}
.encaisser {
  width: 100%;
  height: 52px;
  margin-top: 12px;
  font-size: 16px;
  font-weight: 600;
}
@media (max-width: 900px) {
  .caisse {
    height: auto;
    padding: 12px;
  }
  .colonnes {
    grid-template-columns: minmax(0, 1fr);
    grid-template-rows: auto;
  }
}
</style>

<!-- Les dialogues peuvent être déplacés hors de la page : style non « scoped » -->
<style>
.dialogue-caisse {
  --el-color-primary: #0f766e;
  --el-color-primary-light-3: #3f918b;
  --el-color-primary-light-5: #87bbb7;
  --el-color-primary-light-7: #b7d6d4;
  --el-color-primary-light-9: #e7f1f1;
  --el-color-primary-dark-2: #0c5e58;
  border-radius: 14px;
}

.dialogue-caisse .caisse-total {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  margin-bottom: 20px;
  background: linear-gradient(135deg, #0f766e, #14b8a6);
  border-radius: 12px;
  color: #fff;
}
.dialogue-caisse .caisse-total__label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 15px;
  opacity: 0.95;
}
.dialogue-caisse .caisse-total__montant {
  font-size: 26px;
  letter-spacing: -0.5px;
}

.dialogue-caisse .caisse-form .el-form-item__label {
  font-weight: 600;
  color: #334155;
  padding-bottom: 4px;
}

/* Moyens de paiement */
.dialogue-caisse .moyens-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
  gap: 8px;
  width: 100%;
}
.dialogue-caisse .moyen-btn {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 12px 8px;
  border: 2px solid #e2e8f0;
  border-radius: 10px;
  background: #fff;
  cursor: pointer;
  transition: all 0.15s ease;
  font-size: 13px;
  color: #475569;
}
.dialogue-caisse .moyen-btn:hover {
  border-color: #87bbb7;
  background: #e7f1f1;
}
.dialogue-caisse .moyen-btn--active {
  border-color: #0f766e;
  background: #ccfbf1;
  color: #0f766e;
  font-weight: 600;
  box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
}
.dialogue-caisse .moyen-btn__icon {
  font-size: 20px;
}

/* Montants rapides */
.dialogue-caisse .rapides {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  width: 100%;
}
.dialogue-caisse .rapide-btn {
  flex: 1 0 auto;
  min-width: 80px;
}
.dialogue-caisse .rapide-btn--exact {
  background: #f0fdfa;
  border-color: #0f766e;
  color: #0f766e;
  font-weight: 600;
}

/* Récapitulatif */
.dialogue-caisse .caisse-recap {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 12px 16px;
  margin: 8px 0 16px;
}
.dialogue-caisse .caisse-recap__row {
  display: flex;
  justify-content: space-between;
  padding: 6px 0;
  font-size: 14px;
  color: #475569;
}
.dialogue-caisse .caisse-recap__row--highlight {
  border-top: 1px dashed #e2e8f0;
  margin-top: 6px;
  padding-top: 10px;
  font-size: 16px;
}
.dialogue-caisse .caisse-recap__row--ok strong {
  color: #059669;
}
.dialogue-caisse .caisse-recap__row--warn strong {
  color: #d97706;
}

/* Footer */
.dialogue-caisse .caisse-footer {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
}
.dialogue-caisse .caisse-footer .el-button {
  min-width: 130px;
}

/* Option client */
.dialogue-caisse .client-option {
  display: flex;
  justify-content: space-between;
  width: 100%;
  gap: 12px;
}
.dialogue-caisse .client-option__solde {
  color: #64748b;
  font-size: 12px;
}
.dialogue-caisse .client-option__solde--dette {
  color: #dc2626;
  font-weight: 600;
}
</style>
