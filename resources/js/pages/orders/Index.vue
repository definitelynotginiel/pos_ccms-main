<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { route } from 'ziggy-js';
import { type BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';
import StatCard from '@/components/StatCard.vue';
import SalesCard from '@/components/SalesCard.vue';
import { debounce } from 'lodash'; // Add debounce

// --- Props ---
const props = defineProps<{ 
  orders: {
    data: Order[];
    links: { url: string | null; label: string; active: boolean }[];
  };
  stats: { pendingOrders: number, dailySales: number, assessedToday: number } 
  filters: { search?: string };
  userRole?: string;
}>();

// Icons
import { LucideMessageCircleWarning, BanknoteIcon, ActivityIcon, SearchIcon, EyeIcon, RefreshCwIcon } from 'lucide-vue-next';

// Toast (optional)
import { useToast } from 'vue-toastification';

// --- Types ---
type Order = {
  id: number;
  transaction_code: string;
  name: string;
  qty: number;
  total_amount: number;
  user?: { name: string };
  created_at: string;
  status?: 'pending' | 'paid' | 'cancelled';
};



// --- Breadcrumbs ---
const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Manage Orders', href: '/orders' },
];

const toast = useToast();

const isAdmin = computed(() => props.userRole === 'admin');

// --- Search ---
// Initialize search query from props
const searchQuery = ref(props.filters.search || "");



// Debounced search function
const performSearch = debounce((search) => {
  router.get(route('orders.index'), 
    { search: search || '' },
    { 
      preserveState: true, 
      replace: true,
    }
  );
}, 300);

// Watch for search changes and trigger server request
watch(searchQuery, (newSearch) => {
  performSearch(newSearch);
});

const fetchOrders = async () => {
  router.reload({ only: ['orders'] });
  
};

let intervalId: number;

onMounted(() => {
  intervalId = setInterval(fetchOrders, 5000); // every 5 seconds
});

onUnmounted(() => {
  clearInterval(intervalId);
});


</script>

<template>
  <Head title="Orders" />

  <AppLayout :breadcrumbs="breadcrumbs" :pending-orders="props.stats.pendingOrders">
    <div class="min-h-screen bg-gray-50/30 dark:bg-gray-900/30 py-6 px-4 sm:px-6 lg:px-8">
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <SalesCard 
          title="Daily Sales"
          :value="props.stats.dailySales"
          :icon="BanknoteIcon"
          border-color="orange"
          icon-color="green"
          value-color="green"
        />

        <StatCard 
          class
          title="Pending Orders"
          label="Awaiting Processing"
          :value="props.stats.pendingOrders"
          :icon="LucideMessageCircleWarning"
          border-color="orange"
          icon-color="green"
          value-color="yellow"
        />
        
        <StatCard 
          title="Assessed Today"
          label="Orders Processed"
          :value="props.stats.assessedToday"
          :icon="ActivityIcon"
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
              <h2 class="text-xl font-bold text-gray-900 dark:text-white">Recent Orders</h2>
              <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Auto-refreshes every 5 seconds</p>
            </div>
            
            <div class="flex flex-col sm:flex-row items-stretch gap-3 w-full lg:w-auto">
              <!-- Search Bar -->
              <div class="relative flex-1">
                <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input 
                  v-model="searchQuery"
                  type="text"
                  placeholder="Search orders, codes..."
                  class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700 placeholder-gray-500 dark:placeholder-gray-400"
                />
              </div>

              <!-- Action Buttons -->
              <div class="flex items-center gap-3">
                <!-- Refresh Button -->
                <button
                  @click="handleRefresh"
                  :disabled="isRefreshing"
                  class="inline-flex items-center justify-center gap-2 bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors duration-200 font-medium disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  <RefreshCwIcon class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" />
                  <span class="hidden sm:inline">Refresh</span>
                </button>

                <!-- View Daily Sales Button (Admin Only) -->
                <Link
                  v-if="isAdmin"
                  :href="route('orders.daily-sales')"
                  class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors duration-200 font-medium"
                >
                  <BanknoteIcon class="w-4 h-4" />
                  <span class="hidden sm:inline">Daily Sales</span>
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- Table Section -->
        <div class="p-6">
          <div class="overflow-x-auto rounded-xl">
            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-4">
              <div 
                v-for="order in props.orders.data"
                :key="order.id"
                class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
              >
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ order.transaction_code }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                      By: {{ order.user?.name ?? 'KIOSK' }}
                    </p>
                  </div>
                  <span
                    :class="{
                      'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300': order.status === 'pending',
                      'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300': order.status === 'paid',
                      'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300': order.status === 'cancelled',
                      'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300': !order.status
                    }"
                    class="px-3 py-1 rounded-full text-xs font-medium"
                  >
                    {{ order.status ?? 'pending' }}
                  </span>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                  <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Total Amount</p>
                    <p class="font-semibold text-gray-900 dark:text-white">₱{{ order.total_amount }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Date</p>
                    <p class="font-medium text-gray-900 dark:text-white">
                      {{ new Date(order.created_at).toLocaleDateString('en-US', { 
                        month: 'short', 
                        day: 'numeric',
                        year: 'numeric'
                      }) }}
                    </p>
                  </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-600">
                  <Link 
                    :href="route('orders.show', order.id)"
                    class="inline-flex items-center gap-2 px-3 py-1 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-colors duration-200"
                  >
                    <EyeIcon class="w-4 h-4" />
                  </Link>
                </div>
              </div>
            </div>

            <!-- Desktop Table View -->
            <table class="hidden lg:table min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Transaction Code</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Amount</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Assessed By</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Processed By</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                  <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="order in props.orders.data" :key="order.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
                  <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                    {{ order.transaction_code }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    ₱{{ order.total_amount }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ order.user?.name ?? 'KIOSK' }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ order.updated_by?.name ?? 'N/A' }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ new Date(order.created_at).toLocaleDateString('en-US', { 
                      year: 'numeric', 
                      month: 'short', 
                      day: 'numeric' 
                    }) }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span
                      :class="{
                        'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300': order.status === 'pending',
                        'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300': order.status === 'paid',
                        'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300': order.status === 'cancelled',
                        'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300': !order.status
                      }"
                      class="px-3 py-1 rounded-full text-xs font-medium"
                    >
                      {{ order.status ?? 'pending' }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <Link 
                      :href="route('orders.show', order.id)"
                      class="inline-flex items-center gap-2 px-3 py-1 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-colors duration-200"
                    >
                      <EyeIcon class="w-4 h-4" />
                    </Link>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div v-if="props.orders.data.length === 0" class="text-center py-12">
              <ActivityIcon class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No orders found</h3>
              <p class="text-gray-600 dark:text-gray-400">
                {{ searchQuery ? 'Try adjusting your search criteria' : 'No orders have been placed yet' }}
              </p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.orders.data.length > 0" class="mt-6">
            <div class="flex justify-center mb-3">
                  <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
                      <template v-for="link in props.orders.links" :key="link.label">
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
                    Showing {{ props.orders.data.length }} of 
                    {{ props.orders.total }} results
                </div>
            </div>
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