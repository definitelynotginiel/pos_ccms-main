<script setup lang="ts">
import { onMounted, ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

const props = defineProps({
  transactionCode: String,
  products: {
    type: Array,
    default: () => []
  },
  total: Number
})


const countdown = ref(2)

// Get current date and time
const currentDateTime = computed(() => {
  const now = new Date()
  const date = now.toLocaleDateString('en-US', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  })
  const time = now.toLocaleTimeString('en-US', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: true
  })
  return { date, time }
})

onMounted(() => {
  // print first (browser will open print dialog)
  // then start countdown to redirect (countdown won't be printed because of CSS below)
  window.print()

  const interval = setInterval(() => {
    countdown.value--
    if (countdown.value <= 0) {
      clearInterval(interval)
      router.visit(route('kiosk.index'))
    }
  }, 1000)
})
</script>

<template>
  <div class="receipt">
    <p class="datetime">{{ currentDateTime.date }} {{ currentDateTime.time }}</p>
    <!-- Cafe Header -->
    <h1 class="title">Czaeyra's Cafe & Resto</h1>
    <p class="subtitle">Thank you for dining with us!</p>
    <hr />

    <!-- Transaction Info -->
    <h2>Order Successful!</h2>
    <p>Transaction Code:</p>
    <p class="code"><strong>{{ transactionCode }}</strong></p>
    <!-- Product Table -->
<table class="product-list">
  <thead>
    <tr>
      <th>Item</th>
      <th>Qty</th>
      <th>Price</th>
      <th>SubTotal</th>
    </tr>
  </thead>
  <tbody>
    <tr v-for="(product, index) in products" :key="index">
      <td>{{ product.name }}</td>
      <td>{{ product.quantity }}</td>
      <td>{{ Number(product.price).toFixed(2) }}</td>
      <td>{{ (Number(product.price) * product.quantity).toFixed(2) }}</td>
    </tr>
  </tbody>
</table>

<hr />

<p><strong>Total: ₱{{ Number(total).toFixed(2) }}</strong></p>
<hr />

    <p>Please present this code to claim your order.</p>
    <p> <strong>NOT VALID FOR BIR PURPOSES – FOR INTERNAL USE ONLY</strong> </p>

    <!-- Auto Redirect Notice (hidden when printing) -->
    <p class="mt-4 text-gray-500 text-sm no-print">
      Returning to menu in <strong>{{ countdown }}</strong>s...
    </p>
  </div>
</template>

<style>
/* ===== Base Receipt ===== */
.receipt {
  width: 100%;
  max-width: 220px; /* 58mm paper */
  font-size: 14px;
  text-align: center;
  font-family: 'Courier New', Courier, monospace;
  margin: 0 auto;
  padding: 10px 0;
  color: #000;
}

.datetime {
  font-size: 11px;
  margin: 4px 0 8px 0;
  text-align: left;
}

/* ===== Header ===== */
.title {
  font-size: 16px;
  font-weight: bold;
  margin-bottom: 2px;
  text-transform: uppercase;
}

.subtitle {
  font-size: 12px;
  margin-bottom: 8px;
}

/* ===== Transaction Code ===== */
.code {
  font-size: 18px;
  margin: 8px 0;
  letter-spacing: 1px;
}

/* ===== Table for Items ===== */
.product-list {
  width: 100%;
  border-collapse: collapse;
  margin-top: 8px;
  text-align: left;
}

.product-list {
  width: 100%;
  border-collapse: collapse;
  margin-top: 8px;
  font-size: 14px;
}

.product-list th,
.product-list td {
  padding: 2px 3px;
  white-space: nowrap;
}

/* Set reasonable column widths for 58mm paper */
.product-list th:nth-child(1),
.product-list td:nth-child(1) {
  width: 40%; /* Item name */
  text-align: left;
}

.product-list th:nth-child(2),
.product-list td:nth-child(2) {
  width: 15%; /* Qty */
  text-align: center;
}

.product-list th:nth-child(3),
.product-list td:nth-child(3) {
  width: 20%; /* Price */
  text-align: center;
}

.product-list th:nth-child(4),
.product-list td:nth-child(4) {
  width: 25%; /* Sub Total */
  text-align: center;
}


/* ===== Horizontal Divider ===== */
hr {
  border: none;
  border-top: 1px dashed #000;
  margin: 10px 0;
}

/* ===== Totals ===== */
.total {
  text-align: right;
  font-weight: bold;
  font-size: 13px;
  margin-top: 5px;
}

/* ===== Footer ===== */
.footer {
  font-size: 11px;
  margin-top: 10px;
  line-height: 1.4;
}

/* ===== Print Handling ===== */
@media print {
  .no-print {
    display: none !important;
  }

  body * {
    visibility: hidden;
  }

  .receipt,
  .receipt * {
    visibility: visible;
  }

  .receipt {
    margin: 0;
    padding: 0;
    box-shadow: none;
  }
}

/* ===== Optional wider paper (80mm printer) ===== */
.receipt.w80 {
  max-width: 302px; /* 80mm */
}
</style>


