<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, usePage, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ref, watch, computed } from 'vue'
import { type BreadcrumbItem } from '@/types'
import { MinusIcon, PlusIcon, Trash2, Check, ShoppingCart, ArrowLeft, CreditCard, Shield, Truck, AlertCircle, PackageIcon, ClockIcon } from 'lucide-vue-next'

// Props
const props = defineProps<{
  cartItems: Array<any>
}>()

// Toast
const toastMessage = ref<string | null>(null)
const toastType = ref<'success' | 'error'>('success')
const page = usePage() as any
const isLoading = ref(false)
const removingItemId = ref<number | null>(null)

// Watch Laravel flash messages
watch(() => page.props.flash?.success, (val: string) => {
  if (val) {
    toastType.value = 'success'
    showToast(val)
  }
})
watch(() => page.props.flash?.error, (val: string) => {
  if (val) {
    toastType.value = 'error'
    showToast(val)
  }
})

function showToast(message: string) {
  toastMessage.value = message
  setTimeout(() => {
    toastMessage.value = null
  }, 4000)
}

// Safe price formatting
const formatPrice = (price: any) => {
  const numPrice = Number(price) || 0;
  return numPrice.toFixed(2);
};

// Computed properties
const total = computed(() => {
  return props.cartItems.reduce((sum, item) => {
    const price = Number(item.product.price) || 0;
    return sum + (price * item.quantity);
  }, 0);
});

const totalItems = computed(() => {
  return props.cartItems.reduce((sum, item) => sum + item.quantity, 0);
});

const getItemTotal = (item: any) => {
  const price = Number(item.product.price) || 0;
  return price * item.quantity;
};

// Cart actions
const updateQuantity = async (item: any, qty: number) => {
  if (qty < 1) return
  if (qty > 99) {
    toastType.value = 'error'
    showToast('Maximum quantity per item is 99')
    return
  }
  if (item.product.stock_quantity && qty > item.product.stock_quantity) {
    toastType.value = 'error'
    showToast(`Only ${item.product.stock_quantity} items available in stock`)
    return
  }
  
  isLoading.value = true
  try {
    await router.put(route('pos.updateCart', item.id), { quantity: qty }, {
      preserveScroll: true
    })
  } finally {
    isLoading.value = false
  }
}

const removeItem = async (item: any) => {
  
  removingItemId.value = item.id
  try {
    await router.delete(route('pos.removeFromCart', item.id), {
      preserveScroll: true
    })
  } finally {
    removingItemId.value = null
  }
}

const clearCart = async () => {
  
  isLoading.value = true
  try {
    await router.delete(route('pos.clearCart'), {
      preserveScroll: true
    })
  } finally {
    isLoading.value = false
  }
}

// Checkout
const checkout = async () => {
  if (props.cartItems.length === 0) {
    toastType.value = 'error'
    showToast('Your cart is empty')
    return
  }
  
  isLoading.value = true
  try {
    await router.post(route('pos.checkout'))
  } finally {
    isLoading.value = false
  }
}

// Breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Ordering System', href: '/pos' },
  { title: 'Point of Sale', href: '#' },
]
</script>

<template>
  <Head title="My Cart" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="min-h-screen bg-gradient-to-br from-orange-50 to-pink-50 dark:from-gray-900 dark:to-gray-800 py-6 px-4">
      <!-- Enhanced Toast Notification -->
      <div v-if="toastMessage"
          class="fixed top-4 left-1/2 transform -translate-x-1/2 z-50 animate-bounce">
        <div class="bg-green-600 text-white px-6 py-3 rounded-xl shadow-xl flex items-center gap-2">
          <Check class="w-5 h-5" />
          <span class="text-base font-semibold">{{ toastMessage }}</span>
        </div>
      </div>

      <div class="max-w-5xl mx-auto">
        <!-- Header Section -->
        <div class="text-center mb-8">
          <div class="flex items-center justify-center gap-3 mb-4">
            <div class="relative">
              <div class="absolute inset-0 bg-orange-500 rounded-full animate-ping opacity-20"></div>
              <ShoppingCart class="w-12 h-12 text-orange-600 relative z-10" />
            </div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
              My Shopping Cart
            </h1>
          </div>
          <p class="text-lg text-gray-600 dark:text-gray-300">
            Review your items and proceed to checkout
          </p>
        </div>

        <!-- Main Content -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Cart Items Section -->
          <div class="lg:col-span-2">
            <!-- Cart Header -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 mb-6">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                  <div class="bg-orange-100 dark:bg-orange-900 p-2 rounded-xl">
                    <PackageIcon class="w-6 h-6 text-orange-600" />
                  </div>
                  <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                      Cart Items ({{ totalItems }})
                    </h2>
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                      Manage your selections
                    </p>
                  </div>
                </div>
                
                <button
                  v-if="props.cartItems.length > 0"
                  @click="clearCart"
                  :disabled="isLoading"
                  class="flex items-center gap-2 px-4 py-2 bg-red-500 hover:bg-red-600 disabled:bg-gray-400 text-white rounded-xl font-semibold transition-all duration-300 transform hover:scale-105 text-sm"
                >
                  <Trash2 class="w-4 h-4" />
                  Clear All
                </button>
              </div>
            </div>

            <!-- Empty Cart -->
            <div v-if="props.cartItems.length === 0" 
                class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8 text-center">
              <div class="max-w-md mx-auto">
                <div class="w-24 h-24 mx-auto mb-6 bg-orange-100 dark:bg-orange-900 rounded-full flex items-center justify-center">
                  <ShoppingCart class="w-12 h-12 text-orange-500" />
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">
                  Your cart is empty
                </h3>
                <p class="text-base text-gray-600 dark:text-gray-300 mb-6">
                  Start adding some products to your cart!
                </p>
                
                <Link
                  :href="route('pos.index')"
                  class="inline-flex items-center justify-center gap-2 w-full bg-gradient-to-r from-orange-500 to-pink-500 hover:from-orange-600 hover:to-pink-600 text-white py-3 px-6 rounded-xl font-bold text-lg shadow-lg transition-all duration-300 transform hover:scale-105"
                >
                  <PlusIcon class="w-5 h-5" />
                  Start Shopping
                </Link>
              </div>
            </div>

            <!-- Cart Items List -->
            <div v-else class="space-y-4">
              <div
                v-for="item in props.cartItems"
                :key="item.id"
                class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 transition-all duration-300 hover:shadow-xl border-2 border-transparent hover:border-orange-300 dark:hover:border-orange-600"
                :class="{ 'opacity-50': removingItemId === item.id }"
              >
                <div class="flex flex-col sm:flex-row gap-4 items-center">
                  <!-- Product Image/Icon -->
<div class="flex-shrink-0">
                    <img
                      :src="`/storage/${item.product.image_path}`"
                      :alt="item.product.name"
                      class="w-32 h-32 md:w-40 md:h-40 object-cover rounded-2xl shadow-lg"
                    />
                  </div>

                  <!-- Product Info -->
                  <div class="flex-1 min-w-0">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1 truncate">
                      {{ item.product.name }}
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-2 line-clamp-2">
                      {{ item.product.description || 'No description available' }}
                    </p>
                    <div class="flex items-center gap-3">
                      <span class="text-xl font-bold text-green-600 dark:text-green-400">
                        ₱{{ formatPrice(item.product.price) }}
                      </span>
                      <span class="text-base text-gray-500 dark:text-gray-400">
                        × {{ item.quantity }}
                      </span>
                      <span class="text-lg font-bold text-orange-600">
                        = ₱{{ formatPrice(getItemTotal(item)) }}
                      </span>
                    </div>
                  </div>

                  <!-- Actions -->
                  <div class="flex flex-col gap-3">
                    <!-- Quantity Controls -->
                    <div class="flex items-center gap-2">
                      <button
                        @click="updateQuantity(item, item.quantity - 1)"
                        :disabled="isLoading || item.quantity <= 1"
                        class="w-10 h-10 flex items-center justify-center bg-orange-500 hover:bg-orange-600 disabled:bg-gray-300 dark:disabled:bg-gray-600 text-white rounded-xl transition-all duration-300 transform hover:scale-110 disabled:scale-100"
                      >
                        <MinusIcon class="w-4 h-4" />
                      </button>
                      
                      <div class="w-16 h-10 flex items-center justify-center bg-gray-100 dark:bg-gray-700 rounded-xl border-2 border-orange-200 dark:border-orange-800">
                        <span class="text-base font-bold text-gray-900 dark:text-white">
                          {{ item.quantity }}
                        </span>
                      </div>
                      
                      <button
                        @click="updateQuantity(item, item.quantity + 1)"
                        :disabled="isLoading || item.quantity >= 99 || (item.product.stock_quantity && item.quantity >= item.product.stock_quantity)"
                        class="w-10 h-10 flex items-center justify-center bg-orange-500 hover:bg-orange-600 disabled:bg-gray-300 dark:disabled:bg-gray-600 text-white rounded-xl transition-all duration-300 transform hover:scale-110 disabled:scale-100"
                      >
                        <PlusIcon class="w-4 h-4" />
                      </button>
                    </div>

                    <!-- Remove Button -->
                    <button
                      @click="removeItem(item)"
                      :disabled="removingItemId === item.id"
                      class="flex items-center justify-center gap-2 px-3 py-2 bg-red-500 hover:bg-red-600 disabled:bg-gray-400 text-white rounded-xl font-semibold transition-all duration-300 transform hover:scale-105 text-sm"
                    >
                      <Trash2 class="w-4 h-4" />
                      <span>Remove</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Order Summary Section -->
          <div class="lg:col-span-1">
            <div class="sticky top-6">
              <!-- Order Summary Card -->
              <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 mb-4">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                  <Check class="w-6 h-6 text-green-500" />
                  Order Summary
                </h2>

                <!-- Pricing Breakdown -->
                <div class="space-y-3 mb-4">
                  <div class="flex justify-between items-center text-base">
                    <span class="text-gray-600 dark:text-gray-300">Items ({{ totalItems }}):</span>
                    <span class="font-semibold text-gray-900 dark:text-white">₱{{ formatPrice(total) }}</span>
                  </div>
                  
                  <div class="border-t border-gray-200 dark:border-gray-600 pt-3 mt-3">
                    <div class="flex justify-between items-center">
                      <span class="text-lg font-bold text-gray-900 dark:text-white">Total:</span>
                      <span class="text-xl font-bold text-green-600 dark:text-green-400">
                        ₱{{ formatPrice(total) }}
                      </span>
                    </div>
                  </div>
                </div>

                <!-- Checkout Button -->
                <button
                  @click="checkout"
                  :disabled="isLoading || props.cartItems.length === 0"
                  class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 disabled:from-gray-400 disabled:to-gray-500 text-white py-3 px-4 rounded-xl font-bold text-lg shadow-lg transition-all duration-300 transform hover:scale-105 disabled:scale-100 mb-3"
                >
                  <CreditCard class="w-5 h-5" />
                  <span class="text-base">{{ isLoading ? 'Processing...' : 'Proceed to Checkout' }}</span>
                </button>

                <!-- Security Badge -->
                <div class="flex items-center justify-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                  <Shield class="w-3 h-3" />
                  <span>Secure & Encrypted Checkout</span>
                </div>
              </div>

              <!-- Back to Shopping -->
              <Link
                :href="route('pos.index')"
                class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-orange-500 to-pink-500 hover:from-orange-600 hover:to-pink-600 text-white py-3 px-4 rounded-xl font-bold text-lg shadow-lg transition-all duration-300 transform hover:scale-105"
              >
                <ArrowLeft class="w-5 h-5" />
                <span class="text-base">Continue Shopping</span>
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>