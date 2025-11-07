<script setup lang="ts">
import { Pie } from 'vue-chartjs'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  ArcElement,
} from 'chart.js'
import { computed, ref, onMounted, onUnmounted } from 'vue'

// Register Chart.js components
ChartJS.register(Title, Tooltip, Legend, ArcElement)

const props = defineProps<{
  bestSellers: { name: string; total_sold: number }[]
}>()

// Dark mode detection
const isDark = ref(false)

function checkDarkMode() {
  isDark.value = document.documentElement.classList.contains('dark')
}

onMounted(() => {
  checkDarkMode()
  // Watch for dark mode changes
  const observer = new MutationObserver(checkDarkMode)
  observer.observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['class']
  })
  onUnmounted(() => observer.disconnect())
})

// Reactive Chart Data
const chartData = computed(() => ({
  labels: props.bestSellers.map(item => item.name),
  datasets: [
    {
      label: 'Total Sold',
      data: props.bestSellers.map(item => item.total_sold),
      backgroundColor: [
        '#34D399', // green
        '#60A5FA', // blue
        '#FBBF24', // yellow
        '#F87171', // red
        '#A78BFA', // purple
        '#F472B6', // pink
        '#4ADE80', // light green
        '#38BDF8', // light blue
      ],
      borderColor: isDark.value ? '#374151' : '#e5e7eb',
      borderWidth: 2,
    },
  ],
}))

// Chart Options - Now responsive to dark mode
const chartOptions = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: 'bottom' as const,
      labels: {
        color: isDark.value ? '#ffffff' : '#000000',
        font: {
          size: 12
        }
      },
    },
    title: {
      display: true,
      text: 'Best Seller Products',
      color: isDark.value ? '#ffffff' : '#000000',
      font: {
        size: 16,
        weight: 'bold' as const
      }
    },
    tooltip: {
      backgroundColor: isDark.value ? '#1f2937' : '#ffffff',
      titleColor: isDark.value ? '#ffffff' : '#000000',
      bodyColor: isDark.value ? '#ffffff' : '#000000',
      borderColor: isDark.value ? '#374151' : '#e5e7eb',
      borderWidth: 1
    }
  },
}))
</script>

<template>
  <div class="p-6 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 h-[450px] flex items-center justify-center transition-colors duration-300">
    <Pie :data="chartData" :options="chartOptions" />
  </div>
</template>