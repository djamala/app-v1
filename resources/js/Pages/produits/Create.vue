<script setup>
import ProduitForm from './ProduitForm.vue'

const props = defineProps({
  categories: { type: Array, default: () => [] },
  unites: { type: Array, default: () => [] }
})

</script>

<template layout="AuthenticatedLayout">
  <Head title="Nouveau produit" />

  <ElCard shadow="never">
    <template #header>
      <div class="header">
        <span>Nouveau produit</span>
        <ElButton
          size="small"
          @click="$inertia.visit(route('produits.index'))"
        >
          ← Retour
        </ElButton>
      </div>
    </template>

    <ProduitForm
      :submit-route="route('produits.store')"
      method="post"
      :categories="props.categories"
      :unites="props.unites"
      submit-label="Créer le produit"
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
