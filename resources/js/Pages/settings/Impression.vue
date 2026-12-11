<script setup>
import AppIcon from '@/Components/AppIcon.vue'
import { Head, router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { reactive, ref } from 'vue'

const props = defineProps({
  parametres: { type: Array, default: () => [] }
})

/* ==============================================================
   LIBELLÉS DES DOCUMENTS
   ============================================================== */
const libelleDocument = (nom) => {
  const map = {
    recu_vente: 'Reçu de vente',
    recu_remboursement: 'Reçu de remboursement',
    bon_commande: 'Bon de commande fournisseur'
  }
  return map[nom] || nom
}

const iconeDocument = (nom) => {
  const map = {
    recu_vente: 'ri:receipt-line',
    recu_remboursement: 'ri:refund-2-line',
    bon_commande: 'ri:file-list-3-line'
  }
  return map[nom] || 'ri:file-line'
}

/* ==============================================================
   ÉDITION D'UN DOCUMENT
   ============================================================== */
const parametreEdite = ref(null)
const formEdition = reactive({})
const enCours = ref(false)

const ouvrirEdition = (parametre) => {
  parametreEdite.value = parametre
  Object.assign(formEdition, {
    largeur_papier: parametre.largeur_papier,
    marge_gauche: parametre.marge_gauche,
    marge_droite: parametre.marge_droite,
    marge_haut: parametre.marge_haut,
    marge_bas: parametre.marge_bas,
    afficher_logo: parametre.afficher_logo,
    afficher_nom_boutique: parametre.afficher_nom_boutique,
    afficher_adresse: parametre.afficher_adresse,
    afficher_telephone: parametre.afficher_telephone,
    afficher_numero_recu: parametre.afficher_numero_recu,
    afficher_vendeur: parametre.afficher_vendeur,
    afficher_client: parametre.afficher_client,
    afficher_qr_code: parametre.afficher_qr_code,
    pied_de_page: parametre.pied_de_page
  })
}

const fermerEdition = () => {
  parametreEdite.value = null
  Object.keys(formEdition).forEach((k) => delete formEdition[k])
}

const enregistrer = () => {
  if (!parametreEdite.value) return

  enCours.value = true
  router.put(
    route('settings.impression.update', parametreEdite.value.id),
    { ...formEdition },
    {
      preserveScroll: true,
      onSuccess: () => {
        ElMessage.success("Paramètres d'impression enregistrés.")
        fermerEdition()
      },
      onError: (errors) => {
        ElMessage.error(Object.values(errors)[0] || 'Erreur.')
      },
      onFinish: () => (enCours.value = false)
    }
  )
}

/* ==============================================================
   LARGEURS DE PAPIER
   ============================================================== */
const largeurs = [
  { value: '58mm', label: '58 mm (ticket étroit)' },
  { value: '80mm', label: '80 mm (ticket standard)' },
  { value: 'a4', label: 'A4 (feuille complète)' }
]
</script>

<template layout="AuthenticatedLayout">
  <Head title="Paramètres d'impression" />

  <div style="max-width: auto; margin: 0 auto; padding: 16px">
    <div style="margin-bottom: 16px">
      <h2 style="margin: 0 0 4px; font-size: 20px">🖨️ Paramètres d'impression</h2>
      <p style="margin: 0; color: var(--el-text-color-secondary); font-size: 13px">Configurez l'apparence des documents imprimés (reçus, bons de commande).</p>
    </div>

    <ElCard shadow="never">
      <template #header>
        <strong>Documents</strong>
      </template>

      <ElEmpty
        v-if="!parametres.length"
        description="Aucun document configuré"
        :image-size="100"
      />

      <div
        v-else
        class="documents-list"
      >
        <div
          v-for="p in parametres"
          :key="p.id"
          class="document-item"
        >
          <div class="document-item__icon">
            <AppIcon
              :icon="iconeDocument(p.nom_document)"
              size="24"
            />
          </div>

          <div class="document-item__main">
            <strong>{{ libelleDocument(p.nom_document) }}</strong>
            <span class="document-item__meta">
              {{ p.largeur_papier }}
              · {{ p.afficher_logo ? 'avec logo' : 'sans logo' }} · {{ p.afficher_qr_code ? 'avec QR' : 'sans QR' }}
            </span>
          </div>

          <ElButton
            size="small"
            @click="ouvrirEdition(p)"
          >
            <AppIcon
              icon="ri:settings-3-line"
              style="margin-right: 4px"
            />
            Configurer
          </ElButton>
        </div>
      </div>
    </ElCard>

    <!-- ============================================================
         DIALOG D'ÉDITION
         ============================================================ -->
    <ElDialog
      v-model="parametreEdite"
      :title="parametreEdite ? `Configurer : ${libelleDocument(parametreEdite.nom_document)}` : ''"
      width="620px"
      :close-on-click-modal="false"
      @closed="fermerEdition"
    >
      <template v-if="parametreEdite">
        <!-- Largeur du papier -->
        <ElFormItem label="Largeur du papier">
          <ElSelect
            v-model="formEdition.largeur_papier"
            style="width: 100%"
          >
            <ElOption
              v-for="l in largeurs"
              :key="l.value"
              :label="l.label"
              :value="l.value"
            />
          </ElSelect>
        </ElFormItem>

        <!-- Marges -->
        <ElDivider content-position="left">Marges (mm)</ElDivider>
        <ElRow :gutter="12">
          <ElCol :span="6">
            <ElFormItem label="Gauche">
              <ElInputNumber
                v-model="formEdition.marge_gauche"
                :min="0"
                :max="50"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>
          <ElCol :span="6">
            <ElFormItem label="Droite">
              <ElInputNumber
                v-model="formEdition.marge_droite"
                :min="0"
                :max="50"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>
          <ElCol :span="6">
            <ElFormItem label="Haut">
              <ElInputNumber
                v-model="formEdition.marge_haut"
                :min="0"
                :max="50"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>
          <ElCol :span="6">
            <ElFormItem label="Bas">
              <ElInputNumber
                v-model="formEdition.marge_bas"
                :min="0"
                :max="50"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>
        </ElRow>

        <!-- Affichage -->
        <ElDivider content-position="left">Éléments à afficher</ElDivider>
        <div class="switch-grid">
          <div class="switch-item">
            <ElSwitch v-model="formEdition.afficher_logo" />
            <span>Logo</span>
          </div>
          <div class="switch-item">
            <ElSwitch v-model="formEdition.afficher_nom_boutique" />
            <span>Nom de la boutique</span>
          </div>
          <div class="switch-item">
            <ElSwitch v-model="formEdition.afficher_adresse" />
            <span>Adresse</span>
          </div>
          <div class="switch-item">
            <ElSwitch v-model="formEdition.afficher_telephone" />
            <span>Téléphone</span>
          </div>
          <div class="switch-item">
            <ElSwitch v-model="formEdition.afficher_numero_recu" />
            <span>N° de reçu</span>
          </div>
          <div class="switch-item">
            <ElSwitch v-model="formEdition.afficher_vendeur" />
            <span>Vendeur</span>
          </div>
          <div class="switch-item">
            <ElSwitch v-model="formEdition.afficher_client" />
            <span>Client</span>
          </div>
          <div class="switch-item">
            <ElSwitch v-model="formEdition.afficher_qr_code" />
            <span>QR code</span>
          </div>
        </div>

        <!-- Pied de page -->
        <ElDivider content-position="left">Pied de page</ElDivider>
        <ElFormItem>
          <ElInput
            v-model="formEdition.pied_de_page"
            type="textarea"
            :rows="2"
            placeholder="Ex: Merci de votre visite !"
            maxlength="500"
            show-word-limit
          />
        </ElFormItem>
      </template>

      <template #footer>
        <ElButton @click="fermerEdition">Annuler</ElButton>
        <ElButton
          type="primary"
          :loading="enCours"
          @click="enregistrer"
        >
          Enregistrer
        </ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<style scoped>
.documents-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.document-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 16px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 10px;
  transition: border-color 0.15s;
}

.document-item:hover {
  border-color: var(--el-color-primary-light-5);
}

.document-item__icon {
  width: 44px;
  height: 44px;
  border-radius: 8px;
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.document-item__main {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.document-item__meta {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.switch-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 12px;
  margin-bottom: 8px;
}

.switch-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
}

@media (max-width: 767px) {
  .document-item {
    flex-wrap: wrap;
  }
  .document-item__main {
    width: 100%;
    order: 3;
  }
  .switch-grid {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
