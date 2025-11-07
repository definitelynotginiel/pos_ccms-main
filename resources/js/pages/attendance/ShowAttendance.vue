<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { route } from 'ziggy-js';
import { router } from '@inertiajs/vue3';
import { PlusCircle, Biohazard, SearchIcon, Clock, UserCheck, Calendar } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useToast } from 'vue-toastification';
import StatCard from '@/components/StatCard.vue';
import { debounce } from 'lodash'; // Add debounce

// Props
const props = defineProps<{
  attendance: {
    data: {
      email: string; 
      created_at: string; 
      id: number; 
      time_in: string | null; 
      time_out: string | null; 
      role: { id: number; name: string } | null;
      user_name: string;
    }[];
    links: { url: string | null; label: string; active: boolean }[];
  };
  countToday: number;
  filters: { search?: string };
}>();

const roleColors: Record<string, string> = {
  admin: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300',
  supervisor: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
  cashier: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
  crew: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
  default: 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300'
};

// for search
// Initialize search query from props
const searchQuery = ref(props.filters.search || "");

// Debounced search function
const performSearch = debounce((search) => {
  router.get(route('attendance.show'), 
    { search: search || '' },
    { 
      preserveState: true, 
      replace: true,
      only: ['attendance', 'filters'] // Only reload these props
    }
  );
}, 300);

// Watch for search changes and trigger server request
watch(searchQuery, (newSearch) => {
  performSearch(newSearch);
});

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Attendance Monitoring',
    href: '/attendance',
  },
];
</script>

<template>
  <Head title="Attendance Monitoring" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="min-h-screen bg-gray-50/30 dark:bg-gray-900/30 py-6 px-4 sm:px-6 lg:px-8">

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <StatCard
          title="Today's Attendance"
          label="Staff Present Today"
          :value="countToday"
          :icon="UserCheck"
          border-color="orange"
          icon-color="green"
          value-color="green"
        />
      </div>

      <!-- Main Content Card -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
        <!-- Header with Search -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
              <h2 class="text-xl font-bold text-gray-900 dark:text-white">Attendance Records</h2>
              <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Daily staff attendance and time tracking</p>
            </div>
            
            <div class="flex flex-col sm:flex-row items-stretch gap-3 w-full lg:w-auto">
              <!-- Search Bar -->
              <div class="relative flex-1">
                <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input 
                  v-model="searchQuery"
                  type="text"
                  placeholder="Search by name, email, or role..."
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
            v-for="attendance in props.attendance.data"
            :key="attendance.id"
            class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-600"
        >
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ attendance.user_name ?? 'N/A' }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ attendance.email }}</p>
                  </div>
                  <span 
                    :class="roleColors[attendance.role?.name?.toLowerCase()] || roleColors.default"
                    class="px-3 py-1 rounded-full text-xs font-medium capitalize"
                  >
                    {{ attendance.role?.name ?? 'N/A' }}
                  </span>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-3">
                  <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Time In</p>
                    <p class="font-medium text-gray-900 dark:text-white">
                      {{ attendance.time_in ? 
                        new Date(attendance.time_in).toLocaleTimeString('en-US', { 
                          hour: 'numeric', 
                          minute: '2-digit',
                          hour12: true 
                        }) : 'Not clocked in' 
                      }}
                    </p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Time Out</p>
                    <p class="font-medium text-gray-900 dark:text-white">
                      {{ attendance.time_out ? 
                        new Date(attendance.time_out).toLocaleTimeString('en-US', { 
                          hour: 'numeric', 
                          minute: '2-digit',
                          hour12: true 
                        }) : 'Not clocked out' 
                      }}
                    </p>
                  </div>
                </div>
                
                <div class="pt-3 border-t border-gray-200 dark:border-gray-600">
                  <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ new Date(attendance.created_at).toLocaleDateString('en-US', { 
                      year: 'numeric', 
                      month: 'long', 
                      day: 'numeric' 
                    }) }}
                  </p>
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
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Time In</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Time Out</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                </tr>
              </thead>
              <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="attendance in props.attendance.data" :key="attendance.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-200">
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                      <div class="flex-shrink-0 w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                        <span class="text-white text-sm font-semibold">
                          {{ (attendance.user_name ?? 'N/A').charAt(0).toUpperCase() }}
                        </span>
                      </div>
                      <div class="ml-4">
                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                          {{ attendance.user_name ?? 'N/A' }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ attendance.email }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span 
                      :class="roleColors[attendance.role?.name?.toLowerCase()] || roleColors.default"
                      class="px-3 py-1 rounded-full text-xs font-medium capitalize"
                    >
                      {{ attendance.role?.name ?? 'N/A' }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    <span :class="!attendance.time_in ? 'text-gray-400 italic' : 'text-green-600 dark:text-green-400 font-medium'">
                      {{ attendance.time_in ? 
                        new Date(attendance.time_in).toLocaleTimeString('en-US', { 
                          hour: 'numeric', 
                          minute: '2-digit',
                          hour12: true 
                        }) : 'Not clocked in' 
                      }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    <span :class="!attendance.time_out ? 'text-gray-400 italic' : 'text-blue-600 dark:text-blue-400 font-medium'">
                      {{ attendance.time_out ? 
                        new Date(attendance.time_out).toLocaleTimeString('en-US', { 
                          hour: 'numeric', 
                          minute: '2-digit',
                          hour12: true 
                        }) : 'Not clocked out' 
                      }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                    {{ new Date(attendance.created_at).toLocaleDateString('en-US', { 
                      year: 'numeric', 
                      month: 'short', 
                      day: 'numeric' 
                    }) }}
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Empty State -->
            <div v-if="props.attendance.data.length === 0" class="text-center py-12">
              <UserCheck class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No attendance records found</h3>
              <p class="text-gray-600 dark:text-gray-400">
                {{ searchQuery ? 'Try adjusting your search criteria' : 'No attendance records for today' }}
              </p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.attendance.data.length > 0" class="mt-6">
                        <div class="flex justify-center mb-3">
                            <nav class="flex flex-wrap sm:flex-nowrap gap-1 overflow-x-auto no-scrollbar justify-center">
                                <template v-for="link in props.attendance.links" :key="link.label">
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
                                                    Showing {{ props.attendance.data.length }} of 
                                                    {{ props.attendance.total }} results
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