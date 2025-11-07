<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { ActivitySquareIcon, ActivityIcon, Sailboat, ChevronDownIcon, ChevronUpIcon } from 'lucide-vue-next';
import LineChart from '@/components/LineChart.vue';
import BestSellerChart from '@/components/Charts/BestSellerChart.vue';
import Chart from 'chart.js/auto';
import { onMounted, ref } from 'vue';
import { computed } from 'vue';

// ✅ Complete and correct prop definitions
const props = defineProps<{
  targetAmount: number;
  monthlysales: number;
  dailySales: number;
  salesPerDay: { date: string; total: number }[];
  bestSellers: { name: string; total_sold: number }[];
  criticalProducts: { name: string; qty: number; critical_stacks: number }[];
  recentAudits: {
    id: number;
    action: string;
    description: string;
    user_name: string;
    created_at: string;
    time_ago: string;
  }[];
  todayStats: {
    created: number;
    updated: number;
    deleted: number;
  };
}>();

// Collapsible states
const isProgressExpanded = ref(false);

// ✅ Draw gauge charts for critical products
onMounted(() => {
  props.criticalProducts.forEach(product => {
    const ctx = document.getElementById('gauge-' + product.name) as HTMLCanvasElement;
    if (!ctx) return;

    new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: ['Current Qty', 'Remaining to Good Stock'],
        datasets: [
          {
            data: [product.qty, Math.max(product.critical_stacks - product.qty, 0)],
            backgroundColor: ['#EF7722', '#EBCB90'],
            borderWidth: 1
          }
        ]
      },
      options: {
        responsive: true,
        animation: {
          animateRotate: true,
          animateScale: true
        },
        plugins: {
          legend: { display: false },
          tooltip: { enabled: true }
        },
        cutout: '70%'
      }
    });
  });
});

// ✅ Breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Dashboard',
    href: dashboard().url
  }
];

const progressPercentage = computed(() => {
  if (!props.targetAmount || !props.monthlysales || props.targetAmount === 0) return 0;
  
  const percentage = (props.monthlysales / props.targetAmount) * 100;
  return Math.min(Math.round(percentage), 100);
});

// Calculate time-based progress (days passed in current month)
const timeProgressPercentage = computed(() => {
  const now = new Date();
  const currentMonth = now.getMonth();
  const currentYear = now.getFullYear();
  
  // Get days in current month
  const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
  const currentDay = now.getDate();
  
  return Math.round((currentDay / daysInMonth) * 100);
});

// Determine progress status
const progressStatus = computed(() => {
  const progress = progressPercentage.value;
  const timeProgress = timeProgressPercentage.value;
  
  if (progress >= 100) return { text: '🎉 Target Exceeded!', color: 'text-green-300' };
  if (progress > timeProgress) return { text: '🔥 Ahead of Schedule', color: 'text-green-300' };
  if (progress === timeProgress) return { text: '📊 On Track', color: 'text-yellow-300' };
  return { text: '⚠️ Behind Schedule', color: 'text-orange-300' };
});

// FIXED: Calculate amount needed to reach target (now handles both above and below target)
const amountToTarget = computed(() => {
  if (!props.targetAmount || !props.monthlysales) return 0;
  return props.targetAmount - props.monthlysales;
});

// Calculate how much above target (positive number when above target)
const aboveTargetAmount = computed(() => {
  if (!props.targetAmount || !props.monthlysales) return 0;
  return Math.max(props.monthlysales - props.targetAmount, 0);
});
</script>

<template>
  <Head title="Dashboard" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="min-h-screen bg-gray-50/30 dark:bg-gray-900/30 py-6 px-4 sm:px-6 lg:px-8">
      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Dashboard Overview</h1>
      </div>

      <!-- ===== Monthly Sales Cards ===== -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <!-- Target Card -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl shadow-lg transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
          <div class="p-6 text-white relative overflow-hidden">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-lg font-semibold opacity-90">Target for this Month</h3>
              <div class="flex items-center gap-2">
                <button 
                  @click="isProgressExpanded = !isProgressExpanded"
                  class="p-1 rounded-lg bg-white/20 hover:bg-white/30 transition-colors duration-200"
                  title="Toggle progress details"
                >
                  <ChevronDownIcon v-if="!isProgressExpanded" class="w-4 h-4" />
                  <ChevronUpIcon v-else class="w-4 h-4" />
                </button>
                <div class="p-3 bg-white/20 rounded-xl">
                  <ActivitySquareIcon class="w-6 h-6" />
                </div>
              </div>
            </div>
            <p class="text-3xl font-bold mb-2">₱ {{ props.targetAmount?.toLocaleString() ?? 'N/A' }}</p>
            
            <!-- Collapsible Progress Section -->
            <div v-if="isProgressExpanded" class="space-y-3 transition-all duration-300 ease-in-out">
              <!-- Sales Progress -->
              <div>
                <div class="flex justify-between text-sm mb-1">
                  <span>Sales Progress</span>
                  <span>{{ progressPercentage }}%</span>
                </div>
                <div class="w-full bg-white/20 rounded-full h-2">
                  <div 
                    class="bg-white rounded-full h-2 transition-all duration-700 ease-out"
                    :style="{ width: progressPercentage + '%' }"
                  ></div>
                </div>
              </div>
              
              <!-- Time Progress -->
              <div>
                <div class="flex justify-between text-sm mb-1">
                  <span>Time Progress</span>
                  <span>{{ timeProgressPercentage }}%</span>
                </div>
                <div class="w-full bg-white/20 rounded-full h-2">
                  <div 
                    class="bg-blue-300 rounded-full h-2 transition-all duration-700 ease-out"
                    :style="{ width: timeProgressPercentage + '%' }"
                  ></div>
                </div>
              </div>
              
              <!-- Status & Info - FIXED CALCULATION -->
              <div class="mt-4 space-y-2 border-t border-white/20 pt-3">
                <p class="text-sm font-semibold" :class="progressStatus.color">
                  {{ progressStatus.text }}
                </p>
                <p class="text-xs opacity-80" v-if="amountToTarget > 0">
                  ₱{{ amountToTarget.toLocaleString() }} needed to reach target
                </p>
                <p class="text-xs opacity-80" v-else-if="aboveTargetAmount > 0">
                  ₱{{ aboveTargetAmount.toLocaleString() }} above target!
                </p>
                <p class="text-xs opacity-80" v-else>
                  Target exactly met! 🎯
                </p>
              </div>
            </div>

            <!-- Collapsed State -->
            <div v-else class="text-center py-2">
              <p class="text-sm opacity-80">Click arrow to view progress details</p>
            </div>
          </div>
        </div>

        <!-- Monthly Sales Card -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-2xl shadow-lg transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
          <div class="p-6 text-white">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-lg font-semibold opacity-90">Sales for this Month</h3>
              <div class="p-3 bg-white/20 rounded-xl">
                <ActivityIcon class="w-6 h-6" />
              </div>
            </div>
            <p class="text-3xl font-bold mb-2">₱ {{ props.monthlysales?.toLocaleString() ?? 'N/A' }}</p>
            <p class="text-sm opacity-90">Current month performance</p>
          </div>
        </div>

        <!-- Daily Sales Card -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-2xl shadow-lg transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
          <div class="p-6 text-white">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-lg font-semibold opacity-90">Daily Sales</h3>
              <div class="p-3 bg-white/20 rounded-xl">
                <Sailboat class="w-6 h-6" />
              </div>
            </div>
            <p class="text-3xl font-bold mb-2">₱ {{ props.dailySales?.toLocaleString() ?? '0000' }}</p>
            <p class="text-sm opacity-90">Today's revenue</p>
          </div>
        </div>
      </div>

      <!-- ===== Charts Section ===== -->
      <div class="grid grid-cols-1 xl:grid-cols-2 gap-8 mb-8">
        <!-- Line Chart -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
          <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Monthly Sales Trend</h2>
            <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Daily sales performance overview</p>
          </div>
          <div class="p-6">
            <LineChart :salesPerDay="props.salesPerDay" />
          </div>
        </div>

        <!-- Best Sellers -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
          <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Top Performing Products</h2>
            <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Best sellers by quantity</p>
          </div>
          <div class="p-6">
            <BestSellerChart :bestSellers="props.bestSellers"
             />
          </div>
        </div>
      </div>

      <!-- ===== Critical Stock & Recent Activity - VERTICAL STACK ===== -->
      <div class="space-y-8">
        <!-- Critical Stock -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
  <div class="p-6 border-b border-gray-200 dark:border-gray-700">
    <div class="flex items-center justify-between">
      <h3 class="text-xl font-bold text-gray-900 dark:text-white">Critical Stock Levels</h3>
      <span 
        v-if="props.criticalProducts.length"
        class="px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300 rounded-full text-sm font-medium"
      >
        {{ props.criticalProducts.length }} items
      </span>
    </div>
    <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Products needing immediate attention</p>
  </div>
  
  <div v-if="props.criticalProducts.length" class="p-6">
    <!-- Change to max 2 rows with vertical scroll -->
    <div class="max-h-120 overflow-y-auto custom-scrollbar"> <!-- Added max height and vertical scroll -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        <div
          v-for="product in props.criticalProducts"
          :key="product.name"
          class="p-4 rounded-xl border-l-4 transition-all duration-300 hover:shadow-md"
          :class="{
            'border-red-500 bg-red-50 dark:bg-red-900/20': product.qty === 0,
            'border-orange-500 bg-orange-50 dark:bg-orange-900/20': product.qty > 0 && product.qty < product.critical_stacks,
            'border-green-500 bg-green-50 dark:bg-green-900/20': product.qty >= product.critical_stacks
          }"
        >
          <div class="flex items-center justify-between mb-3">
            <h4 class="font-semibold text-gray-900 dark:text-white truncate flex-1 mr-2">{{ product.name }}</h4>
            <span
              class="text-xs font-medium px-2 py-1 rounded-full flex-shrink-0"
              :class="{
                'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300': product.qty === 0,
                'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-300': product.qty > 0 && product.qty < product.critical_stacks,
                'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300': product.qty >= product.critical_stacks
              }"
            >
              {{ product.qty }}/{{ product.critical_stacks }}
            </span>
          </div>
          
          <div class="relative h-32 flex items-center justify-center mb-3">
            <canvas :id="'gauge-' + product.name" class="max-w-full max-h-full"></canvas>
          </div>
          
          <p
            class="text-center text-sm font-semibold"
            :class="{
              'text-red-600 dark:text-red-400': product.qty === 0,
              'text-orange-600 dark:text-orange-400': product.qty > 0 && product.qty < product.critical_stacks,
              'text-green-600 dark:text-green-400': product.qty >= product.critical_stacks
            }"
          >
            <span v-if="product.qty === 0">Out of Stock</span>
            <span v-else-if="product.qty > 0 && product.qty < product.critical_stacks">Low Stock</span>
            <span v-else>In Stock</span>
          </p>
        </div>
      </div>
    </div>
  </div>
  
  <div v-else class="p-12 text-center">
    <div class="w-16 h-16 mx-auto mb-4 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
      <ActivityIcon class="w-8 h-8 text-green-600 dark:text-green-400" />
    </div>
    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">All Stock Levels Good</h4>
    <p class="text-gray-600 dark:text-gray-400">No critical stock items at this time</p>
  </div>
</div>

        <!-- Recent Activity -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
          <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Recent Activity</h3>
            <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Latest system actions and updates</p>
          </div>
          
          <div class="p-6">
            <div v-if="props.recentAudits.length" class="relative max-h-96 overflow-y-auto custom-scrollbar pl-6">
              <div class="absolute left-2 top-0 bottom-0 w-0.5 bg-gray-200 dark:bg-gray-700"></div>
              <div class="space-y-6">
                <div v-for="audit in props.recentAudits" :key="audit.id" class="relative group pl-6">
                  <div
                    :class="{
                      'bg-green-500': audit.action === 'created',
                      'bg-blue-500': audit.action === 'updated',
                      'bg-red-500': audit.action === 'deleted'
                    }"
                    class="absolute -left-1 top-2 w-3 h-3 rounded-full border-2 border-white dark:border-gray-800 shadow-lg"
                  ></div>
                  <div class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                      <span
                        :class="{
                          'text-green-600 dark:text-green-400': audit.action === 'created',
                          'text-blue-600 dark:text-blue-400': audit.action === 'updated',
                          'text-red-600 dark:text-red-400': audit.action === 'deleted'
                        }"
                        class="text-sm font-semibold uppercase tracking-wide"
                      >
                        {{ audit.action }}
                      </span>
                      <span class="text-xs text-gray-500 dark:text-gray-400 font-medium">{{ audit.time_ago }}</span>
                    </div>
                    <p class="text-sm text-gray-800 dark:text-gray-100 mt-2 leading-relaxed">{{ audit.description }}</p>
                    <div class="flex items-center justify-between mt-3 pt-3 border-t border-gray-200 dark:border-gray-600">
                      <p class="text-xs text-gray-500 dark:text-gray-400 italic">By {{ audit.user_name }}</p>
                      <span class="text-xs text-gray-400 dark:text-gray-500">{{ audit.created_at }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div v-else class="text-center py-12">
              <div class="w-16 h-16 mx-auto mb-4 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center">
                <ActivitySquareIcon class="w-8 h-8 text-gray-400 dark:text-gray-500" />
              </div>
              <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Recent Activity</h4>
              <p class="text-gray-600 dark:text-gray-400">Activity will appear here as it happens</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
.dark .custom-scrollbar::-webkit-scrollbar-track {
  background: #374151;
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: #4b5563;
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #6b7280;
}
</style>