<script setup lang="ts">
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  LineElement,
  CategoryScale,
  LinearScale,
  PointElement,
  Filler,
} from 'chart.js'
import { Line } from 'vue-chartjs'

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  LineElement,
  CategoryScale,
  LinearScale,
  PointElement,
  Filler
)

const props = defineProps<{
  salesPerDay: { date: string; total: number }[]
}>()

const labels = props.salesPerDay.map(item => item.date)
const data = props.salesPerDay.map(item => item.total)

const chartData = {
  labels,
  datasets: [
    {
      label: 'Daily Sales',
      data,
      borderColor: '#4ade80',
      backgroundColor: '#22c55e33',
      tension: 0.3,
      fill: true,
    },
  ],
}

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
}
</script>

<template>
  <div class="h-[400px] w-full">
    <Line :data="chartData" :options="chartOptions" />
  </div>
</template>
