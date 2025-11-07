<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { route } from 'ziggy-js';
import { router } from '@inertiajs/vue3';
import { Edit3Icon, Trash2, PlusCircle, SearchCheckIcon, RemoveFormattingIcon, Eye, SearchIcon } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useToast } from 'vue-toastification';
import FormCard from '@/components/FormCard.vue';
import StatCard from '@/components/StatCard.vue';
import { debounce } from 'lodash';

const props = defineProps<{
  productlist: {
    data: { transaction_code: string; created_at: string; id: number; name: string; qty: number; useraddstacklogs: { name: string } }[];
    links: { url: string | null; label: string; active: boolean }[];
  };
  countToday: number;
  filters: { search?: string };
  flash?: {
    error?: string;
    success?: string;
  };
}>();

const product_id = ref('');
const showEditModal = ref(false)
const toast = useToast();

// for search
const searchQuery = ref(props.filters.search || '');

// Debounced search function
const performSearch = debounce((search) => {
  router.get(route('addstack.index'), 
    { search: search || '' },
    { 
      preserveState: true, 
      replace: true,
      only: ['productlist', 'filters'] // Only reload these props
    }
  );
}, 300);

// Watch for search changes and trigger server request
watch(searchQuery, (newSearch) => {
  performSearch(newSearch);
});

function submit() {
  if (product_id.value) {
    router.visit(route('addstack.show', { transactionCode: product_id.value }));
  }
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Add Stock Module',
    href: '/addstack',
  },
];

const editForm = useForm({
  id: null,
  transaction_code: '',
  name: '',
  price: '',
  qty: ''
});

function openEdit(productlist: any) {
  editForm.id = productlist.id,
    editForm.transaction_code = productlist.transaction_code,
    editForm.name = productlist.name,
    editForm.price = productlist.price,
    editForm.qty = productlist.qty
  showEditModal.value = true
}

function updateProduct() {
  editForm.put(route('addstack.update', { id: editForm.id }), {
    onSuccess: () => {
      showEditModal.value = false
      toast.success("Add Stock updated successfully!");
    },
    onError: () => {
      toast.error("Something went wrong!");
    }
  })
}

if (props.flash?.error) {
  toast.error(props.flash.error);
}
if (props.flash?.success) {
  toast.success(props.flash.success);
}
</script>

<template>
  <Head title="Product Add Stock" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="min-h-screen bg-gray-50/30 dark:bg-gray-900/30 py-6 px-4 sm:px-6 lg:px-8">

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Find Product Card -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Find Product</h3>
          <form @submit.prevent="submit" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Enter Product Code</label>
              <input 
                v-model="product_id" 
                type="text" 
                placeholder="XX00XX" 
                class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700 placeholder-gray-500 dark:placeholder-gray-400 transition-colors duration-200"
              />
            </div>
            <div class="flex justify-end gap-3">
              <button 
                type="reset" 
                class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors duration-200"
              >
                Cancel
              </button>
              <button 
                type="submit" 
                class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors duration-200 font-medium"
              >
                Search Product
              </button>
            </div>
          </form>
        </div>
      <div>
        <!-- Daily Stats Card -->
        <StatCard
          title="Daily Stock Additions"
          label="Products Added Today"
          :value="countToday"
          :icon="PlusCircle"
          border-color="orange"
          icon-color="white"
          value-color="green"
        />
      </div>  
      </div>

      <!-- Main Content Card -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
        <!-- Header with Search -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
              <h2 class="text-xl font-bold text-gray-900 dark:text-white">Recent Stock Additions</h2>
              <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Track and manage stock addition records</p>
            </div>
            
            <!-- Search Bar -->
            <div class="relative w-full lg:w-64">
              <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
              <input 
                v-model="searchQuery"
                type="text"
                placeholder="Search products or codes..."
                class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700 placeholder-gray-500 dark:placeholder-gray-400"
              />
            </div>
          </div>
        </div>

        <!-- Table Section -->
        <div class="p-6">
          <div class="overflow-x-auto rounded-xl">
            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-4">
              <div 
                v-for="product in props.productlist.data" 
                :key="product.id"
                class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
              >
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ product.name }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Code: {{ product.transaction_code }}</p>
                  </div>
                  <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 rounded-full text-xs font-medium">
                    {{ product.qty }} added
                  </span>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                  <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Assessed By</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ product.useraddstacklogs?.name ?? 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Date</p>
                    <p class="font-medium text-gray-900 dark:text-white">
                      {{ new Date(product.created_at).toLocaleDateString('en-US', { 
                        month: 'short', 
                        day: 'numeric',
                        year: 'numeric'
                      }) }}
                    </p>
                  </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-600">
                  <button 
                    @click="openEdit(product)" 
                    class="p-2 text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-lg transition-colors duration-200"
                    title="Edit Stock"
                  >
                    <Edit3Icon class="w-4 h-4" />
                  </button>
                </div>
              </div>
            </div>

            <!-- Desktop Table View -->
            <table class="hidden lg:table min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Transaction Code</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Product Name</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Inputted Qty</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Assessed By</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                  <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="product in props.productlist.data" :key="product.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
                  <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                    {{ product.transaction_code }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ product.name }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 rounded-full text-sm font-medium">
                      {{ product.qty }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ product.useraddstacklogs?.name ?? 'N/A' }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ new Date(product.created_at).toLocaleDateString('en-US', { 
                      year: 'numeric', 
                      month: 'long', 
                      day: 'numeric' 
                    }) }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <div class="flex items-center justify-center gap-2">
                      <button 
                        @click="openEdit(product)" 
                        class="p-2 text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-lg transition-colors duration-200"
                        title="Edit Stock"
                      >
                        <Edit3Icon class="w-4 h-4" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div v-if="props.productlist.data.length === 0" class="text-center py-12">
              <PlusCircle class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No stock records found</h3>
              <p class="text-gray-600 dark:text-gray-400">Try adjusting your search or add new stock.</p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.productlist.data.length > 0" class="mt-6">
    <div class="flex justify-center mb-3">
        <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
            <template v-for="link in props.productlist.links" :key="link.label">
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
                                Showing {{ props.productlist.data.length }} of 
                                {{ props.productlist.total }} results
                            </div>
    </div>
</div>
        </div>
      </div>

      <!-- Edit Modal -->
      <div v-if="showEditModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50 p-4">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-xl w-full max-w-md border border-gray-200 dark:border-gray-700">
          <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-white">Update Stock Quantity</h2>
          <form @submit.prevent="updateProduct" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Transaction Code</label>
              <input 
                v-model="editForm.transaction_code" 
                type="text" 
                readonly 
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-gray-100 dark:bg-gray-700 cursor-not-allowed" 
              />
              <div v-if="editForm.errors.transaction_code" class="text-red-500 text-sm mt-1">{{ editForm.errors.transaction_code }}</div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Product Name</label>
              <input 
                v-model="editForm.name" 
                type="text" 
                readonly 
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-gray-100 dark:bg-gray-700 cursor-not-allowed" 
              />
              <div v-if="editForm.errors.name" class="text-red-500 text-sm mt-1">{{ editForm.errors.name }}</div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Enter New Quantity to Add</label>
              <input 
                v-model="editForm.qty" 
                type="number" 
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700" 
              />
              <div v-if="editForm.errors.qty" class="text-red-500 text-sm mt-1">{{ editForm.errors.qty }}</div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
              <button 
                type="button" 
                @click="showEditModal = false" 
                class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors duration-200"
              >
                Cancel
              </button>
              <button 
                type="submit" 
                class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors duration-200 font-medium"
              >
                Update Stock
              </button>
            </div>
          </form>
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