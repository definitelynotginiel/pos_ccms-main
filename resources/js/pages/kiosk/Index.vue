<script setup lang="ts">
import KioskLayout from '@/layouts/KioskLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, watch, onMounted, onUnmounted, computed } from 'vue';
import { XIcon, ShoppingBasket, ShoppingCartIcon, SearchIcon } from 'lucide-vue-next';
import { route } from 'ziggy-js';

// breadcrumbs
const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Menu', href: '/kiosk' },
];

// props from backend
const props = defineProps<{
    menus: Array<any>;
    promoProducts: Array<any>; // New prop for promo products
    cartCount?: number;
}>();

const selectedMenu = ref<any|null>(null);
const toastMessage = ref<string|null>(null);
const currentSlide = ref(0);
const carouselInterval = ref<number | null>(null);
const touchStartX = ref(0);
const touchEndX = ref(0);

const page = usePage() as any;

watch(() => page.props.flash?.success, (val) => {
  if (val) {
    showToast(val);
  }
});

// Carousel functionality
onMounted(() => {
  if (props.promoProducts && props.promoProducts.length > 0) {
    startCarousel();
  }
});

onUnmounted(() => {
  if (carouselInterval.value) {
    clearInterval(carouselInterval.value);
  }
});

function startCarousel() {
  carouselInterval.value = setInterval(() => {
    nextSlide();
  }, 4000); // Change slide every 4 seconds
}

function nextSlide() {
  if (props.promoProducts.length > 0) {
    currentSlide.value = (currentSlide.value + 1) % props.promoProducts.length;
  }
}

function prevSlide() {
  if (props.promoProducts.length > 0) {
    currentSlide.value = currentSlide.value === 0 
      ? props.promoProducts.length - 1 
      : currentSlide.value - 1;
  }
}

function goToSlide(index: number) {
  currentSlide.value = index;
  // Restart carousel
  if (carouselInterval.value) {
    clearInterval(carouselInterval.value);
    startCarousel();
  }
}

// show toast
function showToast(message: string) {
    toastMessage.value = message;
    setTimeout(() => {
        toastMessage.value = null;
    }, 3000);
}

function handleSeeMore(menu: any) {
    if (!menu.isActive) {
        showToast(`${menu.name} is inactive!`);
        return;
    }
    selectedMenu.value = menu;
}

const handleAddToCart = (product: any) => {
  if (!product.isActive) {
    showToast(`${product.name} is inactive!`);
    return;
  }

    // Change route to kiosk.addToCart
    router.post(route('kiosk.addToCart'), {
    product_id: product.id,
    quantity: 1
    }, {
    preserveScroll: true,
    onSuccess: () => {
        showToast(`${product.name} added to cart!`)
    }
    })
}

function handleTouchStart(e: TouchEvent) {
  touchStartX.value = e.changedTouches[0].screenX;
}

function handleTouchEnd(e: TouchEvent) {
  touchEndX.value = e.changedTouches[0].screenX;
  handleSwipe();
}

function handleSwipe() {
  const swipeThreshold = 50;
  const diff = touchStartX.value - touchEndX.value;

  if (Math.abs(diff) > swipeThreshold) {
    if (diff > 0) {
      nextSlide(); // Swipe left
    } else {
      prevSlide(); // Swipe right
    }
  }
}
</script>

<template>
    <Head title="Kiosk - Order Here" />

    <!-- Use KioskLayout instead of AppLayout -->
    <KioskLayout :breadcrumbs="breadcrumbs" :cartCount="props.cartCount">

        <!-- Fixed Cart Button - Top Right -->
        <div class="fixed top-16 right-4 z-40">
            <button
                v-if="props.cartCount > 0"
                @click="router.visit(route('kiosk.cart'))"
                class="relative bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white p-8 rounded-full shadow-2xl transition-all duration-300 transform hover:scale-110 animate-pulse">
                <ShoppingCartIcon class="w-12 h-12" />
                <span v-if="props.cartCount && props.cartCount > 0"
                    class="absolute -top-4 -right-4 bg-red-500 text-white text-2xl font-bold w-12 h-12 rounded-full flex items-center justify-center animate-bounce">
                    {{ props.cartCount > 99 ? '99+' : props.cartCount }}
                </span>
            </button>
        </div>

        <!-- Toast -->
        <div v-if="toastMessage"
            class="fixed top-40 left-1/2 transform -translate-x-1/2 bg-green-600 text-white px-12 py-6 rounded-2xl shadow-2xl animate-bounce z-[9999] text-2xl">
            {{ toastMessage }}
        </div>

        <!-- Welcome Section -->
        <div class="text-center mb-16">
            <h1 class="text-8xl font-bold text-gray-900 dark:text-white mt-16 mb-4">
                Welcome to Czaeyra's Kiosk
            </h1>
            <p class="text-4xl text-gray-600 dark:text-gray-300">
                Browse our menu and place your order
            </p>
        </div>

        <!-- Promo Carousel Section -->
        <div v-if="props.promoProducts && props.promoProducts.length > 0" class="mb-24">
            <div class="text-center mb-12">
                <h2 class="text-6xl font-bold text-orange-600 mb-4 animate-pulse">🔥 Special Promos 🔥</h2>
                <p class="text-4xl text-gray-600 dark:text-gray-300">Don't miss our amazing deals!</p>
            </div>
            
            <div class="relative max-w-6xl mx-auto">
                <!-- Carousel Container -->
                <div class="relative h-160 overflow-hidden rounded-4xl shadow-2xl"
                     @touchstart="handleTouchStart"
                     @touchend="handleTouchEnd">
                    <div 
                        v-for="(product, index) in props.promoProducts" 
                        :key="product.id"
                        :class="[
                            'absolute inset-0 transition-transform duration-500 ease-in-out',
                            index === currentSlide ? 'translate-x-0' : 
                            index < currentSlide ? '-translate-x-full' : 'translate-x-full'
                        ]"
                    >
                        <!-- Slide Content -->
                        <div class="relative h-full bg-gradient-to-r from-orange-500 to-pink-500 flex items-center">
                            <!-- Background Pattern -->
                            <div class="absolute inset-0 opacity-10 bg-repeat" 
                                 style="background-image: url('data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2240%22 height=%2240%22 viewBox=%220 0 40 40%22><g fill=%22%23ffffff%22><circle cx=%2220%22 cy=%2220%22 r=%222%22/></g></svg>');">
                            </div>
                            
                            <!-- Content -->
                            <div class="relative z-10 flex items-center w-full px-16">
                                <!-- Left Side - Text Content -->
                                <div class="flex-1 text-white">
                                    <div class="animate-pulse mb-8">
                                        <span class="bg-yellow-400 text-orange-900 px-6 py-2 rounded-full text-2xl font-bold">
                                            LIMITED OFFER!
                                        </span>
                                    </div>
                                    <h3 class="text-6xl font-bold mb-6 animate-pulse">{{ product.name }}</h3>
                                    <p class="text-xl mb-8 opacity-90">{{ product.description }}</p>
                                    <div class="flex items-center gap-8 mb-12">
                                        <span class="text-8xl font-bold text-yellow-300">₱{{ product.price }}</span>
                                        <span v-if="product.isActive"
                                            class="bg-green-400 text-green-900 text-2xl font-semibold px-6 py-2 rounded-full animate-bounce">
                                            Available Now!
                                        </span>
                                    </div>
                                    <button
                                        @click="handleAddToCart(product)"
                                        :disabled="!product.isActive"
                                        class="flex items-center gap-4 bg-white text-orange-600 hover:bg-gray-100 disabled:bg-gray-300 font-bold py-6 px-12 rounded-full shadow-2xl transition-all duration-300 transform hover:scale-105 text-2xl">
                                        <ShoppingBasket class="w-10 h-10" />
                                        Add to Cart
                                    </button>
                                </div>
                                
                                <!-- Right Side - Product Image -->
                                <div class="flex-1 flex justify-center items-center">
                                    <div class="relative">
                                        <div class="absolute inset-0 bg-white rounded-full opacity-20 animate-ping"></div>
                                        <img 
                                            :src="`/storage/${product.image_path}`" 
                                            :alt="product.name"
                                            class="w-128 h-128 object-cover rounded-full shadow-2xl border-8 border-white animate-pulse"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Navigation Arrows -->
                

                <!-- Dots Indicator -->
                <div class="flex justify-center mt-12 space-x-4">
                    <button
                        v-for="(product, index) in props.promoProducts"
                        :key="`dot-${index}`"
                        @click="goToSlide(index)"
                        :class="[
                            'w-6 h-6 rounded-full transition-all duration-300',
                            index === currentSlide 
                                ? 'bg-orange-600 scale-125' 
                                : 'bg-gray-300 hover:bg-orange-300'
                        ]"
                    ></button>
                </div>
            </div>
        </div>

        <!-- Menus Section - Two Column, Horizontal Layout, Full Height, Touch Scroll -->
<div class="h-screen overflow-y-auto px-8 py-10 touch-pan-y scrollbar-thin scrollbar-thumb-orange-400 scrollbar-track-gray-200">
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
    <div
      v-for="menu in props.menus"
      :key="menu.id"
      class="flex bg-white dark:bg-gray-800 border-4 border-gray-200 dark:border-gray-700 rounded-3xl shadow-xl hover:shadow-2xl hover:scale-[1.02] transition-all duration-300 overflow-hidden"
    >
      <!-- Left: Image -->
      <div class="w-2/5 h-80 flex-shrink-0">
        <img
          :src="`/storage/${menu.image_path}`"
          :alt="menu.name"
          class="w-full h-full object-cover rounded-l-3xl"
        />
      </div>

      <!-- Right: Content -->
      <div class="flex-1 flex flex-col justify-between p-8">
        <div>
          <h5 class="text-3xl font-bold text-gray-900 dark:text-white mb-3">
            {{ menu.name }}
          </h5>
          <p class="text-xl text-gray-600 dark:text-gray-300 leading-relaxed line-clamp-4">
            {{ menu.description }}
          </p>
        </div>

        <button
          @click="handleSeeMore(menu)"
          class="mt-8 w-full text-center text-white bg-orange-500 hover:bg-orange-600 focus:ring-4 focus:outline-none focus:ring-orange-300 font-bold rounded-2xl text-2xl py-6 transition-all duration-300 hover:scale-105"
        >
          View Products
        </button>
      </div>
    </div>
  </div>
</div>



        <!-- Enhanced Product Drawer Modal -->
        <div v-if="selectedMenu" class="fixed inset-0 z-50 flex">
            <!-- Enhanced Backdrop -->
            <div @click="selectedMenu = null" class="fixed inset-0 bg-black/60 backdrop-blur-sm"></div>
            
            <!-- Enhanced Drawer -->
            <div class="ml-auto w-full max-w-6xl h-full bg-white dark:bg-gray-800 shadow-2xl flex flex-col relative overflow-hidden">
                <!-- Decorative Background -->
                <div class="absolute top-0 right-0 w-128 h-128 bg-gradient-to-bl from-orange-500/10 to-transparent rounded-full -mr-64 -mt-64"></div>
                
                <!-- Enhanced Close button -->
                <button @click="selectedMenu = null"
                    class="absolute top-12 right-12 z-20 text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-full p-6 shadow-2xl hover:shadow-2xl transition-all duration-300 hover:scale-110">
                    <XIcon class="w-12 h-12" />
                </button>

                <!-- Enhanced Drawer Header -->
                <div class="relative p-16 border-b-2 border-gray-200 dark:border-gray-700 bg-gradient-to-r from-orange-50 to-pink-50 dark:from-gray-700 dark:to-gray-600">
                    <h2 class="text-6xl font-bold text-gray-900 dark:text-white mb-4">
                        {{ selectedMenu.name }}
                    </h2>
                    <p class="text-4xl text-gray-600 dark:text-gray-300">
                        Choose from our {{ selectedMenu.selling_products?.length || 0 }} delicious products
                    </p>
                    <div class="absolute bottom-0 left-16 w-32 h-2 bg-gradient-to-r from-orange-500 to-pink-500 rounded-full"></div>
                </div>

                <!-- Enhanced Drawer Body -->
                <div class="flex-1 overflow-y-auto p-16">
                    <div v-if="selectedMenu.selling_products.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div v-for="prod in selectedMenu.selling_products" :key="prod.id"
                            class="group relative overflow-hidden bg-gradient-to-br from-white to-gray-50 dark:from-gray-700 dark:to-gray-800 rounded-4xl border-4 border-gray-100 dark:border-gray-600 hover:border-orange-300 dark:hover:border-orange-400 shadow-2xl hover:shadow-2xl transition-all duration-500 transform hover:-translate-y-2">
                            
                            <!-- Product Image with Enhanced Effects -->
                            <div class="relative overflow-hidden">
                                <img :src="`/storage/${prod.image_path}`" 
                                    class="w-full h-96 object-cover transition-transform duration-700 group-hover:scale-110" />
                                
                                <!-- Image Overlay -->
                                <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                                
                                <!-- Status Badge -->
                                <div class="absolute top-8 right-8">
                                    <span v-if="prod.isActive"
                                        class="bg-green-500 text-white text-2xl font-bold px-6 py-4 rounded-full shadow-2xl animate-pulse">
                                        🟢 Available
                                    </span>
                                    <span v-else
                                        class="bg-red-500 text-white text-2xl font-bold px-6 py-4 rounded-full shadow-2xl">
                                        🔴 Unavailable
                                    </span>
                                </div>

                                <!-- Price Badge -->
                                <div class="absolute top-8 left-8">
                                    <span class="bg-orange-500 text-white text-2xl font-bold px-6 py-4 rounded-full shadow-2xl">
                                        ₱{{ prod.price }}
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Enhanced Content -->
                            <div class="p-12">
                                <h3 class="text-4xl font-bold text-gray-900 dark:text-white mb-4 group-hover:text-orange-600 transition-colors duration-200">
                                    {{ prod.name }}
                                </h3>
                                
                                <div class="w-16 h-2 bg-gradient-to-r from-orange-500 to-pink-500 rounded-full mb-6 transition-all duration-500 group-hover:w-24"></div>
                                
                                <p class="text-2xl text-gray-600 dark:text-gray-300 mb-12 leading-relaxed">
                                    {{ prod.description }}
                                </p>
                                
                                <!-- Enhanced Add to Cart Button -->
                                <button
                                    @click="handleAddToCart(prod)"
                                    :disabled="!prod.isActive"
                                    class="w-full relative overflow-hidden bg-gradient-to-r from-orange-600 to-pink-600 hover:from-orange-700 hover:to-pink-700 disabled:from-gray-400 disabled:to-gray-500 text-white font-bold py-8 px-12 rounded-4xl shadow-2xl transition-all duration-300 transform group-hover:scale-105 disabled:cursor-not-allowed text-2xl">
                                    
                                    <!-- Button Shine Effect -->
                                    <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-1000"></div>
                                    
                                    <span class="relative flex items-center justify-center gap-4">
                                        <ShoppingBasket class="w-10 h-10" />
                                        {{ prod.isActive ? 'Add to Cart' : 'Unavailable' }}
                                    </span>
                                </button>
                            </div>

                            <!-- Decorative Corner -->
                            <div class="absolute bottom-0 right-0 w-32 h-32 bg-gradient-to-tl from-orange-500/20 to-transparent rounded-tl-full opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                        </div>
                    </div>

                    <!-- Enhanced No Products State -->
                    <div v-else class="text-center py-32">
                        <div class="relative">
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="w-64 h-64 bg-gradient-to-br from-orange-200 to-pink-200 rounded-full animate-pulse opacity-20"></div>
                            </div>
                            <ShoppingBasket class="relative w-48 h-48 mx-auto mb-12 text-gray-400 dark:text-gray-500" />
                        </div>
                        <h3 class="text-4xl font-bold text-gray-500 dark:text-gray-400 mb-4">No Products Available</h3>
                        <p class="text-4xl text-gray-400 dark:text-gray-500">This category is currently empty. Check back later!</p>
                    </div>
                </div>

                <!-- Enhanced Drawer Footer -->
                <div class="relative p-12 border-t-2 border-gray-200 dark:border-gray-700 bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800">
                    <button
                        @click="router.visit(route('kiosk.cart'))"
                        class="w-full relative overflow-hidden bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white font-bold py-10 px-12 rounded-4xl shadow-2xl transition-all duration-300 transform hover:scale-105 text-2xl">
                        
                        <!-- Button Shine Effect -->
                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -skew-x-12 -translate-x-full hover:translate-x-full transition-transform duration-1000"></div>
                        
                        <span class="relative flex items-center justify-center gap-8">
                            <ShoppingCartIcon class="w-12 h-12" />
                            <span>View My Cart</span>
                            <span v-if="props.cartCount && props.cartCount > 0"
                                class="bg-white text-green-600 text-2xl font-bold px-6 py-2 rounded-full animate-bounce">
                                {{ props.cartCount }}
                            </span>
                        </span>
                    </button>
                </div>
            </div>
        </div>

    </KioskLayout>
</template>

<style>
/* Custom height for carousel */
.h-160 {
    height: 40rem;
}

/* Custom width for product images */
.w-128 {
    width: 32rem;
}

.h-128 {
    height: 32rem;
}
/* Scrollbar customization */
.scrollbar-thin {
  scrollbar-width: thin;
}
.scrollbar-thumb-orange-400::-webkit-scrollbar-thumb {
  background-color: #fb923c;
  border-radius: 9999px;
}
.scrollbar-track-gray-200::-webkit-scrollbar-track {
  background-color: #e5e7eb;
}

/* Allow smooth touchscreen scrolling */
.touch-pan-y {
  -webkit-overflow-scrolling: touch;
  touch-action: pan-y;
}
</style>