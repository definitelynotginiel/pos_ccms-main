<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { route } from 'ziggy-js';
import { type BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';

// Icons
import { 
  BanknoteIcon, 
  ShoppingCartIcon,
  TrendingUpIcon,
  TrendingDownIcon,
  CalendarIcon,
  ChevronLeftIcon,
  ChevronRightIcon,
  DownloadIcon,
  EyeIcon,
  ArrowLeftIcon,
  UserIcon,
  TrophyIcon,
  XIcon,
  ReceiptIcon
} from 'lucide-vue-next';

// Types
type Order = {
  id: number;
  transaction_code: string;
  total_amount: number;
  user?: { name: string };
  created_at: string;
  status: string;
  encrypted_id?: string;
  updated_by?: { name: string };
  original_amount?: number;
  discount_type?: string;
  discount_value?: number;
  discount_amount?: number;
};

type Paginated<T> = {
  data: T[];
  links: { url: string | null; label: string; active: boolean; per_page: number; total: number; }[];
  
};

type Stats = {
  today: {
    date: string;
    total_sales: number;
    order_count: number;
    average_order: number;
  };
  previous_day: {
    date: string;
    total_sales: number;
    order_count: number;
    average_order: number;
  };
  comparison: {
    sales_change: number;
    orders_change: number;
  };
};

type UserStats = {
  user_name: string;
  total_amount: number;
  order_count: number;
  average_order: number;
};

// Props
const props = defineProps<{
  sales: Paginated<Order>;
  stats: Stats;
  filters: {
    date: string;
  };
  userRole?: string;
}>();

console.log('DailySales props:', props); // Debug log

// Breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Orders', href: '/orders' },
  { title: 'Daily Sales', href: '/orders/daily-sales' },
];

// Date navigation
const selectedDate = ref(props.filters.date);

const navigateDate = (direction: 'prev' | 'next' | 'today') => {
  const current = new Date(selectedDate.value);
  
  switch (direction) {
    case 'prev':
      current.setDate(current.getDate() - 1);
      break;
    case 'next':
      current.setDate(current.getDate() + 1);
      break;
    case 'today':
      current.setTime(Date.now());
      break;
  }
  
  selectedDate.value = current.toISOString().split('T')[0];
  loadSalesForDate();
};

const loadSalesForDate = () => {
  router.get(route('orders.daily-sales'), { date: selectedDate.value }, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  });
};

// Format date for display
const formattedDate = computed(() => {
  const date = new Date(selectedDate.value);
  const today = new Date();
  const yesterday = new Date(today);
  yesterday.setDate(yesterday.getDate() - 1);
  
  if (date.toDateString() === today.toDateString()) {
    return 'Today';
  } else if (date.toDateString() === yesterday.toDateString()) {
    return 'Yesterday';
  } else {
    return date.toLocaleDateString('en-US', { 
      weekday: 'long', 
      year: 'numeric', 
      month: 'long', 
      day: 'numeric' 
    });
  }
});

// Check if selected date is today
const isToday = computed(() => {
  const today = new Date().toDateString();
  const selected = new Date(selectedDate.value).toDateString();
  return today === selected;
});

// Calculate user statistics
const userStats = computed(() => {
  const userMap = new Map();
  
  props.sales.data.forEach(sale => {
    const userName = sale.user?.name || 'KIOSK';
    const total = Number(sale.total_amount) || 0;
    const current = userMap.get(userName) || {
      user_name: userName,
      total_amount: 0,
      order_count: 0,
      average_order: 0
    };
    
    current.total_amount += total;
    current.order_count += 1;
    current.average_order = current.total_amount / current.order_count;
    
    userMap.set(userName, current);
  });
  
  // Convert to array and sort by total amount (descending)
  return Array.from(userMap.values())
    .sort((a, b) => b.total_amount - a.total_amount);
});

// Get top performer
const topPerformer = computed(() => {
  return userStats.value.length > 0 ? userStats.value[0] : null;
});

// Calculate total from all users for percentage calculation
const totalAllUsers = computed(() => {
  return userStats.value.reduce((sum, user) => sum + user.total_amount, 0);
});

// Modal state
const showModal = ref(false);
const selectedOrder = ref<Order | null>(null);
const orderItems = ref<any[]>([]);
const loadingItems = ref(false);

const openOrderModal = async (order: Order) => {
  selectedOrder.value = order;
  showModal.value = true;
  loadingItems.value = true;

  try {
    // Fetch order items from backend via Inertia or Axios
    const response = await fetch(route('orders.items', order.encrypted_id || order.id));
    const data = await response.json();
    orderItems.value = data.items;
  } catch (error) {
    console.error('Failed to load order items:', error);
    orderItems.value = [];
  } finally {
    loadingItems.value = false;
  }
};

const closeModal = () => {
  showModal.value = false;
  selectedOrder.value = null;
  orderItems.value = [];
};

// Handle swipe for mobile
const touchStartX = ref(0);
const touchEndX = ref(0);

const handleTouchStart = (e: TouchEvent) => {
  touchStartX.value = e.changedTouches[0].screenX;
};

const handleTouchEnd = (e: TouchEvent) => {
  touchEndX.value = e.changedTouches[0].screenX;
  handleSwipe();
};

const handleSwipe = () => {
  const swipeThreshold = 50;
  const diff = touchStartX.value - touchEndX.value;

  if (Math.abs(diff) > swipeThreshold) {
    if (diff > 0) {
      navigateDate('next');
    } else {
      navigateDate('prev');
    }
  }
};
</script>

<template>
  <Head title="Daily Sales" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="min-h-screen bg-gradient-to-br from-gray-50/80 to-blue-50/30 dark:from-gray-900 dark:to-gray-800/50 py-4 sm:py-8 px-3 sm:px-4 lg:px-8">
      
      <!-- Header Section -->
      <div class="mb-6 sm:mb-10">
        <!-- Date Navigation -->
        <div 
          class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-2xl shadow-lg border border-gray-100/50 dark:border-gray-700/50 p-4 sm:p-6"
          @touchstart="handleTouchStart"
          @touchend="handleTouchEnd"
        >
          <div class="flex flex-col sm:flex-row items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 w-full sm:w-auto justify-between sm:justify-start">
              <button
                @click="navigateDate('prev')"
                class="p-2 sm:p-3 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl transition colors duration-200 hover:shadow-md flex-shrink-0"
              >
                <ChevronLeftIcon class="w-4 h-4 sm:w-5 sm:h-5 text-gray-600 dark:text-gray-400" />
              </button>
            
              <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 text-center sm:text-left">
                <div class="flex items-center gap-2 justify-center sm:justify-start">
                  <div class="p-1.5 sm:p-2 bg-green-100 dark:bg-green-900/40 rounded-lg flex-shrink-0">
                    <CalendarIcon class="w-4 h-4 sm:w-5 sm:h-5 text-green-600 dark:text-green-400" />
                  </div>
                  <span class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white truncate max-w-[150px] sm:max-w-none">
                    {{ formattedDate }}
                  </span>
                </div>
                <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 sm:px-3 py-1 rounded-lg font-medium hidden sm:block">
                  {{ selectedDate }}
                </span>
              </div>

              <button
                @click="navigateDate('next')"
                :disabled="isToday"
                class="p-2 sm:p-3 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl transition colors duration-200 hover:shadow-md disabled:opacity-50 disabled:cursor-not-allowed flex-shrink-0"
              >
                <ChevronRightIcon class="w-4 h-4 sm:w-5 sm:h-5 text-gray-600 dark:text-gray-400" />
              </button>
            </div>
            
            <div class="flex items-center gap-2 sm:gap-3 w-full sm:w-auto justify-center sm:justify-end mt-3 sm:mt-0">
              <span class="text-xs text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded-lg font-medium sm:hidden">
                {{ selectedDate }}
              </span>
              <button
                @click="navigateDate('today')"
                :disabled="isToday"
                class="px-3 sm:px-5 py-2 sm:py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 disabled:from-blue-400 disabled:to-blue-400 text-white rounded-xl transition colors duration-200 font-medium shadow-md hover:shadow-lg disabled:cursor-not-allowed text-sm sm:text-base flex-shrink-0"
              >
                Today
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-10">
        <!-- Today's Sales -->
        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-2xl shadow-lg border border-gray-100/50 dark:border-gray-700/50 p-4 sm:p-6 transition colors duration-200 hover:shadow-xl hover:translate-y-[-2px]">
          <div class="flex items-center justify-between">
            <div class="flex-1 min-w-0">
              <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-400 mb-1 truncate">This Day Sales</p>
              <p class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white truncate">
                ₱{{ stats.today.total_sales.toLocaleString() }}
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 sm:mt-2 truncate">
                {{ stats.today.order_count }} orders
              </p>
            </div>
            <div class="p-2 sm:p-3 bg-gradient-to-br from-green-100 to-green-50 dark:from-green-900/40 dark:to-green-800/30 rounded-xl flex-shrink-0 ml-3">
              <BanknoteIcon class="w-5 h-5 sm:w-7 sm:h-7 text-green-600 dark:text-green-400" />
            </div>
          </div>
          <div class="flex items-center gap-1 mt-3 sm:mt-4" v-if="stats.comparison.sales_change !== 0">
            <TrendingUpIcon 
              v-if="stats.comparison.sales_change > 0"
              class="w-3 h-3 sm:w-4 sm:h-4 text-green-500" 
            />
            <TrendingDownIcon 
              v-else
              class="w-3 h-3 sm:w-4 sm:h-4 text-red-500" 
            />
            <span :class="{
              'text-green-600 dark:text-green-400': stats.comparison.sales_change > 0,
              'text-red-600 dark:text-red-400': stats.comparison.sales_change < 0
            }" class="text-xs sm:text-sm font-medium truncate">
              {{ Math.abs(stats.comparison.sales_change).toFixed(1) }}% from previous day
            </span>
          </div>
        </div>

        <!-- Previous Day Sales -->
        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-2xl shadow-lg border border-gray-100/50 dark:border-gray-700/50 p-4 sm:p-6 transition colors duration-200 hover:shadow-xl hover:translate-y-[-2px]">
          <div class="flex items-center justify-between">
            <div class="flex-1 min-w-0">
              <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-400 mb-1 truncate">Previous Day</p>
              <p class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white truncate">
                ₱{{ stats.previous_day.total_sales.toLocaleString() }}
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 sm:mt-2 truncate">
                {{ stats.previous_day.order_count }} orders
              </p>
            </div>
            <div class="p-2 sm:p-3 bg-gradient-to-br from-blue-100 to-blue-50 dark:from-blue-900/40 dark:to-blue-800/30 rounded-xl flex-shrink-0 ml-3">
              <ShoppingCartIcon class="w-5 h-5 sm:w-7 sm:h-7 text-blue-600 dark:text-blue-400" />
            </div>
          </div>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-3 sm:mt-4 truncate">
            {{ new Date(stats.previous_day.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) }}
          </p>
        </div>

        <!-- Orders Today -->
        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-2xl shadow-lg border border-gray-100/50 dark:border-gray-700/50 p-4 sm:p-6 transition colors duration-200 hover:shadow-xl hover:translate-y-[-2px]">
          <div class="flex items-center justify-between">
            <div class="flex-1 min-w-0">
              <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-400 mb-1 truncate">Orders This Day</p>
              <p class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white truncate">
                {{ stats.today.order_count }}
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 sm:mt-2 truncate">
                completed transactions
              </p>
            </div>
            <div class="p-2 sm:p-3 bg-gradient-to-br from-orange-100 to-orange-50 dark:from-orange-900/40 dark:to-orange-800/30 rounded-xl flex-shrink-0 ml-3">
              <ShoppingCartIcon class="w-5 h-5 sm:w-7 sm:h-7 text-orange-600 dark:text-orange-400" />
            </div>
          </div>
          <div class="flex items-center gap-1 mt-3 sm:mt-4" v-if="stats.comparison.orders_change !== 0">
            <TrendingUpIcon 
              v-if="stats.comparison.orders_change > 0"
              class="w-3 h-3 sm:w-4 sm:h-4 text-green-500" 
            />
            <TrendingDownIcon 
              v-else
              class="w-3 h-3 sm:w-4 sm:h-4 text-red-500" 
            />
            <span :class="{
              'text-green-600 dark:text-green-400': stats.comparison.orders_change > 0,
              'text-red-600 dark:text-red-400': stats.comparison.orders_change < 0
            }" class="text-xs sm:text-sm font-medium truncate">
              {{ Math.abs(stats.comparison.orders_change).toFixed(1) }}% orders
            </span>
          </div>
        </div>

        <!-- Top Performer -->
        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-2xl shadow-lg border border-gray-100/50 dark:border-gray-700/50 p-4 sm:p-6 transition colors duration-200 hover:shadow-xl hover:translate-y-[-2px]">
          <div class="flex items-center justify-between">
            <div class="flex-1 min-w-0">
              <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-400 mb-1 truncate">Top Performer</p>
              <p class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate max-w-[120px] sm:max-w-[180px]">
                {{ topPerformer?.user_name || 'No data' }}
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 sm:mt-2 truncate" v-if="topPerformer">
                ₱{{ topPerformer.total_amount.toLocaleString() }}
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400 truncate" v-if="topPerformer">
                {{ topPerformer.order_count }} orders
              </p>
            </div>
            <div class="p-2 sm:p-3 bg-gradient-to-br from-purple-100 to-purple-50 dark:from-purple-900/40 dark:to-purple-800/30 rounded-xl flex-shrink-0 ml-3">
              <TrophyIcon class="w-5 h-5 sm:w-7 sm:h-7 text-purple-600 dark:text-purple-400" />
            </div>
          </div>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-3 sm:mt-4 truncate" v-if="!topPerformer">
            No sales data available
          </p>
        </div>
      </div>

      <!-- User Performance Stats -->
      <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-2xl shadow-lg border border-gray-100/50 dark:border-gray-700/50 overflow-hidden mb-6 sm:mb-10">
        <!-- Header -->
        <div class="p-4 sm:p-7 border-b border-gray-200/50 dark:border-gray-700/50 bg-gradient-to-r from-gray-50/50 to-white/30 dark:from-gray-700/30 dark:to-gray-800/30">
          <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-4">
            <div class="flex-1 min-w-0">
              <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white truncate">User Performance</h2>
              <p class="text-gray-600 dark:text-gray-400 text-xs sm:text-sm mt-1 truncate">
                Sales breakdown by assessor for {{ formattedDate }}
              </p>
            </div>
            <div class="px-3 py-1.5 sm:px-4 sm:py-2 bg-gray-100 dark:bg-gray-700 rounded-lg text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 flex-shrink-0 mt-2 sm:mt-0">
              {{ userStats.length }} users
            </div>
          </div>
        </div>

        <!-- User Stats Grid -->
        <div class="p-4 sm:p-7">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
            <div 
              v-for="(user, index) in userStats" 
              :key="user.user_name"
              class="bg-gradient-to-br from-white to-gray-50/80 dark:from-gray-700/50 dark:to-gray-800/50 rounded-xl p-4 sm:p-5 border border-gray-200/50 dark:border-gray-600/50 transition colors duration-200 hover:shadow-lg hover:translate-y-[-2px]"
              :class="{
                'ring-2 ring-yellow-400 dark:ring-yellow-500': index === 0
              }"
            >
              <div class="flex items-center justify-between mb-3 sm:mb-4">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                  <div 
                    class="w-8 h-8 sm:w-10 sm:h-10 rounded-full flex items-center justify-center text-white font-semibold text-xs sm:text-sm flex-shrink-0"
                    :class="{
                      'bg-gradient-to-r from-yellow-500 to-yellow-600': index === 0,
                      'bg-gradient-to-r from-blue-500 to-blue-600': index === 1,
                      'bg-gradient-to-r from-green-500 to-green-600': index === 2,
                      'bg-gradient-to-r from-gray-500 to-gray-600': index > 2
                    }"
                  >
                    {{ index + 1 }}
                  </div>
                  <div class="min-w-0 flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white text-sm truncate">
                      {{ user.user_name }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                      {{ user.order_count }} order{{ user.order_count !== 1 ? 's' : '' }}
                    </p>
                  </div>
                </div>
                <TrophyIcon 
                  v-if="index === 0" 
                  class="w-4 h-4 sm:w-5 sm:h-5 text-yellow-500 flex-shrink-0 ml-2" 
                />
              </div>
              
              <div class="space-y-2 sm:space-y-3">
                <div>
                  <p class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white truncate">
                    ₱{{ user.total_amount.toLocaleString() }}
                  </p>
                  <p class="text-xs text-gray-500 dark:text-gray-400">
                    Total sales
                  </p>
                </div>
                
                <div class="flex justify-between items-center text-xs">
                  <div class="min-w-0">
                    <p class="text-gray-600 dark:text-gray-400 truncate">Average</p>
                    <p class="font-semibold text-gray-900 dark:text-white truncate">
                      ₱{{ user.average_order.toFixed(0) }}
                    </p>
                  </div>
                  <div class="text-right min-w-0 ml-2">
                    <p class="text-gray-600 dark:text-gray-400 truncate">Share</p>
                    <p class="font-semibold text-gray-900 dark:text-white truncate">
                      {{ totalAllUsers > 0 ? ((user.total_amount / totalAllUsers) * 100).toFixed(1) : 0 }}%
                    </p>
                  </div>
                </div>
                
                <!-- Progress bar showing percentage of total -->
                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1.5 sm:h-2">
                  <div 
                    class="h-1.5 sm:h-2 rounded-full transition-all duration-1000 ease-out"
                    :class="{
                      'bg-gradient-to-r from-yellow-500 to-yellow-600': index === 0,
                      'bg-gradient-to-r from-blue-500 to-blue-600': index === 1,
                      'bg-gradient-to-r from-green-500 to-green-600': index === 2,
                      'bg-gradient-to-r from-gray-500 to-gray-600': index > 2
                    }"
                    :style="{ width: totalAllUsers > 0 ? `${(user.total_amount / totalAllUsers) * 100}%` : '0%' }"
                  ></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Empty State -->
          <div 
            v-if="userStats.length === 0" 
            class="text-center py-12 sm:py-16"
          >
            <div class="w-16 h-16 sm:w-20 sm:h-20 mx-auto mb-4 sm:mb-5 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
              <UserIcon class="w-8 h-8 sm:w-10 sm:h-10 text-gray-400 dark:text-gray-500" />
            </div>
            <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white mb-2">No user data</h3>
            <p class="text-gray-600 dark:text-gray-400 max-w-md mx-auto text-sm">
              No sales transactions were recorded for {{ formattedDate }}
            </p>
          </div>
        </div>
      </div>

      <!-- Sales List -->
      <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-2xl shadow-lg border border-gray-100/50 dark:border-gray-700/50 overflow-hidden">
        <!-- Header -->
        <div class="p-4 sm:p-7 border-b border-gray-200/50 dark:border-gray-700/50 bg-gradient-to-r from-gray-50/50 to-white/30 dark:from-gray-700/30 dark:to-gray-800/30">
          <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-4">
            <div class="flex-1 min-w-0">
              <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white truncate">Sales Transactions</h2>
              <p class="text-gray-600 dark:text-gray-400 text-xs sm:text-sm mt-1 truncate">
                List of all paid orders for {{ formattedDate }}
              </p>
            </div>
            <div class="px-3 py-1.5 sm:px-4 sm:py-2 bg-gray-100 dark:bg-gray-700 rounded-lg text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 flex-shrink-0 mt-2 sm:mt-0">
              Total: {{ sales.data.length }} transactions
            </div>
          </div>
        </div>

        <!-- Table - Mobile Cards & Desktop Table -->
        <div class="p-1">
          <!-- Mobile Cards View -->
          <div class="sm:hidden space-y-3 p-3">
            <div 
              v-for="sale in sales.data" 
              :key="sale.id"
              class="bg-white/50 dark:bg-gray-800/50 rounded-xl p-4 border border-gray-200/30 dark:border-gray-700/30 shadow-sm hover:shadow-md transition-all duration-200"
            >
              <div class="flex justify-between items-start mb-3">
                <div class="flex-1 min-w-0">
                  <div class="flex items-center gap-2 mb-2">
                    <ReceiptIcon class="w-4 h-4 text-blue-500 flex-shrink-0" />
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                      {{ sale.transaction_code }}
                    </h3>
                  </div>
                  <p class="text-lg font-bold text-green-600 dark:text-green-400">
                    ₱{{ sale.total_amount.toLocaleString() }}
                  </p>
                </div>
                <button
                  @click="openOrderModal(sale)"
                  class="px-3 py-4 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-colors duration-200 "
                >
                  <EyeIcon class="w-4 h-4" />
                </button>
              </div>
              
              <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                  <span class="text-gray-500 dark:text-gray-400">Assessed By:</span>
                  <span class="text-gray-700 dark:text-gray-300 font-medium truncate ml-2 max-w-[120px]">
                    {{ sale.user?.name ?? 'KIOSK' }}
                  </span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-500 dark:text-gray-400">Processed By:</span>
                  <span class="text-gray-700 dark:text-gray-300 font-medium truncate ml-2 max-w-[120px]">
                    {{ sale.updated_by?.name ?? 'N/A' }}
                  </span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-500 dark:text-gray-400">Time:</span>
                  <span class="text-gray-700 dark:text-gray-300 font-medium">
                    {{ new Date(sale.created_at).toLocaleTimeString('en-US', { 
                      hour: '2-digit', 
                      minute: '2-digit' 
                    }) }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Desktop Table View -->
          <div class="hidden sm:block overflow-x-auto rounded-xl">
            <table class="w-full divide-y divide-gray-200/50 dark:divide-gray-700/50">
              <thead class="bg-gradient-to-r from-gray-50/80 to-gray-100/50 dark:from-gray-700/50 dark:to-gray-800/50">
                <tr>
                  <th class="px-4 lg:px-7 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                    Transaction Code
                  </th>
                  <th class="px-4 lg:px-7 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                    Amount
                  </th>
                  <th class="px-4 lg:px-7 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                    Assessed By
                  </th>
                  <th class="px-4 lg:px-7 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                    Processed By
                  </th>
                  <th class="px-4 lg:px-7 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                    Time
                  </th>
                  <th class="px-4 lg:px-7 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody class="bg-white/50 dark:bg-gray-800/50 divide-y divide-gray-200/30 dark:divide-gray-700/30">
                <tr 
                  v-for="sale in sales.data" 
                  :key="sale.id"
                  class="hover:bg-gray-50/80 dark:hover:bg-gray-700/50 transition colors duration-200"
                >
                  <td class="px-4 lg:px-7 py-4 whitespace-nowrap">
                    <div class="text-sm font-semibold text-gray-900 dark:text-white">
                      {{ sale.transaction_code }}
                    </div>
                  </td>
                  <td class="px-4 lg:px-7 py-4 whitespace-nowrap">
                    <div class="text-base font-bold text-green-600 dark:text-green-400">
                      ₱{{ sale.total_amount.toLocaleString() }}
                    </div>
                  </td>
                  <td class="px-4 lg:px-7 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                      {{ sale.user?.name ?? 'KIOSK' }}
                    </div>
                  </td>
                  <td class="px-4 lg:px-7 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                      {{ sale.updated_by?.name ?? 'N/A' }}
                    </div>
                  </td>
                  <td class="px-4 lg:px-7 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                      {{ new Date(sale.created_at).toLocaleTimeString('en-US', { 
                        hour: '2-digit', 
                        minute: '2-digit' 
                      }) }}
                    </div>
                  </td>
                  <td class="px-4 lg:px-7 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button
                      @click="openOrderModal(sale)"
                      class="inline-flex items-center gap-2 px-3 py-2 text-indigo-600 dark:indigo-blue-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-colors duration-200"
                    >
                      <EyeIcon class="w-4 h-4" />
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div 
              v-if="sales.data.length === 0" 
              class="text-center py-12 sm:py-16"
            >
              <div class="w-16 h-16 sm:w-20 sm:h-20 mx-auto mb-4 sm:mb-5 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                <ShoppingCartIcon class="w-8 h-8 sm:w-10 sm:h-10 text-gray-400 dark:text-gray-500" />
              </div>
              <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white mb-2">No sales found</h3>
              <p class="text-gray-600 dark:text-gray-400 max-w-md mx-auto text-sm">
                No sales transactions were recorded for {{ formattedDate }}
              </p>
            </div>
          </div>

          <!-- Pagination -->
          <div 
            v-if="sales.links.length > 0" 
            class="mt-4 sm:mt-6 px-3 sm:px-0"
          >
            <div class="flex justify-center mb-3">
              <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
                <template v-for="link in sales.links" :key="link.label">
                  <Link
                    v-if="link.url"
                    :href="`${link.url}&date=${selectedDate}`"
                    v-html="link.label"
                    class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg border text-xs sm:text-sm font-medium transition-colors duration-200 flex-shrink-0"
                    :class="{
                      'bg-green-500 text-white border-green-500': link.active,
                      'text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700': !link.active
                    }"
                  />
                  <span
                    v-else
                    v-html="link.label"
                    class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg border text-xs sm:text-sm text-gray-400 dark:text-gray-500 border-gray-300 dark:border-gray-600 cursor-not-allowed flex-shrink-0"
                  />
                </template>
              </nav>
            </div>
            <div class="text-center">
              <div class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 font-medium">
                Showing {{ props.sales.data.length }} of {{ props.sales.total }} results
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Order Details Modal - Mobile Optimized -->
    <div
      v-if="showModal"
      class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-sm p-0 sm:p-4"
    >
      <div class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl shadow-2xl w-full h-[90vh] sm:h-auto sm:max-h-[85vh] sm:max-w-3xl mx-0 sm:mx-4 relative overflow-hidden flex flex-col">
        <!-- Header -->
        <div class="flex justify-between items-center border-b border-gray-200 dark:border-gray-700 px-4 sm:px-6 py-4 flex-shrink-0">
          <div class="flex items-center gap-3 min-w-0 flex-1">
            <div class="p-2 bg-blue-100 dark:bg-blue-900/40 rounded-lg flex-shrink-0">
              <ReceiptIcon class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 dark:text-blue-400" />
            </div>
            <div class="min-w-0 flex-1">
              <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white truncate">
                {{ selectedOrder?.transaction_code }}
              </h2>
              <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                Order Details
              </p>
            </div>
          </div>
          <button
            @click="closeModal"
            class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition colors duration-200 flex-shrink-0 ml-2"
          >
            <XIcon class="w-5 h-5 text-gray-600 dark:text-gray-400" />
          </button>
        </div>

        <!-- Body -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-6">
          <div v-if="loadingItems" class="text-center py-8 text-gray-500 dark:text-gray-400">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto mb-3"></div>
            Loading order items...
          </div>

          <div v-else-if="orderItems.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
            <ShoppingCartIcon class="w-12 h-12 mx-auto mb-3 text-gray-300 dark:text-gray-600" />
            <p>No items found for this order.</p>
          </div>

          <div v-else class="space-y-4">
            <!-- Order Items -->
            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-4">
              <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                <ShoppingCartIcon class="w-4 h-4" />
                Order Items ({{ orderItems.length }})
              </h3>
              
              <!-- Mobile Items List -->
              <div class="sm:hidden space-y-3">
                <div 
                  v-for="(item, index) in orderItems" 
                  :key="item.id"
                  class="bg-white dark:bg-gray-800 rounded-lg p-3 border border-gray-200 dark:border-gray-600"
                >
                  <div class="flex justify-between items-start mb-2">
                    <h4 class="font-medium text-gray-900 dark:text-white text-sm flex-1 pr-2">
                      {{ item.product?.name || 'N/A' }}
                    </h4>
                    <span class="text-green-600 dark:text-green-400 font-bold text-sm flex-shrink-0">
                      ₱{{ (item.price * item.quantity).toLocaleString() }}
                    </span>
                  </div>
                  <div class="flex justify-between items-center text-xs text-gray-500 dark:text-gray-400">
                    <span>Qty: {{ item.quantity }}</span>
                    <span>₱{{ item.price.toLocaleString() }} each</span>
                  </div>
                </div>
              </div>

              <!-- Desktop Table -->
              <div class="hidden sm:block overflow-x-auto">
                <table class="w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                  <thead>
                    <tr class="text-left font-semibold text-gray-600 dark:text-gray-400">
                      <th class="py-2 px-3">Item</th>
                      <th class="py-2 px-3">Qty</th>
                      <th class="py-2 px-3">Price</th>
                      <th class="py-2 px-3 text-right">Subtotal</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <tr v-for="item in orderItems" :key="item.id">
                      <td class="py-2 px-3 text-gray-800 dark:text-gray-200">
                        {{ item.product?.name || 'N/A' }}
                      </td>
                      <td class="py-2 px-3 text-gray-700 dark:text-gray-300">{{ item.quantity }}</td>
                      <td class="py-2 px-3 text-gray-700 dark:text-gray-300">
                        ₱{{ item.price.toLocaleString() }}
                      </td>
                      <td class="py-2 px-3 text-right text-gray-800 dark:text-gray-200 font-semibold">
                        ₱{{ (item.price * item.quantity).toLocaleString() }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Discount Details (if applicable) -->
            <div 
              v-if="selectedOrder?.discount_amount && selectedOrder.discount_amount > 0"
              class="bg-blue-50 dark:bg-blue-900/20 rounded-xl p-4 border border-blue-200 dark:border-blue-800"
            >
              <div class="flex items-center gap-2 mb-3">
                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center flex-shrink-0">
                  <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                  </svg>
                </div>
                <h3 class="text-base font-bold text-blue-900 dark:text-blue-100">
                  Discount Applied
                </h3>
              </div>
              
              <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Discount Type:</span>
                  <span class="font-semibold text-gray-900 dark:text-white capitalize text-right">
                    {{ selectedOrder.discount_type }}
                    <span v-if="selectedOrder.discount_type === 'percentage'">
                      ({{ selectedOrder.discount_value }}%)
                    </span>
                  </span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Original Amount:</span>
                  <span class="font-semibold text-gray-900 dark:text-white">
                    ₱{{ selectedOrder.original_amount?.toLocaleString() }}
                  </span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Discount Amount:</span>
                  <span class="font-semibold text-red-600 dark:text-red-400">
                    -₱{{ selectedOrder.discount_amount.toLocaleString() }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Total -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 rounded-xl p-4 border border-green-200 dark:border-green-800">
              <div class="flex justify-between items-center">
                <div>
                  <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ selectedOrder?.discount_amount && selectedOrder.discount_amount > 0 ? 'Final Total:' : 'Total:' }}
                  </p>
                  <p class="text-2xl sm:text-3xl font-bold text-green-600 dark:text-green-400">
                    ₱{{ selectedOrder?.total_amount.toLocaleString() }}
                  </p>
                </div>
                <div class="p-3 bg-green-100 dark:bg-green-900/40 rounded-lg">
                  <BanknoteIcon class="w-6 h-6 sm:w-8 sm:h-8 text-green-600 dark:text-green-400" />
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-gray-200 dark:border-gray-700 px-4 sm:px-6 py-4 flex-shrink-0">
          <button
            @click="closeModal"
            class="w-full sm:w-auto px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white rounded-xl transition colors duration-200 font-medium text-center"
          >
            Close
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}

/* Smooth transitions for mobile interactions */
@media (max-width: 640px) {
  .mobile-card {
    transition: all 0.2s ease-in-out;
  }
  
  .mobile-card:active {
    transform: scale(0.98);
  }
}

/* Better touch targets for mobile */
@media (max-width: 640px) {
  button, [role="button"] {
    min-height: 44px;
    min-width: 44px;
  }
}

/* Improved modal animation for mobile */
@media (max-width: 640px) {
  .modal-enter-active,
  .modal-leave-active {
    transition: all 0.3s ease;
  }
  
  .modal-enter-from,
  .modal-leave-to {
    opacity: 0;
    transform: translateY(100%);
  }
}
</style>