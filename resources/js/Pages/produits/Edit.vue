<script setup>
import ProduitForm from './ProduitForm.vue'

const props = defineProps({
  produit: { type: Object, required: true },
  categories: { type: Array, default: () => [] },
  unites: { type: Array, default: () => [] }
})
</script>

<template layout="AuthenticatedLayout">
  <Head :title="`Modifier ${produit.nom}`" />

  <ElCard shadow="never">
    <template #header>
      <div class="header">
        <span>Modifier : {{ produit.nom }}</span>
        <ElButton
          size="small"
          @click="$inertia.visit(route('produits.index'))"
        >
          ← Retour
        </ElButton>
      </div>
    </template>

    <ProduitForm
      :produit="produit"
      :categories="categories"
      :unites="unites"
      :submit-route="route('produits.update', produit)"
      method="put"
      submit-label="Mettre à jour"
    />
  </ElCard>
</template>

<style scoped>
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}
</style>
