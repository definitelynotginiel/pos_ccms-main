<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { type BreadcrumbItem } from '@/types';
import { UserCircle2Icon, CalendarRange, LineChart, Star, TrendingUp, Award, Clock, ArrowLeft } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
  user: { id: number; name: string; transaction_code: string };
  dailyRating: number | null;
  weeklyRating: number | null;
  monthlyRating: number | null;
  ratingsHistory: { id: number; rating: number; comment: string; created_at: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'CCMS',
    href: '/ccms',
  },
  {
    title: 'CCMS Users Rating',
    href: '/ccmsevaluation',
  },
  {
    title: 'User Rating Details',
    href: '/#',
  },
];

// Helper function to safely convert to number
const safeNumber = (value: any): number => {
  if (value === null || value === undefined) return 0;
  const num = typeof value === 'string' ? parseFloat(value) : value;
  return isNaN(num) ? 0 : num;
};

// Helper function to safely format to fixed decimals
const safeToFixed = (value: any, decimals: number = 1): string => {
  return safeNumber(value).toFixed(decimals);
};

// Computed properties for enhanced UI
const averageRating = computed(() => {
  if (!props.ratingsHistory.length) return '0.0';
  const sum = props.ratingsHistory.reduce((acc, curr) => acc + safeNumber(curr.rating), 0);
  return (sum / props.ratingsHistory.length).toFixed(1);
});

const totalRatings = computed(() => props.ratingsHistory.length);

const getRatingColor = (rating: number | string) => {
  const numRating = safeNumber(rating);
  if (numRating >= 4.5) return 'text-green-600 dark:text-green-400';
  if (numRating >= 4.0) return 'text-blue-600 dark:text-blue-400';
  if (numRating >= 3.0) return 'text-yellow-600 dark:text-yellow-400';
  if (numRating >= 2.0) return 'text-orange-600 dark:text-orange-400';
  return 'text-red-600 dark:text-red-400';
};

const getRatingBadgeColor = (rating: number | string) => {
  const numRating = safeNumber(rating);
  if (numRating >= 4.5) return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200';
  if (numRating >= 4.0) return 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200';
  if (numRating >= 3.0) return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200';
  if (numRating >= 2.0) return 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200';
  return 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200';
};

const renderStars = (rating: number | string) => {
  const numRating = safeNumber(rating);
  const stars = [];
  const fullStars = Math.floor(numRating);
  const hasHalfStar = numRating % 1 >= 0.5;
  
  for (let i = 0; i < fullStars; i++) {
    stars.push('★');
  }
  
  if (hasHalfStar) {
    stars.push('½');
  }
  
  const emptyStars = 5 - stars.length;
  for (let i = 0; i < emptyStars; i++) {
    stars.push('☆');
  }
  
  return stars.join('');
};

const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};

// Safe display for rating stats
const displayRating = (rating: number | null) => {
  if (rating === null || rating === undefined) return 'N/A';
  return safeToFixed(rating, 2);
};
</script>

<template>
  <Head :title="`${user.name} - Rating Details`" />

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
      <!-- Header Section -->
      <div class="mb-6">
        
        
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
          <div>
            <h1 class="text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ props.user.name }}
            </h1>
            <div class="flex flex-wrap items-center gap-4">
              <p class="text-gray-600 dark:text-gray-400 font-mono">
                {{ props.user.transaction_code }}
              </p>
              <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                  {{ totalRatings }} ratings
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-medium" :class="getRatingBadgeColor(averageRating)">
                  {{ averageRating }} average
                </span>
              </div>
            </div>
          </div>
          
          <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="text-center">
              <div class="text-3xl font-bold mb-1" :class="getRatingColor(averageRating)">
                {{ averageRating }}
              </div>
              <div class="text-lg mb-2" :class="getRatingColor(averageRating)">
                {{ renderStars(averageRating) }}
              </div>
              <p class="text-sm text-gray-600 dark:text-gray-400">Overall Rating</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                <Clock class="w-6 h-6 text-green-600 dark:text-green-400" />
              </div>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Daily Points</p>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ displayRating(props.dailyRating) }}
              </p>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                <TrendingUp class="w-6 h-6 text-blue-600 dark:text-blue-400" />
              </div>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Weekly Points</p>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ displayRating(props.weeklyRating) }}
              </p>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                <Award class="w-6 h-6 text-purple-600 dark:text-purple-400" />
              </div>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Monthly Points</p>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ displayRating(props.monthlyRating) }}
              </p>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center">
                <Star class="w-6 h-6 text-orange-600 dark:text-orange-400" />
              </div>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Ratings</p>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ totalRatings }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Rating History -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <h2 class="text-xl font-bold text-gray-900 dark:text-white">Rating History</h2>
          <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">
            Complete history of all ratings and comments for {{ props.user.name }}
          </p>
        </div>

        <div class="p-6">
          <div class="overflow-x-auto rounded-xl">
            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-4">
              <div 
                v-for="rating in props.ratingsHistory"
                :key="rating.id"
                class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
              >
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <div class="flex items-center gap-3 mb-2">
                      <span class="text-2xl font-bold" :class="getRatingColor(rating.rating)">
                        {{ safeToFixed(rating.rating) }}
                      </span>
                      <span class="px-2 py-1 rounded-full text-xs font-medium" :class="getRatingBadgeColor(rating.rating)">
                        {{ safeNumber(rating.rating) >= 4.5 ? 'Excellent' : safeNumber(rating.rating) >= 4.0 ? 'Great' : safeNumber(rating.rating) >= 3.0 ? 'Good' : safeNumber(rating.rating) >= 2.0 ? 'Fair' : 'Poor' }}
                      </span>
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                      {{ formatDate(rating.created_at) }}
                    </p>
                    <p class="text-gray-700 dark:text-gray-300 text-sm" v-if="rating.comment">
                      "{{ rating.comment }}"
                    </p>
                    <p class="text-gray-400 dark:text-gray-500 text-sm italic" v-else>
                      No comment provided
                    </p>
                  </div>
                </div>
                <div class="text-lg mt-2" :class="getRatingColor(rating.rating)">
                  {{ renderStars(rating.rating) }}
                </div>
              </div>
            </div>

            <!-- Desktop Table View -->
            <table class="hidden lg:table min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date & Time</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rating</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Stars</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Comment</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="rating in props.ratingsHistory" :key="rating.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ formatDate(rating.created_at) }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center gap-3">
                      <span class="text-xl font-bold" :class="getRatingColor(rating.rating)">
                        {{ safeToFixed(rating.rating) }}
                      </span>
                      <span class="px-2 py-1 rounded-full text-xs font-medium" :class="getRatingBadgeColor(rating.rating)">
                        {{ safeNumber(rating.rating) >= 4.5 ? 'Excellent' : safeNumber(rating.rating) >= 4.0 ? 'Great' : safeNumber(rating.rating) >= 3.0 ? 'Good' : safeNumber(rating.rating) >= 2.0 ? 'Fair' : 'Poor' }}
                      </span>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-lg" :class="getRatingColor(rating.rating)">
                      {{ renderStars(rating.rating) }}
                    </div>
                  </td>
                  <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                    <p v-if="rating.comment" class="max-w-md">
                      {{ rating.comment }}
                    </p>
                    <p v-else class="text-gray-400 dark:text-gray-500 italic">
                      No comment provided
                    </p>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div v-if="props.ratingsHistory.length === 0" class="text-center py-12">
              <Star class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No rating history</h3>
              <p class="text-gray-600 dark:text-gray-400">
                No ratings have been recorded for this user yet.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Performance Summary -->
      <div v-if="props.ratingsHistory.length > 0" class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Rating Distribution</h3>
          <div class="space-y-3">
            <div v-for="n in 5" :key="n" class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="text-sm text-gray-600 dark:text-gray-400">{{ 6 - n }} stars</span>
                <div class="text-yellow-500">{{ '★'.repeat(6 - n) }}{{ '☆'.repeat(n - 1) }}</div>
              </div>
              <span class="text-sm font-medium text-gray-900 dark:text-white">
                {{ props.ratingsHistory.filter(r => Math.floor(safeNumber(r.rating)) === 6 - n).length }} ratings
              </span>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Performance Summary</h3>
          <div class="space-y-4">
            <div>
              <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-600 dark:text-gray-400">Average Rating</span>
                <span class="font-medium text-gray-900 dark:text-white">{{ averageRating }}/5.0</span>
              </div>
              <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-2">
                <div class="h-2 rounded-full bg-green-500 transition-all duration-300"
                     :style="{ width: (safeNumber(averageRating) / 5 * 100) + '%' }">
                </div>
              </div>
            </div>
            <div>
              <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-600 dark:text-gray-400">Rating Consistency</span>
                <span class="font-medium text-gray-900 dark:text-white">
                  {{ (props.ratingsHistory.filter(r => safeNumber(r.rating) >= 3.0).length / props.ratingsHistory.length * 100).toFixed(0) }}%
                </span>
              </div>
              <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-2">
                <div class="h-2 rounded-full bg-blue-500 transition-all duration-300"
                     :style="{ width: (props.ratingsHistory.filter(r => safeNumber(r.rating) >= 3.0).length / props.ratingsHistory.length * 100) + '%' }">
                </div>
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
</style>