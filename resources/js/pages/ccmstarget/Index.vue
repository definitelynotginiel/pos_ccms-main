<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { UserCircle2Icon, Trash2, PlusCircle, CalendarRange, LineChart, Edit3Icon, Eye, ActivitySquareIcon, ActivityIcon, SearchIcon, Target, TrendingUp, DollarSign } from 'lucide-vue-next';
import { ref, onMounted, computed, watch } from 'vue';
import { useToast } from 'vue-toastification';
import StatCard from '@/components/StatCard.vue';
import SalesCard from '@/components/SalesCard.vue';
import { debounce } from 'lodash';

const props = defineProps<{
  ccmstarget: {
    data: {  
      encrypted_id: string; 
      id: number; 
      month: string; 
      year: string; 
      isAchieved: number; 
      transaction_code: string; 
      target: number; 
      actual_income: number; 
      ccmsUser: { name: string } 
    }[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
    from: number;
    to: number;
  };
  count: number;
  targetAmount: number;
  monthlysales: number;
  filters: { search?: string };
}>();

// for search
const searchQuery = ref(props.filters.search || "");
const page = usePage();
const toast = useToast();

// Debounced search function
const performSearch = debounce((search) => {
  router.get(route('ccmstarget.index'), 
    { search: search || '' },
    { 
      preserveState: true, 
      replace: true,
      only: ['ccmstarget', 'filters']
    }
  );
}, 300);

// Watch for search changes and trigger server request
watch(searchQuery, (newSearch) => {
  performSearch(newSearch);
});

// for add new
const form = useForm({
  month: '',
  target: '',
});

const showModal = ref(false);
const showDeleteModal = ref(false);
const showEditModal = ref(false);
const deleteId = ref<number | null>(null);
const deleteTargetMonth = ref('');

// for edit
const editForm = useForm({
  id: null,
  month: '',
  target: '',
  actual_income: '',
});

function openDeleteModal(target: any) {
  deleteId.value = target.id;
  deleteTargetMonth.value = target.month;
  showDeleteModal.value = true;
}

function confirmDelete() {
  if (deleteId.value) {
    form.delete(route('ccmstarget.destroy', { id: deleteId.value }), {
      onSuccess: () => {
        showDeleteModal.value = false;
        deleteId.value = null;
        deleteTargetMonth.value = '';
        toast.success("Target deleted successfully!");
      },
      onError: () => {
        toast.error("Something went wrong!");
      }
    });
  }
}

//for toggle status
function toggleStatus(id: number) {
  form.patch(route('ccmstarget.toggle', { id }), {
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
  form.post(route('ccmstarget.store'), {
    onSuccess: () => {
      form.reset();
      showModal.value = false;
      toast.success("Target created successfully!");
    },
    onError: () => {
      toast.error("Something went wrong!");
    }
  });
}

function openEdit(target: any) {
  editForm.id = target.id;
  editForm.month = target.month;
  editForm.target = target.target;
  editForm.actual_income = target.actual_income || '';
  showEditModal.value = true;
}

function updateTarget() {
  editForm.put(route('ccmstarget.update', { id: editForm.id }), {
    onSuccess: () => {
      showEditModal.value = false;
      toast.success("Target updated successfully!");
    },
    onError: () => {
      toast.error("Something went wrong!");
    }
  });
}

function formatCurrency(amount: number) {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP'
  }).format(amount);
}

function formatMonthYear(monthString: string) {
  if (!monthString) return '';
  const date = new Date(monthString + '-01');
  return date.toLocaleDateString('en-US', { 
    year: 'numeric', 
    month: 'long' 
  });
}

function getProgressPercentage(target: number, actual: number) {
  if (!target || !actual) return 0;
  return Math.min((actual / target) * 100, 100);
}

function getStatusColor(target: number, actual: number) {
  const percentage = getProgressPercentage(target, actual);
  if (percentage >= 100) return 'green';
  if (percentage >= 75) return 'blue';
  if (percentage >= 50) return 'yellow';
  return 'red';
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'CCMS',
    href: '/ccms',
  },
  {
    title: 'CCMS Monthly Target',
    href: '/ccmstarget',
  },
];
</script>

<template>
  <Head title="CCMS Monthly Target" />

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
        <SalesCard 
          title="This Month's Target"
          :value="targetAmount"
          :icon="Target"
          border-color="blue"
          icon-color="blue"
          value-color="blue"
          :formatter="formatCurrency"
        />
        
        <SalesCard 
          title="Current Month Sales"
          :value="monthlysales"
          :icon="DollarSign"
          border-color="green"
          icon-color="green"
          value-color="green"
          :formatter="formatCurrency"
        />
        
        <StatCard 
          title="Total Target Months"
          :value="count"
          :icon="CalendarRange"
          border-color="purple"
          icon-color="purple"
          value-color="purple"
        />

        
      </div>

      <!-- Information Banner -->
      <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-2xl p-6 mb-6 text-white shadow-lg">
        <div class="flex flex-col md:flex-row items-center justify-between">
          <div class="text-center md:text-left mb-4 md:mb-0">
            <h2 class="text-xl font-bold">Czaeyra's Core Metrics System</h2>
            <p class="text-blue-100 mt-2 max-w-2xl">
              Achieve monthly revenue targets to unlock staff salary increases based on performance ratings.
              Track progress and manage targets efficiently.
            </p>
          </div>
          <div class="bg-white/20 rounded-lg px-4 py-2">
            <div class="text-sm font-semibold">Current Progress</div>
            <div class="text-2xl font-bold">
              {{ targetAmount > 0 ? Math.round((monthlysales / targetAmount) * 100) : 0 }}%
            </div>
          </div>
        </div>
      </div>

      <!-- Main Content Card -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
        <!-- Header with Search and Actions -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
              <h2 class="text-xl font-bold text-gray-900 dark:text-white">Monthly Revenue Targets</h2>
              <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Manage and track monthly revenue targets</p>
            </div>
            
            <div class="flex flex-col sm:flex-row items-stretch gap-3 w-full lg:w-auto">
              <!-- Search Bar -->
              <div class="relative flex-1">
                <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input 
                  v-model="searchQuery"
                  type="text"
                  placeholder="Search by month or code..."
                  class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 dark:focus:ring-green-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700 placeholder-gray-500 dark:placeholder-gray-400"
                />
              </div>

              <!-- Add Target Button -->
              <button
                @click="showModal = true"
                class="inline-flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors duration-200 font-medium"
              >
                <PlusCircle class="w-5 h-5" />
                <span class="hidden sm:inline">Add Target</span>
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
                v-for="target in props.ccmstarget.data"
                :key="target.id"
                class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
              >
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ formatMonthYear(target.month) }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 font-mono">{{ target.transaction_code }}</p>
                    <div class="mt-2 space-y-1">
                      <div class="flex justify-between text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Target:</span>
                        <span class="font-medium text-gray-900 dark:text-white">{{ formatCurrency(target.target) }}</span>
                      </div>
                      <div class="flex justify-between text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Actual:</span>
                        <span class="font-medium" :class="target.actual_income >= target.target ? 'text-green-600 dark:text-green-400' : 'text-orange-600 dark:text-orange-400'">
                          {{ formatCurrency(target.actual_income || 0) }}
                        </span>
                      </div>
                    </div>
                  </div>
                  <div class="text-right">
                    
                    <button
                      @click="toggleStatus(target.id)"
                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium transition-colors duration-200"
                      :class="target.actual_income >= target.target 
                        ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 hover:bg-green-200 dark:hover:bg-green-800' 
                        : 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200 hover:bg-orange-200 dark:hover:bg-orange-800'"
                    >
                      <span class="w-2 h-2 rounded-full mr-1" :class="target.actual_income >= target.target ? 'bg-green-500' : 'bg-orange-500'"></span>
                      {{ target.actual_income >= target.target ? 'Achieved' : 'In Progress' }}
                    </button>
                  </div>
                </div>

                <!-- Progress Bar -->
                <div class="mt-3">
                  <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400 mb-1">
                    <span>Progress</span>
                    <span>{{ Math.round(getProgressPercentage(target.target, target.actual_income)) }}%</span>
                  </div>
                  <div class="w-full bg-gray-200 justify-left dark:bg-gray-600 rounded-full h-2">
                    <div class="h-2 rounded-full transition-colors duration-200"
                         :class="getStatusColor(target.target, target.actual_income) === 'green' ? 'bg-green-500' : 
                                 getStatusColor(target.target, target.actual_income) === 'blue' ? 'bg-blue-500' : 
                                 getStatusColor(target.target, target.actual_income) === 'yellow' ? 'bg-yellow-500' : 'bg-red-500'"
                         :style="{ width: getProgressPercentage(target.target, target.actual_income) + '%' }">
                    </div>
                  </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-600">
                  <button 
                    @click="openEdit(target)"
                    class="p-2 text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-lg transition-colors duration-200"
                    title="Edit Target"
                  >
                    <Edit3Icon class="w-4 h-4" />
                  </button>
                  <button 
                    @click="openDeleteModal(target)"
                    class="p-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors duration-200"
                    title="Delete Target"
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
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Month/Year</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Transaction Code</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Target Revenue</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actual Revenue</th>
                  <th class="px-6py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Progress</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                  <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="target in props.ccmstarget.data" :key="target.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                      {{ formatMonthYear(target.month) }}
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white font-mono">
                    {{ target.transaction_code }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                    {{ formatCurrency(target.target) }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"
                      :class="target.actual_income >= target.target ? 'text-green-600 dark:text-green-400' : 'text-orange-600 dark:text-orange-400'">
                    {{ formatCurrency(target.actual_income || 0) }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center gap-3">
                      <span class="text-xs font-medium text-gray-600 dark:text-gray-400 min-w-8">
                        {{ Math.round(getProgressPercentage(target.target, target.actual_income)) }}%
                      </span>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <button
                      @click="toggleStatus(target.id)"
                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium transition-colors duration-200"
                      :class="target.actual_income >= target.target 
                        ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 hover:bg-green-200 dark:hover:bg-green-800' 
                        : 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200 hover:bg-orange-200 dark:hover:bg-orange-800'"
                    >
                      <span class="w-2 h-2 rounded-full mr-1" :class="target.actual_income >= target.target ? 'bg-green-500' : 'bg-orange-500'"></span>
                      {{ target.actual_income >= target.target ? 'Achieved' : 'In Progress' }}
                    </button>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <div class="flex items-center justify-end gap-2">
                      <button 
                        @click="openEdit(target)"
                        class="p-2 text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-lg transition-colors duration-200"
                        title="Edit Target"
                      >
                        <Edit3Icon class="w-4 h-4" />
                      </button>
                      <button 
                        @click="openDeleteModal(target)"
                        class="p-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors duration-200"
                        title="Delete Target"
                      >
                        <Trash2 class="w-4 h-4" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div v-if="props.ccmstarget.data.length === 0" class="text-center py-12">
              <Target class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No targets found</h3>
              <p class="text-gray-600 dark:text-gray-400">
                {{ searchQuery ? 'Try adjusting your search criteria' : 'No monthly targets have been set yet' }}
              </p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.ccmstarget.data.length > 0" class="mt-6">
            <div class="flex justify-center mb-3">
              <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
                <template v-for="link in props.ccmstarget.links" :key="link.label">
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
                Showing {{ props.ccmstarget.data.length }} of 
                {{ props.ccmstarget.total }} results
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Add Target Modal -->
      <div v-if="showModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50 p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl w-full max-w-md border border-gray-200 dark:border-gray-700">
          <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Set New Monthly Target</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Create a new revenue target for a specific month</p>
          </div>
          
          <form @submit.prevent="submit" class="p-6 space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Month</label>
              <input 
                v-model="form.month" 
                type="month" 
                required
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent transition-colors duration-200"
              />
              <div v-if="form.errors.month" class="text-red-500 text-sm mt-1">{{ form.errors.month }}</div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Target Revenue (₱)</label>
              <input 
                v-model="form.target" 
                type="number" 
                required
                min="0"
                step="0.01"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:ring-2 focus:ring-green-500 focus:border-transparent transition-colors duration-200"
                placeholder="Enter target amount"
              />
              <div v-if="form.errors.target" class="text-red-500 text-sm mt-1">{{ form.errors.target }}</div>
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
                {{ form.processing ? 'Creating...' : 'Create Target' }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Edit Target Modal -->
      <div v-if="showEditModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50 p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl w-full max-w-md border border-gray-200 dark:border-gray-700">
          <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Update Monthly Target</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Update target and actual revenue data</p>
          </div>
          
          <form @submit.prevent="updateTarget" class="p-6 space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Month</label>
              <input 
                v-model="editForm.month" 
                type="month" 
                required
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent transition-colors duration-200"
              />
              <div v-if="editForm.errors.month" class="text-red-500 text-sm mt-1">{{ editForm.errors.month }}</div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Target Revenue (₱)</label>
              <input 
                v-model="editForm.target" 
                type="number" 
                required
                min="0"
                step="0.01"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent transition-colors duration-200"
              />
              <div v-if="editForm.errors.target" class="text-red-500 text-sm mt-1">{{ editForm.errors.target }}</div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Actual Revenue (₱)</label>
              <input 
                v-model="editForm.actual_income" 
                type="number" 
                min="0"
                step="0.01"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent transition-colors duration-200"
                placeholder="Enter actual revenue"
              />
              <div v-if="editForm.errors.actual_income" class="text-red-500 text-sm mt-1">{{ editForm.errors.actual_income }}</div>
            </div>

            <div class="flex justify-end gap-3 pt-4">
              <button 
                type="button" 
                @click="showEditModal = false"
                class="px-4 py-2 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200"
              >
                Cancel
              </button>
              <button 
                type="submit" 
                :disabled="editForm.processing"
                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ editForm.processing ? 'Updating...' : 'Update Target' }}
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
            Are you sure you want to delete the target for <span class="font-semibold text-gray-900 dark:text-white">{{ deleteTargetMonth }}</span>? This action cannot be undone.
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
              Delete Target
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