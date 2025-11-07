<script setup lang="ts">
import KioskLayout from '@/layouts/KioskLayout.vue';
import { Head, router, usePage, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ref, watch, computed } from 'vue'
import type { BreadcrumbItemType } from '@/types';
import { 
  MinusIcon, 
  PlusIcon, 
  Trash2, 
  Check, 
  ShoppingCart, 
  Menu, 
  ArrowLeftIcon,
  ShieldIcon,
  ClockIcon,
  PackageIcon
} from 'lucide-vue-next'

// Props
const props = defineProps<{
  cartItems: Array<any>
}>()

// Reactive state
const toastMessage = ref<string | null>(null)
const isLoading = ref(false)
const removingItemId = ref<number | null>(null)
const page = usePage() as any

// Computed properties
const total = computed(() => {
  return props.cartItems.reduce((sum, item) => sum + (item.product.price * item.quantity), 0)
})

const itemCount = computed(() => {
  return props.cartItems.reduce((count, item) => count + item.quantity, 0)
})

// Watch Laravel flash messages
watch(() => page.props.flash?.success, (val: string) => {
  if (val) showToast(val)
})
watch(() => page.props.flash?.error, (val: string) => {
  if (val) showToast(val)
})

function showToast(message: string) {
  toastMessage.value = message
  setTimeout(() => {
    toastMessage.value = null
  }, 4000)
}

// Cart actions
const updateQuantity = async (item: any, qty: number) => {
  if (qty < 1) return
  if (qty > 99) {
    showToast('Maximum quantity per item is 99')
    return
  }
  
  isLoading.value = true
  try {
    await router.put(route('kiosk.updateCart', item.id), { quantity: qty })
  } finally {
    isLoading.value = false
  }
}

const removeItem = async (item: any) => {
  
  removingItemId.value = item.id
  try {
    await router.delete(route('kiosk.removeFromCart', item.id))
  } finally {
    removingItemId.value = null
  }
}

const clearCart = async () => {
  
  isLoading.value = true
  try {
    await router.delete(route('kiosk.clearCart'))
  } finally {
    isLoading.value = false
  }
}

// Checkout
const checkout = async () => {
  if (props.cartItems.length === 0) {
    showToast('Your cart is empty')
    return
  }
  
  isLoading.value = true
  try {
    await router.post(route('kiosk.checkout'))
  } finally {
    isLoading.value = false
  }
}

// breadcrumbs
const breadcrumbs: BreadcrumbItemType[] = [
  { title: 'Menu', href: '/kiosk' },
  { title: 'Cart', href: '/kiosk/cart' }
];
</script>

<template>
  <Head title="My Cart - Czaeyra's Kiosk" />
  <KioskLayout :breadcrumbs="breadcrumbs" :cartCount="itemCount">
    <div class="min-h-screen bg-gradient-to-br from-orange-50 to-pink-50 dark:from-gray-900 dark:to-gray-800 py-8 px-4">
      <!-- Enhanced Toast Notification -->
      <div v-if="toastMessage"
          class="fixed top-6 left-1/2 transform -translate-x-1/2 z-50 animate-bounce">
        <div class="bg-green-600 text-white px-8 py-4 rounded-2xl shadow-2xl flex items-center gap-3">
          <Check class="w-6 h-6" />
          <span class="text-lg font-semibold">{{ toastMessage }}</span>
        </div>
      </div>

      <div class="max-w-6xl mx-auto">
        <!-- Header Section -->
        <div class="text-center mb-12">
          <div class="flex items-center justify-center gap-4 mb-6">
            <div class="relative">
              <div class="absolute inset-0 bg-orange-500 rounded-full animate-ping opacity-20"></div>
              <ShoppingCart class="w-16 h-16 text-orange-600 relative z-10" />
            </div>
            <h1 class="text-5xl font-bold text-gray-900 dark:text-white">
              My Shopping Cart
            </h1>
          </div>
          <p class="text-2xl text-gray-600 dark:text-gray-300">
            Review your items and proceed to checkout
          </p>
        </div>

        <!-- Main Content -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
          <!-- Cart Items Section -->
          <div class="lg:col-span-2">
            <!-- Cart Header -->
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl p-8 mb-8">
              <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-4">
                  <div class="bg-orange-100 dark:bg-orange-900 p-3 rounded-2xl">
                    <PackageIcon class="w-8 h-8 text-orange-600" />
                  </div>
                  <div>
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white">
                      Cart Items ({{ itemCount }})
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-300">
                      Manage your selections
                    </p>
                  </div>
                </div>
                
                <button
                  v-if="props.cartItems.length > 0"
                  @click="clearCart"
                  :disabled="isLoading"
                  class="flex items-center gap-2 px-6 py-3 bg-red-500 hover:bg-red-600 disabled:bg-gray-400 text-white rounded-2xl font-semibold transition-all duration-300 transform hover:scale-105"
                >
                  <Trash2 class="w-5 h-5" />
                  Clear All
                </button>
              </div>
            </div>

            <!-- Empty Cart -->
            <div v-if="props.cartItems.length === 0" 
                class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl p-12 text-center">
              <div class="max-w-md mx-auto">
                <div class="w-32 h-32 mx-auto mb-8 bg-orange-100 dark:bg-orange-900 rounded-full flex items-center justify-center">
                  <ShoppingCart class="w-16 h-16 text-orange-500" />
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white mb-4">
                  Your cart is empty
                </h3>
                <p class="text-xl text-gray-600 dark:text-gray-300 mb-8">
                  Start adding some delicious items to your cart!
                </p>
                
                <Link
                  :href="route('kiosk.index')"
                  class="inline-flex items-center justify-center gap-3 w-full bg-gradient-to-r from-orange-500 to-pink-500 hover:from-orange-600 hover:to-pink-600 text-white py-4 px-8 rounded-2xl font-bold text-xl shadow-2xl transition-all duration-300 transform hover:scale-105"
                >
                  <Menu class="w-6 h-6" />
                  Browse Menu
                </Link>
              </div>
            </div>

            <!-- Cart Items List -->
            <div v-else class="space-y-6">
              <div
                v-for="item in props.cartItems"
                :key="item.id"
                class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl p-8 transition-all duration-300 hover:shadow-3xl border-2 border-transparent hover:border-orange-300 dark:hover:border-orange-600"
                :class="{ 'opacity-50': removingItemId === item.id }"
              >
                <div class="flex flex-col md:flex-row gap-6 items-center">
                  <!-- Product Image -->
                  <div class="flex-shrink-0">
                    <img
                      :src="`/storage/${item.product.image_path}`"
                      :alt="item.product.name"
                      class="w-32 h-32 md:w-40 md:h-40 object-cover rounded-2xl shadow-lg"
                    />
                  </div>

                  <!-- Product Info -->
                  <div class="flex-1 min-w-0">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2 truncate">
                      {{ item.product.name }}
                    </h3>
                    <p class="text-lg text-gray-600 dark:text-gray-300 mb-3 line-clamp-2">
                      {{ item.product.description }}
                    </p>
                    <div class="flex items-center gap-4">
                      <span class="text-3xl font-bold text-green-600 dark:text-green-400">
                        ₱{{ item.product.price }}
                      </span>
                      <span class="text-xl text-gray-500 dark:text-gray-400">
                        × {{ item.quantity }}
                      </span>
                      <span class="text-2xl font-bold text-orange-600">
                        = ₱{{ (item.product.price * item.quantity).toFixed(2) }}
                      </span>
                    </div>
                  </div>

                  <!-- Actions -->
                  <div class="flex flex-col gap-4">
                    <!-- Quantity Controls -->
                    <div class="flex items-center gap-2">
                      <button
                        @click="updateQuantity(item, item.quantity - 1)"
                        :disabled="isLoading || item.quantity <= 1"
                        class="w-12 h-12 flex items-center justify-center bg-orange-500 hover:bg-orange-600 disabled:bg-gray-300 dark:disabled:bg-gray-600 text-white rounded-2xl transition-all duration-300 transform hover:scale-110 disabled:scale-100"
                      >
                        <MinusIcon class="w-6 h-6" />
                      </button>
                      
                      <div class="w-20 h-12 flex items-center justify-center bg-gray-100 dark:bg-gray-700 rounded-2xl border-2 border-orange-200 dark:border-orange-800">
                        <span class="text-xl font-bold text-gray-900 dark:text-white">
                          {{ item.quantity }}
                        </span>
                      </div>
                      
                      <button
                        @click="updateQuantity(item, item.quantity + 1)"
                        :disabled="isLoading || item.quantity >= 99"
                        class="w-12 h-12 flex items-center justify-center bg-orange-500 hover:bg-orange-600 disabled:bg-gray-300 dark:disabled:bg-gray-600 text-white rounded-2xl transition-all duration-300 transform hover:scale-110 disabled:scale-100"
                      >
                        <PlusIcon class="w-6 h-6" />
                      </button>
                    </div>

                    <!-- Remove Button -->
                    <button
                      @click="removeItem(item)"
                      :disabled="removingItemId === item.id"
                      class="flex items-center justify-center gap-2 px-4 py-3 bg-red-500 hover:bg-red-600 disabled:bg-gray-400 text-white rounded-2xl font-semibold transition-all duration-300 transform hover:scale-105"
                    >
                      <Trash2 class="w-5 h-5" />
                      <span>Remove</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Order Summary Section -->
          <div class="lg:col-span-1">
            <div class="sticky top-8">
              <!-- Order Summary Card -->
              <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl p-8 mb-6">
                <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-6 flex items-center gap-3">
                  <Check class="w-8 h-8 text-green-500" />
                  Order Summary
                </h2>

                <!-- Pricing Breakdown -->
                <div class="space-y-4 mb-6">
                  <div class="flex justify-between items-center text-xl">
                    <span class="text-gray-600 dark:text-gray-300">Items ({{ itemCount }}):</span>
                    <span class="font-semibold text-gray-900 dark:text-white">₱{{ total.toFixed(2) }}</span>
                  </div>
                  
                  <div class="border-t-2 border-gray-200 dark:border-gray-600 pt-4 mt-4">
                    <div class="flex justify-between items-center">
                      <span class="text-2xl font-bold text-gray-900 dark:text-white">Total:</span>
                      <span class="text-3xl font-bold text-green-600 dark:text-green-400">
                        ₱{{ total.toFixed(2) }}
                      </span>
                    </div>
                  </div>
                </div>

                <!-- Checkout Button -->
                <button
                  @click="checkout"
                  :disabled="isLoading || props.cartItems.length === 0"
                  class="w-full flex items-center justify-center gap-3 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 disabled:from-gray-400 disabled:to-gray-500 text-white py-5 px-6 rounded-2xl font-bold text-xl shadow-2xl transition-all duration-300 transform hover:scale-105 disabled:scale-100 mb-4"
                >
                  <Check class="w-6 h-6" />
                  <span>{{ isLoading ? 'Processing...' : 'Proceed to Checkout' }}</span>
                </button>

                <!-- Security Badge -->
                <div class="flex items-center justify-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                  <ShieldIcon class="w-4 h-4" />
                  <span>Secure & Encrypted Checkout</span>
                </div>
              </div>

              <!-- Features Card -->
              <div class="bg-gradient-to-br from-orange-500 to-pink-500 rounded-3xl shadow-2xl p-8 text-white">
                <h3 class="text-2xl font-bold mb-6 flex items-center gap-3">
                  <ClockIcon class="w-6 h-6" />
                  Why Order With Us?
                </h3>
                
                <div class="space-y-4">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                      <Check class="w-4 h-4" />
                    </div>
                    <span class="text-lg">Fast Preparation</span>
                  </div>
                  
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                      <Check class="w-4 h-4" />
                    </div>
                    <span class="text-lg">Fresh Ingredients</span>
                  </div>
                  
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                      <Check class="w-4 h-4" />
                    </div>
                    <span class="text-lg">Best Quality</span>
                  </div>
                </div>
              </div>

              <!-- Back to Menu -->
              <Link
                :href="route('kiosk.index')"
                class="mt-6 w-full flex items-center justify-center gap-3 bg-gradient-to-r from-orange-500 to-pink-500 hover:from-orange-600 hover:to-pink-600 text-white py-4 px-6 rounded-2xl font-bold text-xl shadow-2xl transition-all duration-300 transform hover:scale-105"
              >
                <ArrowLeftIcon class="w-6 h-6" />
                Continue Shopping
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </KioskLayout>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.shadow-3xl {
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}
</style>