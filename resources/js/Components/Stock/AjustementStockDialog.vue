<script setup>
import { router } from '@inertiajs/vue3'
import { ElMessage } from 'element-plus'
import { reactive, ref, watch } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  produit: { type: Object, required: true },
  stock: { type: Object, required: true },
  url: { type: String, default: null },
  routeName: { type: String, default: null },
  motifs: {
    type: Array,
    default: () => ['Casse', 'Perte', 'Vol', 'Erreur de saisie', 'Retour fournisseur', 'Don', 'Correction']
  }
})

const emit = defineEmits(['update:modelValue', 'success'])

const loading = ref(false)

const ajustement = reactive({
  sens: 'ajouter',
  quantite: 1,
  motif: ''
})

const dialogVisible = ref(false)

watch(
  () => props.modelValue,
  (value) => {
    dialogVisible.value = value

    if (value) {
      reinitialiser()
    }
  }
)

watch(dialogVisible, (value) => {
  emit('update:modelValue', value)
})

const reinitialiser = () => {
  ajustement.sens = 'ajouter'
  ajustement.quantite = 1
  ajustement.motif = ''
}

const choisirMotif = (motif) => {
  ajustement.motif = motif
}

const validerAjustement = () => {
  if (!ajustement.quantite || ajustement.quantite <= 0) {
    return ElMessage.warning('Quantité invalide.')
  }

  if (ajustement.sens === 'retirer' && ajustement.quantite > Number(props.stock.quantite)) {
    return ElMessage.warning('Stock insuffisant.')
  }

  if (!ajustement.motif.trim()) {
    return ElMessage.warning('Le motif est obligatoire.')
  }

  const destination = props.url || (props.routeName ? route(props.routeName, props.produit.id) : null)

  if (!destination) {
    return ElMessage.error('Aucune destination définie.')
  }

  loading.value = true

  router.post(
    destination,
    { ...ajustement },
    {
      preserveScroll: true,

      onSuccess: () => {
        ElMessage.success('Stock ajusté.')
        dialogVisible.value = false
        emit('success')
      },

      onError: (errors) => {
        ElMessage.error(Object.values(errors)[0] || 'Une erreur est survenue.')
      },

      onFinish: () => {
        loading.value = false
      }
    }
  )
}
</script>

<template>
  <ElDialog
    v-model="dialogVisible"
    title="Ajustement manuel du stock"
    width="480px"
    destroy-on-close
  >
    <ElAlert
      type="info"
      :closable="false"
      show-icon
      style="margin-bottom: 16px"
    >
      Cet ajustement est <strong>manuel</strong> et n'est pas lié à un inventaire. Il sera tracé dans l'historique des mouvements.
    </ElAlert>

    <ElForm label-position="top">
      <ElFormItem label="Produit">
        <ElInput
          :model-value="produit.nom"
          disabled
        />
      </ElFormItem>

      <ElFormItem label="Stock actuel">
        <ElInput
          :model-value="String(stock.quantite) + ' unité(s)'"
          disabled
        />
      </ElFormItem>

      <ElFormItem label="Sens de l'ajustement">
        <ElRadioGroup v-model="ajustement.sens">
          <ElRadioButton value="ajouter"> <AppIcon icon="ri:add-line" /> Ajouter </ElRadioButton>

          <ElRadioButton value="retirer"> <AppIcon icon="ri:subtract-line" /> Retirer </ElRadioButton>
        </ElRadioGroup>
      </ElFormItem>

      <ElFormItem label="Quantité">
        <ElInputNumber
          v-model="ajustement.quantite"
          :min="1"
          :max="ajustement.sens === 'retirer' ? Number(stock.quantite) : undefined"
          style="width: 100%"
        />
      </ElFormItem>

      <ElFormItem label="Motif (obligatoire)">
        <div class="motifs-rapides">
          <ElTag
            v-for="motif in motifs"
            :key="motif"
            :effect="ajustement.motif === motif ? 'dark' : 'plain'"
            round
            class="motif-tag"
            @click="choisirMotif(motif)"
          >
            {{ motif }}
          </ElTag>
        </div>

        <ElInput
          v-model="ajustement.motif"
          type="textarea"
          :rows="2"
          placeholder="Précisez la raison de l'ajustement..."
          maxlength="255"
          show-word-limit
        />
      </ElFormItem>
    </ElForm>

    <template #footer>
      <ElButton
        :disabled="loading"
        @click="dialogVisible = false"
      >
        Annuler
      </ElButton>

      <ElButton
        type="primary"
        :loading="loading"
        @click="validerAjustement"
      >
        Valider l'ajustement
      </ElButton>
    </template>
  </ElDialog>
</template>

<style scoped>
.motifs-rapides {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 8px;
}

.motif-tag {
  cursor: pointer;
}
</style>
