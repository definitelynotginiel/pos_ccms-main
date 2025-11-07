<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Folder, LayoutGrid, BoxIcon, ArrowDown01, ArrowUp01, Activity, Album, LucideCircleDollarSign, ListOrdered, Users, Logs, Radar, Files, Printer } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';
import { computed } from 'vue';

// --- Get logged-in user role ---
const page = usePage();
const userRole = computed(() => {
  const user = page.props.auth.user as any;
  if (!user || !user.role) return 'admin'; // fallback
  return (user.role.name as string)?.toLowerCase() || 'admin';
});

const props = defineProps<{
  pendingOrders?: number
}>();


// --- Role-based menu items ---
const allNavItems: Record<string, NavItem[]> = {
  admin: [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Store Products Information', href: '/products', icon: BoxIcon },
    { title: 'Inventory Module', href: '/inventory', icon: ArrowDown01 },
    { title: 'Add Stock Module', href: '/addstack', icon: ArrowUp01 },
    { title: 'Selling Products Information', href: '/sellingproduct', icon: Activity },
    { title: 'Menus', href: '/menus', icon: Album },
    { title: 'Ordering System', href: '/pos', icon: LucideCircleDollarSign },
    { title: 'Manage Orders', href: '/orders', icon: ListOrdered },
    { title: 'Manage System Users', href: '/users', icon: Users },
    { title: 'Attendance Tracking', href: '/attendance/ShowAttendance', icon: Logs },
    { title: 'CCMS', href: '/ccms', icon: Radar },
    { title: 'BIR Certificate', href: '/bir', icon: Files },
    { title: 'Audit & Reports', href: '/audit', icon: Printer },
  ],
  supervisor: [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Inventory Module', href: '/inventory', icon: ArrowDown01 },
    { title: 'Add Stock Module', href: '/addstack', icon: ArrowUp01 },
    { title: 'Selling Products Information', href: '/sellingproduct', icon: Activity },
    { title: 'Menus', href: '/menus', icon: Album },
    { title: 'Ordering System', href: '/pos', icon: LucideCircleDollarSign },
    { title: 'Manage Orders', href: '/orders', icon: ListOrdered },
  ],
  cashier: [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Ordering System', href: '/pos', icon: LucideCircleDollarSign },
    { title: 'Manage Orders', href: '/orders', icon: ListOrdered },
    { title: 'Add Stock Module', href: '/addstack', icon: ArrowUp01 },
    { title: 'Inventory Module', href: '/inventory', icon: ArrowDown01 },
  ],
};

// --- Computed sidebar items ---
const mainNavItems = computed(() => {
  return allNavItems[userRole.value] || [];
});

const footerNavItems: NavItem[] = [
  { title: 'Github Repo', href: 'https://github.com/laravel/vue-starter-kit', icon: Folder },
  { title: 'Documentation', href: 'https://laravel.com/docs/starter-kits#vue', icon: BookOpen },
];
</script>

<template>
  <Sidebar collapsible="icon" variant="inset">
    <SidebarHeader>
      <SidebarMenu>
        <SidebarMenuItem>
          <SidebarMenuButton size="lg" as-child>
            <Link :href="dashboard()">
              <AppLogo />
            </Link>
          </SidebarMenuButton>
        </SidebarMenuItem>
      </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
      <!-- Pass role-based menus -->
      <NavMain :items="mainNavItems" :pendingOrders="props.pendingOrders" />
    </SidebarContent>

    <SidebarFooter>
      <NavUser />
    </SidebarFooter>
  </Sidebar>
  <slot />
</template>
