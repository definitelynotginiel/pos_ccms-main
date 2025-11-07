<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { UserCircle2Icon, Trash2, PlusCircle, CalendarRange, LineChart, Users2Icon, EyeIcon, SearchIcon, CheckCircle, XCircle } from 'lucide-vue-next';
import { ref, onMounted, computed, watch } from 'vue';
import { useToast } from 'vue-toastification';
import StatCard from '@/components/StatCard.vue';
import { debounce } from 'lodash';

const props = defineProps<{
  ccmsUser: {
    data: { encrypted_id: string; id: number; name: string; isActive: number; transaction_code: string; ccmsUser: { name: string }; created_at: string }[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
    from: number;
    to: number;
  };
  totalccmsUser: number;
  totalActive: number;
  totalInactive: number;
  filters: { search?: string };
}>();

// for search
const searchQuery = ref(props.filters.search || "");
const previewUrl = ref<string | null>(null);
const page = usePage();
const toast = useToast();

// Debounced search function
const performSearch = debounce((search) => {
  router.get(route('ccmsuser.index'), 
    { search: search || '' },
    { 
      preserveState: true, 
      replace: true,
      only: ['ccmsUser', 'filters']
    }
  );
}, 300);

// Watch for search changes and trigger server request
watch(searchQuery, (newSearch) => {
  performSearch(newSearch);
});

// for add new
const form = useForm({
  name: '',
  transaction_code: '',
  image: null as File | null,
});

const showModal = ref(false);
const showDeleteModal = ref(false);
const deleteId = ref<number | null>(null);
const deleteUserName = ref('');

function openDeleteModal(user: any) {
  deleteId.value = user.id;
  deleteUserName.value = user.name;
  showDeleteModal.value = true;
}

function confirmDelete() {
  if (deleteId.value) {
    form.delete(route('ccmsuser.destroy', { id: deleteId.value }), {
      onSuccess: () => {
        showDeleteModal.value = false;
        deleteId.value = null;
        deleteUserName.value = '';
        toast.success("User deleted successfully!");
      },
      onError: () => {
        toast.error("Something went wrong!");
      }
    });
  }
}

//for toggle status
function toggleStatus(id: number) {
  form.patch(route('ccmsuser.toggle', { id }), {
    onSuccess: () => {
      toast.success("Status updated!");
    },
    onError: () => {
      toast.error("Something went wrong!");
    }
  });
}

// Add new 
function submit() {
  form.post(route('ccmsuser.store'), {
    onSuccess: () => {
      form.reset();
      form.image = null;
      previewUrl.value = null;

      const fileInput = document.getElementById("file-upload") as HTMLInputElement;
      if (fileInput) {
        fileInput.value = "";
      }

      showModal.value = false;
      toast.success("User created successfully!");
    },
    onError: () => {
      toast.error("Something went wrong!");
    }
  });
}

function handleFileChange(e: Event) {
  const input = e.target as HTMLInputElement;
  if (!input.files || !input.files[0]) {
    form.image = null;
    previewUrl.value = null;
    return;
  }
  const file = input.files[0];
  form.image = file;
  previewUrl.value = URL.createObjectURL(file);
}

function formatDate(dateString: string) {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'CCMS',
    href: '/ccms',
  },
  {
    title: 'Users',
    href: '/#',
  },
];
</script>

<template>
  <Head title="CCMS Users" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <!-- Enhanced Tab Navigation -->
    <div class="border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-black">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <ul class="flex flex-wrap -mb-px text-sm font-medium text-center">
          <li class="me-2">
            <Link :href="route('ccmsuser.index')" 
                  class="inline-flex items-center justify-center p-4 border-b-2 border-transparent rounded-t-lg hover:text-gray-600 hover:border-gray-300 dark:hover:text-gray-300 group transition-colors duration-200"
                  :class="route().current('ccmsuser.*') ? 'text-green-600 border-green-600 dark:text-green-500 dark:border-green-500' : 'text-gray-500 dark:text-gray-400'">
              <UserCircle2Icon class="w-5 h-5 me-2" />
              CCMS Users
            </Link>
          </li>
          <li class="me-2">
            <Link :href="route('ccmstarget.index')" 
                  class="inline-flex items-center justify-center p-4 border-b-2 border-transparent rounded-t-lg hover:text-gray-600 hover:border-gray-300 dark:hover:text-gray-300 group transition-colors duration-200"
                  :class="route().current('ccmstarget.*') ? 'text-green-600 border-green-600 dark:text-green-500 dark:border-green-500' : 'text-gray-500 dark:text-gray-400'">
              <CalendarRange class="w-5 h-5 me-2" />
              CCMS Monthly Target
            </Link>
          </li>
          <li class="me-2">
            <Link :href="route('ccmsrating.index')" 
                  class="inline-flex items-center justify-center p-4 border-b-2 border-transparent rounded-t-lg hover:text-gray-600 hover:border-gray-300 dark:hover:text-gray-300 group transition-colors duration-200"
                  :class="route().current('ccmsrating.*') ? 'text-green-600 border-green-600 dark:text-green-500 dark:border-green-500' : 'text-gray-500 dark:text-gray-400'">
              <LineChart class="w-5 h-5 me-2" />
              CCMS Users Rating
            </Link>
          </li>
        </ul>
      </div>
    </div>

    <div class="min-h-screen bg-gray-50/30 dark:bg-gray-900/30 py-6 px-4 sm:px-6 lg:px-8">
      <!-- Enhanced Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <StatCard 
          title="Total CCMS Users"
          :value="totalccmsUser"
          :icon="Users2Icon"
          border-color="green"
          icon-color="green"
          value-color="green"
        />
        <StatCard 
          title="Active Users"
          :value="totalActive || ccmsUser.data.filter(user => user.isActive).length"
          :icon="CheckCircle"
          border-color="blue"
          icon-color="blue"
          value-color="blue"
        />
        <StatCard 
          title="Inactive Users"
          :value="totalInactive || ccmsUser.data.filter(user => !user.isActive).length"
          :icon="XCircle"
          border-color="red"
          icon-color="red"
          value-color="red"
        />
      </div>

      <!-- Main Content Card -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
        <!-- Header with Search and Actions -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
              <h2 class="text-xl font-bold text-gray-900 dark:text-white">Registered CCMS Users</h2>
              <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Manage CCMS user accounts and status</p>
            </div>
            
            <div class="flex flex-col sm:flex-row items-stretch gap-3 w-full lg:w-auto">
              <!-- Search Bar -->
              <div class="relative flex-1">
                <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input 
                  v-model="searchQuery"
                  type="text"
                  placeholder="Search by name or code..."
                  class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700 placeholder-gray-500 dark:placeholder-gray-400"
                />
              </div>

              <!-- Add User Button -->
              <button
                @click="showModal = true"
                class="inline-flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors duration-200 font-medium"
              >
                <PlusCircle class="w-5 h-5" />
                <span class="hidden sm:inline">Add User</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Table Section -->
        <div class="p-6">
          <div class="overflow-x-auto rounded-xl">
            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-4">
              <div 
                v-for="user in props.ccmsUser.data"
                :key="user.id"
                class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
              >
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ user.name }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 font-mono">{{ user.transaction_code }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                      Added {{ formatDate(user.created_at) }}
                    </p>
                  </div>
                  <button
                    @click="toggleStatus(user.id)"
                    class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium transition-colors duration-200"
                    :class="user.isActive 
                      ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 hover:bg-green-200 dark:hover:bg-green-800' 
                      : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200 hover:bg-red-200 dark:hover:bg-red-800'"
                  >
                    <span class="w-2 h-2 rounded-full mr-1" :class="user.isActive ? 'bg-green-500' : 'bg-red-500'"></span>
                    {{ user.isActive ? 'Active' : 'Inactive' }}
                  </button>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-600">
                  <Link 
                    :href="route('ccmsuser.show', { id: user.encrypted_id })"
                    class="p-2 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-colors duration-200"
                    title="View Details"
                  >
                    <EyeIcon class="w-4 h-4" />
                  </Link>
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
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">User</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Transaction Code</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date Added</th>
                  <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="user in props.ccmsUser.data" :key="user.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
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
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                          {{ user.ccmsUser?.name || 'N/A' }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white font-mono">
                    {{ user.transaction_code }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <button
                      @click="toggleStatus(user.id)"
                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium transition-colors duration-200"
                      :class="user.isActive 
                        ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 hover:bg-green-200 dark:hover:bg-green-800' 
                        : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200 hover:bg-red-200 dark:hover:bg-red-800'"
                    >
                      <span class="w-2 h-2 rounded-full mr-1" :class="user.isActive ? 'bg-green-500' : 'bg-red-500'"></span>
                      {{ user.isActive ? 'Active' : 'Inactive' }}
                    </button>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                    {{ formatDate(user.created_at) }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <div class="flex items-center justify-end gap-2">
                      <Link 
                        :href="route('ccmsuser.show', { id: user.encrypted_id })"
                        class="p-2 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-colors duration-200"
                        title="View Details"
                      >
                        <EyeIcon class="w-4 h-4" />
                      </Link>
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
            <div v-if="props.ccmsUser.data.length === 0" class="text-center py-12">
              <Users2Icon class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No users found</h3>
              <p class="text-gray-600 dark:text-gray-400">
                {{ searchQuery ? 'Try adjusting your search criteria' : 'No CCMS users have been registered yet' }}
              </p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.ccmsUser.data.length > 0" class="mt-6">
            <div class="flex justify-center mb-3">
              <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
                <template v-for="link in props.ccmsUser.links" :key="link.label">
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
                                                    Showing {{ props.ccmsUser.data.length }} of 
                                                    {{ props.ccmsUser.total }} results
                            </div>
                        </div>
          </div>
        </div>
      </div>

      <!-- Add User Modal -->
      <div v-if="showModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50 p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl w-full max-w-md border border-gray-200 dark:border-gray-700">
          <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Add New CCMS User</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Create a new CCMS user account</p>
          </div>
          
          <form @submit.prevent="submit" class="p-6 space-y-4">
            <div class="col-span-full">
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Profile Photo</label>
              <div class="mt-2 flex justify-center rounded-lg border border-dashed border-gray-300 dark:border-gray-600 px-6 py-8 transition-colors duration-200 hover:border-gray-400 dark:hover:border-gray-500">
                <div class="text-center">
                  <svg v-if="!previewUrl" viewBox="0 0 24 24" fill="currentColor" class="mx-auto h-12 w-12 text-gray-400">
                    <path d="M1.5 6a2.25 2.25 0 0 1 2.25-2.25h16.5A2.25 2.25 0 0 1 22.5 6v12a2.25 2.25 0 0 1-2.25 2.25H3.75A2.25 2.25 0 0 1 1.5 18V6ZM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0 0 21 18v-1.94l-2.69-2.689a1.5 1.5 0 0 0-2.12 0l-.88.879.97.97a.75.75 0 1 1-1.06 1.06l-5.16-5.159a1.5 1.5 0 0 0-2.12 0L3 16.061Zm10.125-7.81a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Z" clip-rule="evenodd" fill-rule="evenodd" />
                  </svg>
                  <img v-if="previewUrl" :src="previewUrl" class="w-32 h-32 object-cover rounded-lg mx-auto" />
                  <div class="mt-4 flex text-sm text-gray-600 dark:text-gray-400 justify-center">
                    <label for="file-upload" class="relative cursor-pointer rounded-md bg-white dark:bg-gray-800 font-medium text-green-600 dark:text-green-400 focus-within:outline-none hover:text-green-500">
                      <span>Upload a file</span>
                      <input id="file-upload" type="file" @change="handleFileChange" class="sr-only" accept="image/*" />
                    </label>
                    <p class="pl-1">or drag and drop</p>
                  </div>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">PNG, JPG, GIF up to 10MB</p>
                </div>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">CCMS-Username</label>
              <input 
                v-model="form.name" 
                type="text" 
                required
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:ring-2 focus:ring-green-500 focus:border-transparent transition-colors duration-200"
                placeholder="Enter CCMS Username"
              />
              <div v-if="form.errors.name" class="text-red-500 text-sm mt-1">{{ form.errors.name }}</div>
            </div>

            <div class="flex justify-end gap-3 pt-4">
              <button 
                type="button" 
                @click="showModal = false"
                class="px-4 py-2 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200"
              >
                Cancel
              </button>
              <button 
                type="submit" 
                :disabled="form.processing"
                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ form.processing ? 'Creating...' : 'Create User' }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Delete Confirmation Modal -->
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