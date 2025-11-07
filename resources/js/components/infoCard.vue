<template>
  <div 
    class="relative overflow-hidden rounded-xl group cursor-pointer transition-all duration-300 hover:scale-105 hover:shadow-2xl border-t-4 border-orange-500"
  >
    <!-- Background gradient with animation -->
    <div 
      class="absolute inset-0 opacity-10 group-hover:opacity-20 transition-opacity duration-500"
      :class="gradientClass"
    ></div>
    
    <!-- Main content -->
    <div class="relative rounded-xl p-4 shadow-lg backdrop-blur-sm border transition-all duration-300 h-32"
         :class="backgroundClass">
      
      <!-- Header - Top -->
      <div class="mb-3">
        <h3 class="text-sm font-semibold uppercase tracking-wider text-center"
            :class="titleClass">
          {{ title }}
        </h3>
      </div>
      
      <!-- Content Area - Icon Left, Value Right -->
      <div class="flex items-center justify-between h-16">
        <!-- Icon on Left -->
        <div class="relative">
          <div 
            class="absolute inset-0 rounded-full blur-md opacity-50 group-hover:opacity-75 transition-opacity duration-300"
            :class="iconGlowClass"
          ></div>
          <component 
            :is="icon" 
            class="w-10 h-10 relative z-10 transition-transform duration-300 group-hover:scale-110"
            :class="iconColorClass"
          />
        </div>
        
        <!-- Value on Right -->
        <div class="text-center">
          <span 
            class="text-2xl font-bold bg-gradient-to-r bg-clip-text text-transparent block"
            :class="valueGradientClass"
          >
            {{ formattedValue }}
          </span>
        </div>
      </div>
      
      <!-- Optional Change Indicator -->
      <div v-if="change" class="text-center mt-2">
        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium"
              :class="change > 0 ? 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400'">
          <TrendingUpIcon v-if="change > 0" class="w-3 h-3" />
          <TrendingDownIcon v-else class="w-3 h-3" />
          {{ change > 0 ? '+' : '' }}{{ Math.abs(change).toLocaleString() }}
        </span>
      </div>
      
      <!-- Loading shimmer -->
      <div 
        v-if="loading"
        class="absolute inset-0 bg-gradient-to-r from-transparent via-gray-200 to-transparent dark:via-white/10 animate-shimmer"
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
  icon: any;
  borderColor?: 'blue' | 'green' | 'orange' | 'red' | 'purple' | 'indigo' | 'yellow';
  iconColor?: 'blue' | 'green' | 'orange' | 'red' | 'purple' | 'indigo' | 'yellow';
  valueColor?: 'blue' | 'green' | 'orange' | 'red' | 'purple' | 'indigo' | 'yellow';
  change?: number; // Absolute change
  loading?: boolean;
  formatValue?: (value: string | number | null) => string;
}

const props = withDefaults(defineProps<Props>(), {
  borderColor: 'green',
  iconColor: 'green',
  valueColor: 'green',
  loading: false,
  formatValue: undefined
});

// Light/Dark mode color mappings
const colorMap = {
  blue: {
    gradient: 'from-blue-500/20 to-cyan-500/20',
    border: 'border-blue-500/50',
    icon: {
      light: 'text-blue-600',
      dark: 'text-blue-400'
    },
    value: {
      light: 'from-blue-600 to-cyan-600',
      dark: 'from-blue-400 to-cyan-400'
    },
    glow: 'bg-blue-500',
    progress: 'bg-gradient-to-r from-blue-500 to-cyan-500'
  },
  green: {
    gradient: 'from-green-500/20 to-emerald-500/20',
    border: 'border-green-500/50',
    icon: {
      light: 'text-green-600',
      dark: 'text-green-400'
    },
    value: {
      light: 'from-green-600 to-emerald-600',
      dark: 'from-green-400 to-emerald-400'
    },
    glow: 'bg-green-500',
    progress: 'bg-gradient-to-r from-green-500 to-emerald-500'
  },
  orange: {
    gradient: 'from-orange-500/20 to-amber-500/20',
    border: 'border-orange-500/50',
    icon: {
      light: 'text-orange-600',
      dark: 'text-orange-400'
    },
    value: {
      light: 'from-orange-600 to-amber-600',
      dark: 'from-orange-400 to-amber-400'
    },
    glow: 'bg-orange-500',
    progress: 'bg-gradient-to-r from-orange-500 to-amber-500'
  },
  red: {
    gradient: 'from-red-500/20 to-rose-500/20',
    border: 'border-red-500/50',
    icon: {
      light: 'text-red-600',
      dark: 'text-red-400'
    },
    value: {
      light: 'from-red-600 to-rose-600',
      dark: 'from-red-400 to-rose-400'
    },
    glow: 'bg-red-500',
    progress: 'bg-gradient-to-r from-red-500 to-rose-500'
  },
  purple: {
    gradient: 'from-purple-500/20 to-fuchsia-500/20',
    border: 'border-purple-500/50',
    icon: {
      light: 'text-purple-600',
      dark: 'text-purple-400'
    },
    value: {
      light: 'from-purple-600 to-fuchsia-600',
      dark: 'from-purple-400 to-fuchsia-400'
    },
    glow: 'bg-purple-500',
    progress: 'bg-gradient-to-r from-purple-500 to-fuchsia-500'
  },
  indigo: {
    gradient: 'from-indigo-500/20 to-violet-500/20',
    border: 'border-indigo-500/50',
    icon: {
      light: 'text-indigo-600',
      dark: 'text-indigo-400'
    },
    value: {
      light: 'from-indigo-600 to-violet-600',
      dark: 'from-indigo-400 to-violet-400'
    },
    glow: 'bg-indigo-500',
    progress: 'bg-gradient-to-r from-indigo-500 to-violet-500'
  },
  yellow: {
    gradient: 'from-yellow-500/20 to-amber-500/20',
    border: 'border-yellow-500/50',
    icon: {
      light: 'text-yellow-600',
      dark: 'text-yellow-400'
    },
    value: {
      light: 'from-yellow-600 to-amber-600',
      dark: 'from-yellow-400 to-amber-400'
    },
    glow: 'bg-yellow-500',
    progress: 'bg-gradient-to-r from-yellow-500 to-amber-500'
  }
};

// Computed properties with light/dark mode support
const gradientClass = computed(() => colorMap[props.borderColor].gradient);

const backgroundClass = computed(() => 
  'bg-gradient-to-br from-white to-gray-50 dark:from-slate-800/90 dark:to-slate-900/90 border-gray-200 dark:border-white/10 group-hover:border-gray-300 dark:group-hover:border-white/20'
);

const titleClass = computed(() => 
  'text-gray-600 dark:text-gray-300'
);

const iconColorClass = computed(() => 
  `${colorMap[props.iconColor].icon.light} dark:${colorMap[props.iconColor].icon.dark}`
);

const valueGradientClass = computed(() => 
  `${colorMap[props.valueColor].value.light} dark:${colorMap[props.valueColor].value.dark}`
);

const iconGlowClass = computed(() => colorMap[props.iconColor].glow);

const formattedValue = computed(() => {
  if (props.formatValue) {
    return props.formatValue(props.value);
  }
  
  if (props.value === null || props.value === undefined) {
    return 'N/A';
  }
  
  // Format large numbers with commas (NO currency symbol)
  if (typeof props.value === 'number' && props.value >= 1000) {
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
</style>