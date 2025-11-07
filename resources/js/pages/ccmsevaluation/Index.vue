<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { UserCircle2Icon, CalendarRange, LineChart, SearchIcon, Star, Trophy, Award, TrendingUp, EyeIcon } from 'lucide-vue-next';
import { ref, computed, watch } from 'vue';
import { debounce } from 'lodash';

const props = defineProps<{
  ccmsratings: {
    data: {
      encrypted_id: string;
      ccms_user_id: number;
      average_rating: number;
      total_ratings: number;
      ccmsUser: {
        id: number;
        name: string;
        transaction_code: string;
      };
    }[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
    from: number;
    to: number;
  };
  filters: { search?: string };
}>();

// for search
const searchQuery = ref(props.filters.search || "");
const page = usePage();

// Debounced search function
const performSearch = debounce((search) => {
  router.get(route('ccmsrating.index'), 
    { search: search || '' },
    { 
      preserveState: true, 
      replace: true,
      only: ['ccmsratings', 'filters']
    }
  );
}, 300);

// Watch for search changes and trigger server request
watch(searchQuery, (newSearch) => {
  performSearch(newSearch);
});

// Simple filtered list - no need for userAverages anymore since backend does the work
const filteredccmsratings = computed(() => {
  if (!searchQuery.value) return props.ccmsratings.data;
  return props.ccmsratings.data.filter((rating) =>
    rating.ccmsUser?.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
    rating.ccmsUser?.transaction_code?.toLowerCase().includes(searchQuery.value.toLowerCase())
  );
});

// Compute stats directly from the backend-aggregated data
const computedStats = computed(() => {
  const allRatings = props.ccmsratings.data;
  
  // Calculate average rating across all users
  const averageRating = allRatings.length > 0 
    ? allRatings.reduce((sum, rating) => sum + rating.average_rating, 0) / allRatings.length 
    : 0;
  
  // Total number of rating records across all users
  const totalRatings = allRatings.reduce((sum, rating) => sum + rating.total_ratings, 0);
  
  // Find top rated user
  const topRatedUser = allRatings.length > 0
    ? allRatings.reduce((prev, current) => 
        (prev.average_rating > current.average_rating) ? prev : current
      ).ccmsUser.name
    : 'N/A';
  
  // Performance category
  const performance = averageRating >= 4.0 ? 'Excellent' : 
                     averageRating >= 3.0 ? 'Good' : 
                     'Needs Improvement';

  return {
    averageRating: averageRating.toFixed(1),
    totalRatings,
    topRatedUser,
    performance
  };
});

function getRatingColor(rating: number) {
  if (rating >= 4.5) return 'text-green-600 dark:text-green-400';
  if (rating >= 4.0) return 'text-blue-600 dark:text-blue-400';
  if (rating >= 3.0) return 'text-yellow-600 dark:text-yellow-400';
  if (rating >= 2.0) return 'text-orange-600 dark:text-orange-400';
  return 'text-red-600 dark:text-red-400';
}

function getRatingBadgeColor(rating: number) {
  if (rating >= 4.5) return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200';
  if (rating >= 4.0) return 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200';
  if (rating >= 3.0) return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200';
  if (rating >= 2.0) return 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200';
  return 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200';
}

function renderStars(rating: number) {
  const stars = [];
  const fullStars = Math.floor(rating);
  const hasHalfStar = rating % 1 >= 0.5;
  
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
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'CCMS',
    href: '/ccms',
  },
  {
    title: 'CCMS Users Rating',
    href: '/ccmsevaluation',
  },
];
</script>

<template>
  <Head title="CCMS Rating" />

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
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                <Star class="w-6 h-6 text-green-600 dark:text-green-400" />
              </div>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Average Rating</p>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ computedStats.averageRating }}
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
              <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Ratings</p>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ props.ccmsratings.data.length }}
              </p>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                <Trophy class="w-6 h-6 text-purple-600 dark:text-purple-400" />
              </div>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Top Rated</p>
              <p class="text-lg font-bold text-gray-900 dark:text-white truncate">
                {{ computedStats.topRatedUser }}
              </p>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center">
                <Award class="w-6 h-6 text-orange-600 dark:text-orange-400" />
              </div>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Performance</p>
              <p class="text-lg font-bold text-gray-900 dark:text-white">
                {{ computedStats.performance }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Content Card -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
        <!-- Header with Search -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
              <h2 class="text-xl font-bold text-gray-900 dark:text-white">User Performance Ratings</h2>
              <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Track and monitor user performance ratings</p>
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
            </div>
          </div>
        </div>

        <!-- Table Section -->
        <div class="p-6">
          <div class="overflow-x-auto rounded-xl">
            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-4">
              <div 
                v-for="user in ccmsratings.data"
                :key="user.ccms_user_id"
                class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
              >
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ user.ccmsUser.name }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 font-mono">
                      {{ user.ccmsUser.transaction_code || 'N/A' }}
                    </p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                      {{ user.total_ratings }} rating(s)
                    </p>
                  </div>
                  <div class="text-right">
                    <div class="text-2xl font-bold" :class="getRatingColor(user.average_rating)">
                      {{ user.average_rating.toFixed(1) }}
                    </div>
                    <div class="text-xs" :class="getRatingColor(user.average_rating)">
                      {{ renderStars(user.average_rating) }}
                    </div>
                  </div>
                </div>

                <div class="flex items-center justify-end pt-3 border-t border-gray-200 dark:border-gray-600">
                  <Link 
                    :href="route('ccmsrating.show', { id: user.encrypted_id })"
                    class="inline-flex items-center gap-2 text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 px-3 py-2 rounded-lg hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition-colors duration-200"
                  >
                    <EyeIcon class = "w-4 h-4" />
                  </Link>
                </div>
              </div>
            </div>

            <!-- Desktop Table View -->
            <table class="hidden lg:table min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">User</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Transaction Code</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Average Rating</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Ratings</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Stars</th>
                  <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="user in ccmsratings.data" :key="user.ccms_user_id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                      <div class="flex-shrink-0 w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                        <span class="text-white text-sm font-semibold">
                          {{ user.ccmsUser.name.charAt(0).toUpperCase() }}
                        </span>
                      </div>
                      <div class="ml-4">
                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                          {{ user.ccmsUser.name }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white font-mono">
                    {{ user.ccmsUser.transaction_code || 'N/A' }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center gap-3">
                      <span class="text-2xl font-bold" :class="getRatingColor(user.average_rating)">
                        {{ user.average_rating.toFixed(1) }}
                      </span>
                      <span class="px-2 py-1 rounded-full text-xs font-medium" :class="getRatingBadgeColor(user.average_rating)">
                        {{ user.average_rating >= 4.5 ? 'Excellent' : user.average_rating >= 4.0 ? 'Great' : user.average_rating >= 3.0 ? 'Good' : user.average_rating >= 2.0 ? 'Fair' : 'Poor' }}
                      </span>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ user.total_ratings }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-lg" :class="getRatingColor(user.average_rating)" :title="`${user.average_rating.toFixed(1)} out of 5`">
                      {{ renderStars(user.average_rating) }}
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <Link 
                      :href="route('ccmsrating.show', { id: user.encrypted_id })"
                      class="inline-flex items-center gap-2 text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 px-4 py-2 rounded-lg hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition-colors duration-200"
                    >
                      <EyeIcon class = "w-4 h-4" />
                    </Link>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div v-if="ccmsratings.data.length === 0" class="text-center py-12">
              <Star class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No ratings found</h3>
              <p class="text-gray-600 dark:text-gray-400">
                {{ searchQuery ? 'Try adjusting your search criteria' : 'No user ratings have been recorded yet' }}
              </p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.ccmsratings.data.length > 0" class="mt-6">
            <div class="flex justify-center mb-3">
              <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
                <template v-for="link in props.ccmsratings.links" :key="link.label">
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
                                                    Showing {{ props.ccmsratings.data.length }} of 
                                                    {{ props.ccmsratings.total }} results
                            </div>
                        </div>
          </div>
        </div>
      </div>

      <!-- Performance Summary -->
      <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Rating Distribution</h3>
          <div class="space-y-3">
            <div v-for="n in 5" :key="n" class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="text-sm text-gray-600 dark:text-gray-400">{{ 6 - n }} stars</span>
                <div class="text-yellow-500">{{ '★'.repeat(6 - n) }}{{ '☆'.repeat(n - 1) }}</div>
              </div>
              <span class="text-sm font-medium text-gray-900 dark:text-white">
                {{ props.ccmsratings.data.filter(user => Math.floor(user.average_rating) === 6 - n).length }} users
              </span>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Performance Overview</h3>
          <div class="space-y-4">
            <div>
              <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-600 dark:text-gray-400">Excellent (4.5+)</span>
                <span class="font-medium text-gray-900 dark:text-white">
                  {{ props.ccmsratings.data.filter(user => user.average_rating >= 4.5).length }} users
                </span>
              </div>
              <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-2">
                <div class="h-2 rounded-full bg-green-500 transition-colors duration-200"
                     :style="{ width: props.ccmsratings.data.length > 0 ? (props.ccmsratings.data.filter(user => user.average_rating >= 4.5).length / props.ccmsratings.data.length * 100) + '%' : '0%' }">
                </div>
              </div>
            </div>
            <div>
              <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-600 dark:text-gray-400">Good (3.0-4.4)</span>
                <span class="font-medium text-gray-900 dark:text-white">
                  {{ props.ccmsratings.data.filter(user => user.average_rating >= 3.0 && user.average_rating < 4.5).length }} users
                </span>
              </div>
              <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-2">
                <div class="h-2 rounded-full bg-blue-500 transition-colors duration-200"
                     :style="{ width: props.ccmsratings.data.length > 0 ? (props.ccmsratings.data.filter(user => user.average_rating >= 3.0 && user.average_rating < 4.5).length / props.ccmsratings.data.length * 100) + '%' : '0%' }">
                </div>
              </div>
            </div>
            <div>
              <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-600 dark:text-gray-400">Needs Improvement (&lt;3.0)</span>
                <span class="font-medium text-gray-900 dark:text-white">
                  {{ props.ccmsratings.data.filter(user => user.average_rating < 3.0).length }} users
                </span>
              </div>
              <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-2">
                <div class="h-2 rounded-full bg-red-500 transition-colors duration-200"
                     :style="{ width: props.ccmsratings.data.length > 0 ? (props.ccmsratings.data.filter(user => user.average_rating < 3.0).length / props.ccmsratings.data.length * 100) + '%' : '0%' }">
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
.no-scrollbar::-webkit-scrollbar {
    display: none;
  }
  .no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
  }
</style>