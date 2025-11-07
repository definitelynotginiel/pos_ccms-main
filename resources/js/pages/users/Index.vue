<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import StatCard from '@/components/StatCard.vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Trash2, PlusCircle, UserCog, Users, User, SearchIcon } from 'lucide-vue-next';
import { useToast } from 'vue-toastification';
import { ref, onMounted, computed, watch } from 'vue';
import { type BreadcrumbItem } from '@/types';
import { debounce } from 'lodash'; // Add debounce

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
  totalCrew: number;
  filters: { search?: string };
}>();

// --- Inertia page ---
const page = usePage();
const toast = useToast();
const searchQuery = ref(props.filters.search || '');

// Debounced search function
const performSearch = debounce((search) => {
  router.get(route('users.index'), 
    { search: search || '' },
    { 
      preserveState: true, 
      replace: true,
      only: ['users', 'filters'] // Only reload these props
    }
  );
}, 300);

// Watch for search changes and trigger server request
watch(searchQuery, (newSearch) => {
  performSearch(newSearch);
});

// Role badge colors
const roleColors: Record<string, string> = {
  admin: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300',
  supervisor: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
  cashier: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
  crew: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
  default: 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300'
};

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
const deleteUserName = ref<string>('');

function openDeleteModal(user: User) {
  deleteId.value = user.id;
  deleteUserName.value = user.name;
  showDeleteModal.value = true;
}

function confirmDelete() {
  if (!deleteId.value) return;
  form.delete(route('users.destroy', { id: deleteId.value }), {
    onSuccess: () => {
      showDeleteModal.value = false;
      deleteId.value = null;
      deleteUserName.value = '';
      const flash = (page.props as any).flash;
      const msg = flash?.success || "User deleted successfully!";
      toast.success(msg);
    },
    onError: (...args: any[]) => {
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
    <div class="min-h-screen bg-gray-50/30 dark:bg-gray-900/30 py-6 px-4 sm:px-6 lg:px-8">
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <StatCard 
          title="Administrators"
          label="System Admins"
          :value="totalAdmin"
          :icon="UserCog"
          border-color="orange"
          icon-color="green"
          value-color="green"
        />

        <StatCard 
          title="Supervisors"
          label="Management Staff"
          :value="totalSupervisor"
          :icon="User"
          border-color="orange"
          icon-color="green"
          value-color="green"
        />

        <StatCard 
          title="Cashiers"
          label="Frontline Staff"
          :value="totalCashier"
          :icon="Users"
          border-color="orange"
          icon-color="green"
          value-color="green"
        />

        <StatCard 
          title="Crews"
          label="Support Staff"
          :value="totalCrew"
          :icon="Users"
          border-color="orange"
          icon-color="green"
          value-color="green"
        />
      </div>

      <!-- Main Content Card -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
        <!-- Header with Search and Actions -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
              <h2 class="text-xl font-bold text-gray-900 dark:text-white">Registered Users</h2>
              <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Manage user accounts and permissions</p>
            </div>
            
            <div class="flex flex-col sm:flex-row items-stretch gap-3 w-full lg:w-auto">
              <!-- Search Bar -->
              <div class="relative flex-1">
                <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input 
                  v-model="searchQuery"
                  type="text"
                  placeholder="Search users name, email..."
                  class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700 placeholder-gray-500 dark:placeholder-gray-400"
                />
              </div>

              <!-- Add User Button -->
              <Link 
                :href="route('users.create')"
                class="inline-flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors duration-200 font-medium"
              >
                <PlusCircle class="w-5 h-5" />
                <span class="hidden sm:inline">Add User</span>
              </Link>
            </div>
          </div>
        </div>

        <!-- Table Section -->
        <div class="p-6">
          <div class="overflow-x-auto rounded-xl">
            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-4">
              <div 
                v-for="user in props.users.data"
                :key="user.id"
                class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
              >
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ user.name }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ user.email }}</p>
                  </div>
                  <span 
                    :class="roleColors[user.role?.name?.toLowerCase()] || roleColors.default"
                    class="px-3 py-1 rounded-full text-xs font-medium capitalize"
                  >
                    {{ user.role?.name ?? 'No Role' }}
                  </span>
                </div>

                <!-- Only Delete Button Remains -->
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-600">
                  <button 
                    @click="openDeleteModal(user)"
                    class="p-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors duration-200"
                    title="Delete User"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </div>
            </div>

            <!-- Desktop Table View -->
            <table class="hidden lg:table min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Name</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Email</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Role</th>
                  <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="user in props.users.data" :key="user.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                      <div class="flex-shrink-0 w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                        <span class="text-white text-sm font-semibold">
                          {{ user.name.charAt(0).toUpperCase() }}
                        </span>
                      </div>
                      <div class="ml-4">
                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                          {{ user.name }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ user.email }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span 
                      :class="roleColors[user.role?.name?.toLowerCase()] || roleColors.default"
                      class="px-3 py-1 rounded-full text-xs font-medium capitalize"
                    >
                      {{ user.role?.name ?? 'No Role' }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <div class="flex items-center justify-end gap-2">
                      <!-- Only Delete Button Remains -->
                      <button 
                        @click="openDeleteModal(user)"
                        class="p-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors duration-200"
                        title="Delete User"
                      >
                        <Trash2 class="w-4 h-4" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div v-if="props.users.data.length === 0" class="text-center py-12">
              <Users class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No users found</h3>
              <p class="text-gray-600 dark:text-gray-400">
                {{ searchQuery ? 'Try adjusting your search criteria' : 'No users have been registered yet' }}
              </p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.users.data.length > 0" class="mt-6">
                        <div class="flex justify-center mb-3">
                            <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
                                <template v-for="link in props.users.links" :key="link.label">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        v-html="link.label"
                                        class="px-3 py-2 rounded-lg border text-sm font-medium transition-colors duration-200"
                                        :class="{
                                            'bg-green-500 text-white border-green-500': link.active,
                                            'text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700': !link.active
                                        }"
                                    />
                                    <span
                                        v-else
                                        v-html="link.label"
                                        class="px-3 py-2 rounded-lg border text-sm text-gray-400 dark:text-gray-500 border-gray-300 dark:border-gray-600 cursor-not-allowed"
                                    />
                                </template>
                            </nav>
                        </div>
                        <div class="text-center">
                            <div class="text-sm text-gray-700 dark:text-gray-300 font-medium">
                                                    Showing {{ props.users.data.length }} of 
                                                    {{ props.users.total }} results
                            </div>
                        </div>
                    </div>
        </div>
      </div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50 p-4">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-xl w-full max-w-sm border border-gray-200 dark:border-gray-700">
          <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-white">Confirm Delete</h2>
          <p class="text-gray-600 dark:text-gray-400 mb-6">
            Are you sure you want to delete <span class="font-semibold text-gray-900 dark:text-white">{{ deleteUserName }}</span>? This action cannot be undone.
          </p>
          <div class="flex justify-end gap-3">
            <button 
              @click="showDeleteModal = false" 
              class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors duration-200"
            >
              Cancel
            </button>
            <button 
              @click="confirmDelete" 
              class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors duration-200"
            >
              Delete User
            </button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.overflow-x-auto::-webkit-scrollbar {
  height: 6px;
}

.overflow-x-auto::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

.dark .overflow-x-auto::-webkit-scrollbar-track {
  background: #374151;
}

.dark .overflow-x-auto::-webkit-scrollbar-thumb {
  background: #4b5563;
}

.dark .overflow-x-auto::-webkit-scrollbar-thumb:hover {
  background: #6b7280;
}
.no-scrollbar::-webkit-scrollbar {
    display: none;
  }
  .no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
  }
</style>