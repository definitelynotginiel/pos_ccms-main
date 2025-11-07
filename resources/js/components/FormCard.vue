<template>
  <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
    <div class="max-w-full h-full rounded-xl p-5 shadow-lg bg-[#213448] border-t-6"
         :class="`border-t-${borderColor}-500`">
      <h1 class="text-white mb-4">{{ title }}</h1>
      
      <!-- Slot para sa form content nio to-->
      <slot />
      
    </div>
  </div>
</template>

<script setup lang="ts">
interface Props {
  title: string;
  borderColor?: string;
}

const props = withDefaults(defineProps<Props>(), {
  borderColor: 'orange'
});
</script>
