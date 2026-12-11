<script setup>
import { ElConfigProvider } from 'element-plus'
import fr from 'element-plus/es/locale/lang/fr'
</script>

<template>
  <ElConfigProvider :locale="fr">
    <slot />
  </ElConfigProvider>
</template>
