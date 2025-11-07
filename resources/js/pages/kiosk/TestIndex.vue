<script setup lang="ts">
import KioskLayout from '@/layouts/KioskLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { XIcon, ShoppingBasket } from 'lucide-vue-next';
import { route } from 'ziggy-js';

// breadcrumbs
const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Menu', href: '/kiosk' },
];

// props from backend
const props = defineProps<{
    menus: Array<any>;
    cartCount?: number;
}>();

const selectedMenu = ref<any|null>(null);
const toastMessage = ref<string|null>(null);

const page = usePage() as any;

watch(() => page.props.flash?.success, (val) => {
  if (val) {
    showToast(val);
  }
});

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
</script>

<template>
    <Head title="Kiosk - Order Here" />

    <!-- Use KioskLayout instead of AppLayout -->
    <KioskLayout :breadcrumbs="breadcrumbs" :cartCount="props.cartCount">

        <!-- Toast -->
        <div v-if="toastMessage"
            class="fixed top-20 left-1/2 transform -translate-x-1/2 bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg animate-bounce z-[9999]">
            {{ toastMessage }}
        </div>

        <!-- Welcome Section -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">
                Welcome to Czaeyra's Kiosk
            </h1>
            <p class="text-xl text-gray-600 dark:text-gray-300">
                Browse our menu and place your order
            </p>
        </div>

        <!-- Menus Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div v-for="menu in props.menus" :key="menu.id"
                class="w-full bg-white border border-gray-200 rounded-xl shadow-md hover:shadow-lg transition-shadow dark:bg-gray-800 dark:border-gray-700">

                <!-- Menu Image -->
                <img :src="`/storage/${menu.image_path}`" :alt="menu.name"
                    class="w-full h-48 object-cover rounded-t-xl" />

                <!-- Card Content -->
                <div class="p-6">
                    <div class="flex justify-between items-start mb-3">
                        <h5 class="text-xl font-semibold tracking-tight text-gray-900 dark:text-white">
                            {{ menu.name }}
                        </h5>
                        <span v-if="menu.isActive"
                            class="bg-green-100 text-green-800 text-xs font-semibold px-2 py-1 rounded-full">
                            Available
                        </span>
                        <span v-else
                            class="bg-red-100 text-red-800 text-xs font-semibold px-2 py-1 rounded-full">
                            Unavailable
                        </span>
                    </div>

                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                        {{ menu.description }}
                    </p>

                    <!-- Card Footer -->
                    <button
                        @click="handleSeeMore(menu)"
                        class="w-full text-center text-white bg-orange-500 hover:bg-orange-600 focus:ring-4 focus:outline-none focus:ring-orange-300 font-medium rounded-lg text-sm px-5 py-3 transition-colors">
                        View Products
                    </button>
                </div>
            </div>
        </div>

        <!-- Product Drawer Modal -->
        <div v-if="selectedMenu" class="fixed inset-0 z-50 flex">
            <!-- Backdrop -->
            <div @click="selectedMenu = null" class="fixed inset-0 bg-black bg-opacity-50"></div>
            
            <!-- Drawer -->
            <div class="ml-auto w-full max-w-2xl h-full bg-white dark:bg-gray-800 shadow-xl flex flex-col relative">
                <!-- Close button -->
                <button @click="selectedMenu = null"
                    class="absolute top-4 right-4 z-10 text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 bg-white dark:bg-gray-800 rounded-full p-2">
                    <XIcon class="w-6 h-6" />
                </button>

                <!-- Drawer Header -->
                <div class="p-6 border-b">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                        {{ selectedMenu.name }}
                    </h2>
                    <p class="text-gray-600 dark:text-gray-300">
                        Choose from our available products
                    </p>
                </div>

                <!-- Drawer Body -->
                <div class="flex-1 overflow-y-auto p-6">
                    <div v-if="selectedMenu.selling_products.length > 0" class="grid grid-cols-1 gap-6">
                        <div v-for="prod in selectedMenu.selling_products" :key="prod.id"
                            class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border hover:shadow-md transition-shadow">
                            
                            <img :src="`/storage/${prod.image_path}`" 
                                class="w-full h-40 object-cover rounded-lg mb-4" />
                            
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                    {{ prod.name }}
                                </h3>
                                <span v-if="prod.isActive"
                                    class="bg-green-100 text-green-800 text-xs font-semibold px-2 py-1 rounded-full">
                                    Available
                                </span>
                                <span v-else
                                    class="bg-red-100 text-red-800 text-xs font-semibold px-2 py-1 rounded-full">
                                    Unavailable
                                </span>
                            </div>
                            
                            <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">
                                {{ prod.description }}
                            </p>
                            
                            <div class="flex justify-between items-center">
                                <p class="text-xl font-bold text-orange-600">
                                    ₱{{ prod.price }}
                                </p>
                                
                                <button
                                    @click="handleAddToCart(prod)"
                                    :disabled="!prod.isActive"
                                    class="flex items-center gap-2 px-4 py-2 bg-orange-600 hover:bg-orange-700 disabled:bg-gray-400 text-white font-medium rounded-lg transition-colors">
                                    <ShoppingBasket class="w-4 h-4" />
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- No Products -->
                    <div v-else class="text-center py-12 text-gray-500 dark:text-gray-400">
                        <ShoppingBasket class="w-16 h-16 mx-auto mb-4 opacity-50" />
                        <p class="text-lg">No products available in this category.</p>
                    </div>
                </div>

                <!-- Drawer Footer - Go to Cart Button -->
                <div class="p-4 border-t bg-gray-50 dark:bg-gray-900">
                    <button
                        @click="router.visit(route('kiosk.cart'))"
                        class="w-full flex items-center justify-center gap-3 
                            bg-green-600 hover:bg-green-700 text-white font-semibold 
                            py-4 rounded-lg shadow-md transition-colors">
                        <ShoppingBasket class="w-5 h-5" />
                        <span>Go to Cart</span>
                        <span v-if="props.cartCount && props.cartCount > 0"
                            class="bg-white text-green-600 text-sm font-bold px-2 py-1 rounded-full">
                            {{ props.cartCount }}
                        </span>
                    </button>
                </div>
            </div>
        </div>

    </KioskLayout>
</template>