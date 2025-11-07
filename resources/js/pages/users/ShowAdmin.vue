<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Trash2, PlusCircle, ActivityIcon } from 'lucide-vue-next';
import { useToast } from 'vue-toastification';
import { ref, onMounted } from 'vue';
import { type BreadcrumbItem } from '@/types';

// --- Types ---
interface Role {
  id: number;
  name: string;
}

interface PaginationLink {
  url: string | null;
  label: string;
  active: boolean;
}

interface Paginator<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  links: PaginationLink[];
}

interface User {
  id: number;
  name: string;
  email: string;
  role?: Role | null;
  encrypted_id?: string;
}

// --- Props ---
const props = defineProps<{
  users: Paginator<User>;
  totalCashier: number;
  totalSupervisor: number;
  totalAdmin: number;
}>();

// --- Inertia page ---
const page = usePage();
const toast = useToast();

// Show flash messages on mount
onMounted(() => {
  const flash = (page.props as any).flash;
  if (flash?.success) toast.success(flash.success);
  if (flash?.error) toast.error(flash.error);
});

// --- Delete modal logic ---
const form = useForm({});
const showDeleteModal = ref(false);
const deleteId = ref<number | null>(null);

function openDeleteModal(id: number) {
  deleteId.value = id;
  showDeleteModal.value = true;
}

function confirmDelete() {
  if (!deleteId.value) return;
  form.delete(route('users.destroy', { id: deleteId.value }), {
    onSuccess: () => {
      showDeleteModal.value = false;
      deleteId.value = null;
      const flash = (page.props as any).flash;
      const msg = flash?.success || "User deleted successfully!";
      toast.success(msg);
    },
    onError: (...args: any[]) => {
      // Inertia passes multiple arguments, we just grab event from args
      const event = args[1];
      const msg = event?.response?.data?.message || "Something went wrong!";
      toast.error(msg);
    },
  });
}

// --- Breadcrumbs ---
const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Manage Users', href: '/users' },
];
</script>

<template>
  <Head title="User Information" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
      <!-- Cards (optional, example) -->
      <div class="grid auto-rows-min gap-4 md:grid-cols-3">

        <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
          <div class="max-w-full h-full rounded-xl p-5 shadow-lg bg-[#213448] border-t-6 border-t-orange-500">
              <h1 class="text-white text-center  mt-1">Registered Admins</h1>
              <div class="flex justify-center items-center  mt-2">
                <UserCog  class="w-10 h-10 text-green-400" />
                <span class="text-green-400 text-3xl font-bold mx-4">
                    {{ totalAdmin ?? 'N/A' }}
                </span>
              </div>
          </div>
        </div>

        <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
          <div class="max-w-full h-full rounded-xl p-5 shadow-lg bg-[#213448] border-t-6 border-t-orange-500">
              <h1 class="text-white text-center  mt-1">Registered Cashiers</h1>
              <div class="flex justify-center items-center  mt-2">
                <Users class="w-10 h-10 text-green-400" />
                <span class="text-green-400 text-3xl font-bold mx-4">
                    {{ totalCashier ?? 'N/A' }}
                </span>
              </div>
          </div>
        </div>
        
        <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
          <div class="max-w-full h-full rounded-xl p-5 shadow-lg bg-[#213448] border-t-6 border-t-orange-500">
              <h1 class="text-white text-center  mt-1">Registered Supervisors</h1>
              <div class="flex justify-center items-center  mt-2">
                <User class="w-10 h-10 text-green-400" />
                <span class="text-green-400 text-3xl font-bold mx-4">
                    {{ totalSupervisor ?? 'N/A' }}
                </span>
              </div>
          </div>
        </div>

      </div>

      <!-- Table -->
      <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
        <div class="max-w-full h-full rounded-xl p-5 overflow-hidden shadow-lg bg-[#213448]">
          <!-- Search Bar -->
          <div class="flex items-center justify-between mb-4">
            <h1 class="text-white">Registered Administrators</h1>

            <Link :href="route('users.create')"
                class="flex  text-green-50 bg-green-500 px-5 my-1 py-1 rounded-2xl hover:bg-green-600">
                <PlusCircle class="w-5 h-5" />
            </Link>
          </div>

          <!-- Orders Table -->
          <div class="overflow-x-auto rounded-2xl">
            <table class="min-w-full divide-y divide-green-200 rounded-2xl">
              <thead class="bg-orange-500">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Name</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Email</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Role</th>
                  <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="user in props.users.data" :key="user.id">
                  <td class="px-6 py-4 text-black">{{ user.name }}</td>
                  <td class="px-6 py-4 text-black">{{ user.email }}</td>
                  <td class="px-6 py-4 text-black">{{ user.role?.name ?? 'N/A' }}</td>
                  <td class="px-6 py-4 text-right flex gap-2 justify-end">
                    <button @click="openDeleteModal(user.id)" 
                        class="flex items-center gap-2 text-green-50 bg-red-400 px-1 my-1 py-1 rounded-2xl hover:bg-red-600">
                        <Trash2 class="w-5 h-5" />
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Pagination -->
            <div class="mt-4 flex justify-center">
              <nav class="flex gap-2">
                <template v-for="link in props.users.links" :key="link.label">
                  <Link
                    v-if="link.url"
                    :href="link.url"
                    v-html="link.label"
                    class="px-3 py-1 rounded-lg border text-sm"
                    :class="{
                      'bg-green-500 text-white': link.active,
                      'hover:bg-green-600 text-white': !link.active
                    }"
                  />
                  <span
                    v-else
                    v-html="link.label"
                    class="px-3 py-1 rounded-lg border text-sm text-gray-400 cursor-not-allowed"
                  />
                </template>
              </nav>
            </div>
          </div>
        </div>
      </div>

      <!-- Delete Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center bg-black/50">
            <div class="bg-[#213448] p-6 rounded-2xl shadow-lg w-[350px] border-4 border-indigo-200 border-t-orange-500">
                <h2 class="text-lg font-bold mb-4 text-white">Confirm Delete</h2>
                <p class="text-white mb-6">Are you sure you want to delete this user?</p>
                <div class="flex justify-end gap-2">
                    <button @click="showDeleteModal = false" class="px-3 py-1 rounded bg-gray-300">Cancel</button>
                    <button @click="confirmDelete" class="px-3 py-1 rounded bg-red-500 text-white">Delete</button>
                </div>
            </div>
        </div>
    </div>
  </AppLayout>
</template>
