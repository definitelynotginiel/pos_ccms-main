<template>
  <div 
    class="relative overflow-visible rounded-xl group cursor-pointer transition-all duration-300 border-t-4"
    :class="borderTopClass"
  >
    <!-- Background gradient with animation -->
    <div 
      class="absolute inset-0 opacity-10 group-hover:opacity-20 transition-opacity duration-500"
      :class="gradientClass"
    ></div>
    
    <!-- Animated border -->
    <div 
      class="absolute inset-0 rounded-xl border-2 opacity-0 group-hover:opacity-100 transition-all duration-500"
      :class="borderClass"
    ></div>
    
    <!-- Main content -->
    <div class="relative rounded-xl p-6 backdrop-blur-sm border transition-all duration-300"
         :class="cardBackgroundClass">
      
      <!-- Header - Centered -->
      <div class="text-center mb-6">
        <h3 class="text-sm font-semibold uppercase tracking-wider mb-2 transition-colors duration-300"
            :class="titleTextClass">
          {{ title }}
        </h3>
      </div>
      
      <!-- Value and label - Centered -->
      <div class="text-center mb-6">
        <div class="flex items-baseline justify-center gap-2 mb-2 group-hover:scale-105 transition-transform duration-300">
          <span 
            class="text-3xl font-bold bg-gradient-to-r bg-clip-text text-transparent animate-gradient"
            :class="valueGradientClass"
          >
            ₱{{ formattedValue }}
          </span>
          <span 
            v-if="change"
            class="text-sm font-medium px-2 py-1 rounded-full transition-colors duration-300"
            :class="change > 0 ? 'bg-green-500/20 text-green-600 dark:text-green-400' : 'bg-red-500/20 text-red-600 dark:text-red-400'"
          >
            {{ change > 0 ? '+' : '' }}₱{{ Math.abs(change).toLocaleString() }}
          </span>
        </div>
        <p class="text-gray-600 dark:text-gray-400 text-sm transition-colors duration-300">
          {{ label }}
        </p>
      </div>
      
      <!-- Icon - Centered -->
      <div class="flex justify-center">
        <div class="relative">
          <!-- Icon with glow effect -->
          <div class="relative">
            <div 
              class="absolute inset-0 rounded-full blur-md opacity-50 group-hover:opacity-75 transition-opacity duration-300 hidden dark:block"
              :class="iconGlowClass"
            ></div>
            <component 
              :is="icon" 
              class="w-10 h-10 relative z-10 transition-transform duration-300 group-hover:scale-110"
              :class="iconColorClass"
            />
          </div>
        </div>
      </div>
      
      <!-- Comparison text (optional) -->
      <div v-if="comparison" class="mt-4 text-center">
        <p class="text-xs text-gray-500 dark:text-gray-400 transition-colors duration-300">
          {{ comparison }}
        </p>
      </div>
      
      <!-- Progress bar (optional) - Centered -->
      <div v-if="progress !== undefined" class="mt-6 text-center">
        <div class="inline-block w-full max-w-32">
          <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden mb-1 transition-colors duration-300">
            <div 
              class="h-full rounded-full transition-all duration-1000 ease-out"
              :class="progressBarClass"
              :style="{ width: `${Math.min(progress, 100)}%` }"
            ></div>
          </div>
          <span class="text-xs text-gray-500 dark:text-gray-400 transition-colors duration-300">{{ progress }}%</span>
        </div>
      </div>
      
      <!-- Loading shimmer -->
      <div 
        v-if="loading"
        class="absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent animate-shimmer dark:via-white/5"
      ></div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { TrendingUpIcon, TrendingDownIcon } from 'lucide-vue-next';

interface Props {
  title: string;
  value?: string | number | null;
  label?: string;
  icon: any;
  borderColor?: 'blue' | 'green' | 'orange' | 'red' | 'purple' | 'indigo' | 'yellow';
  iconColor?: 'blue' | 'green' | 'orange' | 'red' | 'purple' | 'indigo' | 'yellow' | 'white';
  valueColor?: 'blue' | 'green' | 'orange' | 'red' | 'purple' | 'indigo' | 'yellow' | 'white';
  trend?: number; // Percentage trend (-10, 5, etc.)
  change?: number; // Absolute change in pesos (+500, -300, etc.)
  progress?: number; // Progress percentage (0-100)
  comparison?: string; // "vs. yesterday", "vs. last week", etc.
  loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  borderColor: 'green',
  iconColor: 'white',
  valueColor: 'green',
  loading: false
});

// Enhanced color mappings for dark mode
const colorMap = {
  blue: {
    gradient: 'from-blue-500/20 to-cyan-500/20',
    border: 'border-blue-500/50 dark:border-blue-400/50',
    icon: 'text-blue-500 dark:text-blue-400',
    value: 'from-blue-600 to-cyan-600 dark:from-blue-400 dark:to-cyan-400',
    glow: 'bg-blue-500',
    progress: 'bg-gradient-to-r from-blue-500 to-cyan-500',
    borderTop: 'border-blue-500 dark:border-blue-400'
  },
  green: {
    gradient: 'from-green-500/20 to-emerald-500/20',
    border: 'border-green-500/50 dark:border-green-400/50',
    icon: 'text-green-500 dark:text-green-400',
    value: 'from-green-600 to-emerald-600 dark:from-green-400 dark:to-emerald-400',
    glow: 'bg-green-500',
    progress: 'bg-gradient-to-r from-green-500 to-emerald-500',
    borderTop: 'border-green-500 dark:border-green-400'
  },
  orange: {
    gradient: 'from-orange-500/20 to-amber-500/20',
    border: 'border-orange-500/50 dark:border-orange-400/50',
    icon: 'text-orange-500 dark:text-orange-400',
    value: 'from-orange-600 to-amber-600 dark:from-orange-400 dark:to-amber-400',
    glow: 'bg-orange-500',
    progress: 'bg-gradient-to-r from-orange-500 to-amber-500',
    borderTop: 'border-orange-500 dark:border-orange-400'
  },
  red: {
    gradient: 'from-red-500/20 to-rose-500/20',
    border: 'border-red-500/50 dark:border-red-400/50',
    icon: 'text-red-500 dark:text-red-400',
    value: 'from-red-600 to-rose-600 dark:from-red-400 dark:to-rose-400',
    glow: 'bg-red-500',
    progress: 'bg-gradient-to-r from-red-500 to-rose-500',
    borderTop: 'border-red-500 dark:border-red-400'
  },
  purple: {
    gradient: 'from-purple-500/20 to-fuchsia-500/20',
    border: 'border-purple-500/50 dark:border-purple-400/50',
    icon: 'text-purple-500 dark:text-purple-400',
    value: 'from-purple-600 to-fuchsia-600 dark:from-purple-400 dark:to-fuchsia-400',
    glow: 'bg-purple-500',
    progress: 'bg-gradient-to-r from-purple-500 to-fuchsia-500',
    borderTop: 'border-purple-500 dark:border-purple-400'
  },
  indigo: {
    gradient: 'from-indigo-500/20 to-violet-500/20',
    border: 'border-indigo-500/50 dark:border-indigo-400/50',
    icon: 'text-indigo-500 dark:text-indigo-400',
    value: 'from-indigo-600 to-violet-600 dark:from-indigo-400 dark:to-violet-400',
    glow: 'bg-indigo-500',
    progress: 'bg-gradient-to-r from-indigo-500 to-violet-500',
    borderTop: 'border-indigo-500 dark:border-indigo-400'
  },
  yellow: {
    gradient: 'from-yellow-500/20 to-amber-500/20',
    border: 'border-yellow-500/50 dark:border-yellow-400/50',
    icon: 'text-yellow-500 dark:text-yellow-400',
    value: 'from-yellow-600 to-amber-600 dark:from-yellow-400 dark:to-amber-400',
    glow: 'bg-yellow-500',
    progress: 'bg-gradient-to-r from-yellow-500 to-amber-500',
    borderTop: 'border-yellow-500 dark:border-yellow-400'
  },
  white: {
    gradient: 'from-gray-500/20 to-gray-400/20',
    border: 'border-gray-400/50 dark:border-gray-300/50',
    icon: 'text-gray-600 dark:text-gray-300',
    value: 'from-gray-700 to-gray-500 dark:from-gray-300 dark:to-gray-100',
    glow: 'bg-gray-400',
    progress: 'bg-gradient-to-r from-gray-500 to-gray-400',
    borderTop: 'border-gray-400 dark:border-gray-300'
  }
};

// Computed properties
const gradientClass = computed(() => colorMap[props.borderColor].gradient);
const borderClass = computed(() => colorMap[props.borderColor].border);
const iconColorClass = computed(() => colorMap[props.iconColor].icon);
const valueGradientClass = computed(() => colorMap[props.valueColor].value);
const iconGlowClass = computed(() => colorMap[props.iconColor].glow);
const progressBarClass = computed(() => colorMap[props.borderColor].progress);
const borderTopClass = computed(() => colorMap[props.borderColor].borderTop);

// Dark mode classes
const cardBackgroundClass = computed(() => 
  'bg-gradient-to-br from-white to-gray-50/90 dark:from-slate-800/90 dark:to-slate-900/90 shadow-lg dark:shadow-none border-white/20 dark:border-white/10 group-hover:border-white/30 dark:group-hover:border-white/20'
);

const titleTextClass = computed(() => 
  'text-gray-700 dark:text-gray-300'
);

const trendClass = computed(() => 
  props.trend && props.trend > 0 
    ? 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400' 
    : 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400'
);

const formattedValue = computed(() => {
  if (props.value === null || props.value === undefined) {
    return '0';
  }
  
  // Format numbers with commas
  if (typeof props.value === 'number') {
    return props.value.toLocaleString();
  }
  
  return props.value.toString();
});
</script>

<style scoped>
@keyframes gradient {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}

@keyframes shimmer {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}

.animate-gradient {
  background-size: 200% 200%;
  animation: gradient 3s ease infinite;
}

.animate-shimmer {
  animation: shimmer 2s infinite;
}

/* Smooth transitions for dark mode */
* {
  transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}
</style>