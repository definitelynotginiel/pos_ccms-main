<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar'
import { type NavItem } from '@/types'
import { Link, usePage } from '@inertiajs/vue3'

defineProps<{
  items: NavItem[]
}>()

// ✅ Access Inertia page object
const page = usePage()

// ✅ Use globally shared pendingOrders (from Laravel via Inertia::share)
const pendingOrders = page.props.pendingOrders || 0
</script>

<template>
  <SidebarGroup class="px-2 py-0">
    <SidebarGroupLabel>Platform</SidebarGroupLabel>

    <SidebarMenu>
      <SidebarMenuItem
        v-for="item in items"
        :key="item.title"
        class="relative"
      >
        <SidebarMenuButton
          as-child
          :is-active="item.href === page.url"
          :tooltip="item.title"
          class="flex items-center gap-2 relative"
        >
          <Link :href="item.href" class="flex items-center gap-2 w-full">
            <component :is="item.icon" />
            <span>{{ item.title }}</span>
          </Link>
        </SidebarMenuButton>

        <!-- ✅ Red badge -->
        <span
          v-if="item.title === 'Manage Orders' && pendingOrders > 0"
          class="absolute top-1/2 -translate-y-1/2 right-3 bg-red-600 text-white text-[10px] font-bold rounded-full w-4 h-4 flex items-center justify-center z-20"
        >
          {{ pendingOrders }}
        </span>
      </SidebarMenuItem>
    </SidebarMenu>
  </SidebarGroup>
</template>
