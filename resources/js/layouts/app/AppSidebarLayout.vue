<script setup lang="ts">
import AppContent from '@/components/AppContent.vue'
import AppShell from '@/components/AppShell.vue'
import AppSidebar from '@/components/AppSidebar.vue'
import AppSidebarHeader from '@/components/AppSidebarHeader.vue'
import type { BreadcrumbItemType } from '@/types'

interface Props {
  breadcrumbs?: BreadcrumbItemType[]
  pendingOrders?: number
}

withDefaults(defineProps<Props>(), {
  breadcrumbs: () => [],
  pendingOrders: 0,
})
</script>

<template>
  <AppShell variant="sidebar">
    <!-- Pass it to sidebar -->
    <AppSidebar :pending-orders="pendingOrders" />
    <AppContent variant="sidebar" class="overflow-x-hidden">
      <AppSidebarHeader :breadcrumbs="breadcrumbs" />
      <slot />
    </AppContent>
  </AppShell>
</template>
