<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3'; // Add router import
import { route } from 'ziggy-js';
import PlaceholderPattern from '../../components/PlaceholderPattern.vue';
import { Edit3Icon, Trash2, PlusCircle, Album, BookCheck, BookXIcon, BookHeart, SearchIcon } from 'lucide-vue-next';
import { ref, computed, watch } from 'vue'; // Remove onMounted, add watch
import { useToast } from 'vue-toastification';
import StatCard from '@/components/StatCard.vue';
import { debounce } from 'lodash'; // Add debounce

const props = defineProps<{
  menus: {
    data: { encrypted_id: string; id: number; name: string; description: string; isActive: number; transaction_code: string; image_url?: string; menusbyUser: { name: string } }[];
    links: { url: string | null; label: string; active: boolean }[];
  };
  totalMenus: number;
  Active: number;
  Inactive: number;
  filters: { search?: string };
}>();

// Initialize search query from props
const searchQuery = ref(props.filters.search || "");

// Debounced search function
const performSearch = debounce((search) => {
  router.get(route('menus.index'), 
    { search: search || '' },
    { 
      preserveState: true, 
      replace: true,
      only: ['menus', 'filters'] // Only reload these props
    }
  );
}, 300);

// Watch for search changes and trigger server request
watch(searchQuery, (newSearch) => {
  performSearch(newSearch);
});

const previewUrl = ref<string | null>(null);
const editPreviewUrl = ref<string | null>(null);

// for add new
const form = useForm({
  name: '',
  description: '',
  image: null as File | null,
});

const showModal = ref(false);
const showEditModal = ref(false)
const showDeleteModal = ref(false);
const deleteId = ref<number | null>(null);
const page = usePage();
const toast = useToast();

// for edit
const editForm = useForm({
  id: null,
  name: '',
  description: '',
  image: null as File | null,
  _method: 'PUT'
});

function openEdit(menus: any) {
  editForm.id = menus.id,
    editForm.name = menus.name,
    editForm.description = menus.description,
    editForm.image = null,
    editPreviewUrl.value = menus.image_url || null;
  showEditModal.value = true
}

function updateCategory() {
  editForm.post(route('menus.update', { id: editForm.id }), {
    onSuccess: () => {
      showEditModal.value = false
      editForm.reset();
      editPreviewUrl.value = null;

      const editFileInput = document.getElementById("edit-file-upload") as HTMLInputElement;
      if (editFileInput) {
        editFileInput.value = "";
      }

      toast.success("Category updated successfully!");
    },
    onError: () => {
      toast.error("Something went wrong!");
    }
  })
}

function handleEditFileChange(e: Event) {
  const input = e.target as HTMLInputElement;
  if (!input.files || !input.files[0]) {
    editForm.image = null;
    return;
  }
  const file = input.files[0];
  editForm.image = file;
  editPreviewUrl.value = URL.createObjectURL(file);
}

// for delete
function openDeleteModal(id: number) {
  deleteId.value = id;
  showDeleteModal.value = true;
}

function confirmDelete() {
  if (deleteId.value) {
    form.delete(route('menus.destroy', { id: deleteId.value }), {
      onSuccess: () => {
        showDeleteModal.value = false;
        deleteId.value = null;
        toast.success("Category deleted successfully!");
      },
      onError: () => {
        toast.error("Something went wrong!");
      }
    });
  }
}

//for toggle status
function toggleStatus(id: number) {
  form.patch(route('menus.toggle', { id }), {
    onSuccess: () => {
      toast.success("Status updated!");
    },
    onError: () => {
      toast.error("Something went wrong!");
    }
  });
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Menus',
    href: '/menus',
  },
];

// Add new 
function submit() {
  form.post(route('menus.store'), {
    onSuccess: () => {
      form.reset();
      form.image = null;
      previewUrl.value = null;

      const fileInput = document.getElementById("file-upload") as HTMLInputElement;
      if (fileInput) {
        fileInput.value = "";
      }

      showModal.value = false;
      toast.success("Category created successfully!");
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
</script>

<template>
  <Head title="Menus" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="min-h-screen bg-gray-50/30 dark:bg-gray-900/30 py-6 px-4 sm:px-6 lg:px-8">
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <StatCard 
          title="Total Menus"
          label="All Categories"
          :value="totalMenus"
          :icon="BookHeart"
          border-color="orange"
          icon-color="green"
          value-color="green"
        />
        <StatCard 
          title="Unavailable Menus"
          label="Inactive Categories"
          :value="Inactive"
          :icon="BookXIcon"
          border-color="orange"
          icon-color="green"
          value-color="red"
        />
        <StatCard 
          title="Available Menus"
          label="Active Categories"
          :value="Active"
          :icon="BookCheck"
          border-color="orange"
          icon-color="green"
          value-color="indigo"
        />
      </div>

      <!-- Main Content Card -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
        <!-- Header with Search and Actions -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
              <h2 class="text-xl font-bold text-gray-900 dark:text-white">Menu Categories</h2>
              <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Manage your menu categories and availability</p>
            </div>
            
            <div class="flex flex-col sm:flex-row items-stretch gap-3 w-full lg:w-auto">
              <!-- Search Bar -->
              <div class="relative flex-1">
                <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input 
                  v-model="searchQuery"
                  type="text"
                  placeholder="Search categories or codes..."
                  class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700 placeholder-gray-500 dark:placeholder-gray-400"
                />
              </div>

              <!-- Add Button -->
              <button
                @click="showModal = true"
                class="inline-flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors duration-200 font-medium"
              >
                <PlusCircle class="w-5 h-5" />
                <span class="hidden sm:inline">Add Category</span>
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
  v-for="menus in props.menus.data" 
  :key="menus.id"
  class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
>
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ menus.name }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Code: {{ menus.transaction_code }}</p>
                  </div>
                  <button
                    @click="toggleStatus(menus.id)"
                    :class="[
                      'px-3 py-1 rounded-full text-xs font-medium transition-colors duration-200 cursor-pointer',
                      menus.isActive 
                        ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300 hover:bg-green-200 dark:hover:bg-green-900/50' 
                        : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300 hover:bg-red-200 dark:hover:bg-red-900/50'
                    ]"
                  >
                    {{ menus.isActive ? 'Active' : 'Inactive' }}
                  </button>
                </div>
                
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4 line-clamp-2">
                  {{ menus.description }}
                </p>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-600">
                  <button 
                    @click="openEdit(menus)" 
                    class="p-2 text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-lg transition-colors duration-200"
                    title="Edit Category"
                  >
                    <Edit3Icon class="w-4 h-4" />
                  </button>
                  <button 
                    @click="openDeleteModal(menus.id)" 
                    class="p-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors duration-200"
                    title="Delete Category"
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
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Code</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Name</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Description</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                  <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="menus in props.menus.data" :key="menus.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
                  <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                    {{ menus.transaction_code }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ menus.name }}
                  </td>
                  <td class="px-6 py-4 text-sm text-gray-900 dark:text-white max-w-xs">
                    <p class="truncate" :title="menus.description">
                      {{ menus.description }}
                    </p>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <button
                      @click="toggleStatus(menus.id)"
                      :class="[
                        'px-3 py-1 rounded-full text-xs font-medium transition-colors duration-200 cursor-pointer',
                        menus.isActive 
                          ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300 hover:bg-green-200 dark:hover:bg-green-900/50' 
                          : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300 hover:bg-red-200 dark:hover:bg-red-900/50'
                      ]"
                    >
                      {{ menus.isActive ? 'Active' : 'Inactive' }}
                    </button>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <div class="flex items-center justify-center gap-2">
                      <button 
                        @click="openEdit(menus)" 
                        class="p-2 text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-lg transition-colors duration-200"
                        title="Edit Category"
                      >
                        <Edit3Icon class="w-4 h-4" />
                      </button>
                      <button 
                        @click="openDeleteModal(menus.id)" 
                        class="p-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors duration-200"
                        title="Delete Category"
                      >
                        <Trash2 class="w-4 h-4" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div v-if="props.menus.data.length === 0" class="text-center py-12">
              <BookHeart class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No categories found</h3>
              <p class="text-gray-600 dark:text-gray-400">Try adjusting your search or add a new category.</p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.menus.data.length > 0" class="mt-6">
    <div class="flex justify-center mb-3">
        <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
            <template v-for="link in props.menus.links" :key="link.label">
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
    
    <!-- Page info - Centered below buttons -->
    <div class="text-center">
       <div class="text-sm text-gray-700 dark:text-gray-300 font-medium">
                                Showing {{ props.menus.data.length }} of 
                                {{ props.menus.total }} results
                            </div>
    </div>
</div>
        </div>
      </div>

      <!-- Add Modal -->
      <div v-if="showModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50 p-4">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-xl w-full max-w-md border border-gray-200 dark:border-gray-700">
          <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-white">Create Category</h2>
          <form @submit.prevent="submit" class="space-y-4">
            <!-- Image Upload Section -->
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category Image</label>
              <div class="flex justify-center rounded-lg border border-dashed border-gray-300 dark:border-gray-600 px-6 py-8">
                <div class="text-center">
                  <svg v-if="!previewUrl" viewBox="0 0 24 24" fill="currentColor" class="mx-auto size-12 text-gray-400">
                    <path d="M1.5 6a2.25 2.25 0 0 1 2.25-2.25h16.5A2.25 2.25 0 0 1 22.5 6v12a2.25 2.25 0 0 1-2.25 2.25H3.75A2.25 2.25 0 0 1 1.5 18V6ZM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0 0 21 18v-1.94l-2.69-2.689a1.5 1.5 0 0 0-2.12 0l-.88.879.97.97a.75.75 0 1 1-1.06 1.06l-5.16-5.159a1.5 1.5 0 0 0-2.12 0L3 16.061Zm10.125-7.81a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Z" clip-rule="evenodd" fill-rule="evenodd" />
                  </svg>
                  <img v-if="previewUrl" :src="previewUrl" class="w-32 h-32 object-cover rounded mx-auto" />
                  <div class="mt-4 flex text-sm text-gray-600 dark:text-gray-400 justify-center">
                    <label for="file-upload" class="relative cursor-pointer rounded-md font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-500">
                      <span>Upload a file</span>
                      <input id="file-upload" type="file" @change="handleFileChange" class="sr-only" />
                    </label>
                  </div>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">PNG, JPG, GIF up to 10MB</p>
                </div>
              </div>
              <div v-if="form.errors.image" class="text-red-500 text-sm mt-1">{{ form.errors.image }}</div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category Name</label>
              <input v-model="form.name" type="text" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700" />
              <div v-if="form.errors.name" class="text-red-500 text-sm mt-1">{{ form.errors.name }}</div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
              <textarea v-model="form.description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700"></textarea>
              <div v-if="form.errors.description" class="text-red-500 text-sm mt-1">{{ form.errors.description }}</div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
              <button type="button" @click="showModal = false" class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors duration-200">Cancel</button>
              <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors duration-200 font-medium disabled:opacity-50 disabled:cursor-not-allowed">
                {{ form.processing ? 'Creating...' : 'Create Category' }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Edit Modal -->
      <div v-if="showEditModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50 p-4">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-xl w-full max-w-md border border-gray-200 dark:border-gray-700">
          <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-white">Edit Category</h2>
          <form @submit.prevent="updateCategory" class="space-y-4">
            <!-- Image Upload Section for Edit -->
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category Image</label>
              <div class="flex justify-center rounded-lg border border-dashed border-gray-300 dark:border-gray-600 px-6 py-8">
                <div class="text-center">
                  <svg v-if="!editPreviewUrl" viewBox="0 0 24 24" fill="currentColor" class="mx-auto size-12 text-gray-400">
                    <path d="M1.5 6a2.25 2.25 0 0 1 2.25-2.25h16.5A2.25 2.25 0 0 1 22.5 6v12a2.25 2.25 0 0 1-2.25 2.25H3.75A2.25 2.25 0 0 1 1.5 18V6ZM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0 0 21 18v-1.94l-2.69-2.689a1.5 1.5 0 0 0-2.12 0l-.88.879.97.97a.75.75 0 1 1-1.06 1.06l-5.16-5.159a1.5 1.5 0 0 0-2.12 0L3 16.061Zm10.125-7.81a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Z" clip-rule="evenodd" fill-rule="evenodd" />
                  </svg>
                  <img v-if="editPreviewUrl" :src="editPreviewUrl" class="w-32 h-32 object-cover rounded mx-auto" />
                  <div class="mt-4 flex text-sm text-gray-600 dark:text-gray-400 justify-center">
                    <label for="edit-file-upload" class="relative cursor-pointer rounded-md font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-500">
                      <span>Upload a file</span>
                      <input id="edit-file-upload" type="file" @change="handleEditFileChange" class="sr-only" />
                    </label>
                  </div>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">PNG, JPG, GIF up to 10MB</p>
                </div>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category Name</label>
              <input v-model="editForm.name" type="text" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700" />
              <div v-if="editForm.errors.name" class="text-red-500 text-sm mt-1">{{ editForm.errors.name }}</div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
              <textarea v-model="editForm.description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700"></textarea>
              <div v-if="editForm.errors.description" class="text-red-500 text-sm mt-1">{{ editForm.errors.description }}</div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
              <button type="button" @click="showEditModal = false" class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors duration-200">Cancel</button>
              <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors duration-200 font-medium">Update Category</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50 p-4">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-xl w-full max-w-sm border border-gray-200 dark:border-gray-700">
          <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-white">Confirm Delete</h2>
          <p class="text-gray-600 dark:text-gray-400 mb-6">Are you sure you want to delete this category? This action cannot be undone.</p>
          <div class="flex justify-end gap-3">
            <button @click="showDeleteModal = false" class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors duration-200">Cancel</button>
            <button @click="confirmDelete" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors duration-200">Delete</button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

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