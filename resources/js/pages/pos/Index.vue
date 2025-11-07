<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, Head, router, usePage } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { XIcon, ShoppingBasket, ShoppingCartIcon, SearchIcon, FilterIcon } from 'lucide-vue-next';
import { route } from 'ziggy-js';

// breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Ordering System', href: 'pos/Index' },
];

// props from backend
const props = defineProps<{
    menus: Array<any>;
}>();

const selectedMenu = ref<any|null>(null);
const toastMessage = ref<string|null>(null);
const searchQuery = ref('');
const activeFilter = ref('all');
const productSearchQuery = ref('');

const page = usePage() as any;

watch(() => page.props.flash?.success, (val) => {
  if (val) {
    showToast(val);
  }
});

// Filter menus based on search and active filter
const filteredMenus = ref(props.menus);

function filterMenus() {
  let filtered = props.menus;

  // Apply search filter
  if (searchQuery.value) {
    filtered = filtered.filter(menu => 
      menu.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      menu.description.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
  }

  // Apply status filter
  if (activeFilter.value === 'active') {
    filtered = filtered.filter(menu => menu.isActive);
  } else if (activeFilter.value === 'inactive') {
    filtered = filtered.filter(menu => !menu.isActive);
  }

  filteredMenus.value = filtered;
}

// Filter products in drawer based on search
const filteredProducts = computed(() => {
  if (!selectedMenu.value) return [];
  
  let products = selectedMenu.value.selling_products;
  
  if (productSearchQuery.value) {
    const query = productSearchQuery.value.toLowerCase();
    products = products.filter(product => 
      product.name.toLowerCase().includes(query) ||
      product.description.toLowerCase().includes(query)
    );
  }
  
  return products;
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
        showToast(`${menu.name} is currently unavailable!`);
        return;
    }
    selectedMenu.value = menu;
    productSearchQuery.value = ''; // Reset product search when opening new menu
}

const handleAddToCart = (product: any) => {
  if (!product.isActive) {
    showToast(`${product.name} is currently unavailable!`);
    return;
  }

    router.post(route('pos.addToCart'), {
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
    <Head title="Ordering System" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Toast Notification -->
        <div v-if="toastMessage"
            class="fixed top-5 left-1/2 transform -translate-x-1/2 bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg z-[9999] flex items-center gap-2 animate-fade-in">
            <ShoppingBasket class="w-4 h-4" />
            <span class="font-medium">{{ toastMessage }}</span>
        </div>

        <div class="min-h-screen bg-gray-50/30 dark:bg-gray-900/30 py-6 px-4 sm:px-6 lg:px-8">
            <!-- Search and Filter Section -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6 mb-8">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Menu Categories</h2>
                        <p class="text-gray-600 dark:text-gray-400 text-sm mt-1">Select a category to view products</p>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row items-stretch gap-3 w-full lg:w-auto">
                        <!-- Search Bar -->
                        <div class="relative flex-1">
                            <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                            <input 
                                v-model="searchQuery"
                                @input="filterMenus"
                                type="text"
                                placeholder="Search categories..."
                                class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:focus:ring-orange-400 text-gray-900 dark:text-white bg-white dark:bg-gray-700 placeholder-gray-500 dark:placeholder-gray-400"
                            />
                        </div>

                        
                    </div>
                </div>
            </div>

            <!-- Menus Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <div 
                    v-for="menu in filteredMenus" 
                    :key="menu.id"
                    class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden transition-all duration-200 hover:shadow-xl hover:scale-105 group"
                    :class="!menu.isActive ? 'opacity-60' : ''"
                >
                    <!-- Menu Image -->
                    <div class="relative h-48 overflow-hidden">
                        <img 
                            :src="`/storage/${menu.image_path}`" 
                            :alt="menu.name"
                            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                        />
                        <!-- Status Badge -->
                        <div class="absolute top-3 right-3">
                            <span 
                                v-if="menu.isActive"
                                class="bg-green-500 text-white text-xs font-semibold px-3 py-1 rounded-full shadow-lg"
                            >
                                Available
                            </span>
                            <span 
                                v-else
                                class="bg-red-500 text-white text-xs font-semibold px-3 py-1 rounded-full shadow-lg"
                            >
                                Unavailable
                            </span>
                        </div>
                    </div>

                    <!-- Card Content -->
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2 line-clamp-1">
                            {{ menu.name }}
                        </h3>

                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4 line-clamp-2">
                            {{ menu.description }}
                        </p>

                        <!-- Card Footer -->
                        <button
                            @click="handleSeeMore(menu)"
                            :disabled="!menu.isActive"
                            class="w-full flex items-center justify-center gap-2 text-white bg-orange-500 hover:bg-orange-600 focus:ring-4 focus:outline-none focus:ring-orange-300 font-medium rounded-lg text-sm px-4 py-3 transition-all duration-200 disabled:bg-gray-400 disabled:cursor-not-allowed"
                        >
                            <ShoppingBasket class="w-4 h-4" />
                            <span>View Products</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="filteredMenus.length === 0" class="text-center py-12">
                <ShoppingBasket class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No categories found</h3>
                <p class="text-gray-600 dark:text-gray-400">Try adjusting your search or filter criteria.</p>
            </div>

            <!-- Products Drawer Modal -->
            <div 
                v-if="selectedMenu" 
                class="fixed inset-0 z-50 flex justify-end bg-black/50 transition-opacity duration-300"
            >
                <div class="w-full max-w-2xl h-full bg-white dark:bg-gray-800 shadow-2xl flex flex-col transform transition-transform duration-300">
                    <!-- Header -->
                    <div class="flex items-center justify-between p-6 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                        <div class="flex-1">
                            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">{{ selectedMenu.name }}</h2>
                            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ selectedMenu.description }}</p>
                        </div>
                        <button 
                            @click="selectedMenu = null"
                            class="p-2 text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors duration-200 ml-4"
                        >
                            <XIcon class="w-6 h-6" />
                        </button>
                    </div>

                    <!-- Product Search Bar -->
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
                        <div class="relative">
                            <SearchIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
                            <input 
                                v-model="productSearchQuery"
                                type="text"
                                placeholder="Search products in this category..."
                                class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:focus:ring-orange-400 text-gray-900 dark:text-white bg-white dark:bg-gray-800 placeholder-gray-500 dark:placeholder-gray-400"
                            />
                            <button
                                v-if="productSearchQuery"
                                @click="productSearchQuery = ''"
                                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors duration-200"
                            >
                                <XIcon class="w-4 h-4" />
                            </button>
                        </div>
                        <div class="flex items-center justify-between mt-2">
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                {{ filteredProducts.length }} product{{ filteredProducts.length !== 1 ? 's' : '' }} found
                            </p>
                            <button
                                v-if="productSearchQuery"
                                @click="productSearchQuery = ''"
                                class="text-sm text-orange-500 hover:text-orange-600 font-medium transition-colors duration-200"
                            >
                                Clear search
                            </button>
                        </div>
                    </div>

                    <!-- Products List -->
                    <div class="flex-1 overflow-y-auto p-6">
                        <div v-if="filteredProducts.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div 
                                v-for="prod in filteredProducts" 
                                :key="prod.id"
                                class="bg-gray-50 dark:bg-gray-700/50 rounded-xl border border-gray-200 dark:border-gray-600 p-4 transition-all duration-200 hover:shadow-md group"
                                :class="!prod.isActive ? 'opacity-60' : ''"
                            >
                                <!-- Product Image -->
                                <div class="relative h-40 mb-3 rounded-lg overflow-hidden">
                                    <img 
                                        :src="`/storage/${prod.image_path}`" 
                                        :alt="prod.name"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                    />
                                    <!-- Product Status -->
                                    <div class="absolute top-2 right-2">
                                        <span 
                                            v-if="prod.isActive"
                                            class="bg-green-500 text-white text-xs font-semibold px-2 py-1 rounded-full shadow-lg"
                                        >
                                            Available
                                        </span>
                                        <span 
                                            v-else
                                            class="bg-red-500 text-white text-xs font-semibold px-2 py-1 rounded-full shadow-lg"
                                        >
                                            Unavailable
                                        </span>
                                    </div>
                                    <!-- Price Badge -->
                                    <div class="absolute bottom-2 left-2">
                                        <span class="bg-orange-500 text-white text-sm font-bold px-3 py-1 rounded-full shadow-lg">
                                            ₱{{ prod.price }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Product Info -->
                                <div class="space-y-2">
                                    <h3 class="font-semibold text-gray-900 dark:text-white line-clamp-1">
                                        {{ prod.name }}
                                    </h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2">
                                        {{ prod.description }}
                                    </p>
                                </div>

                                <!-- Add to Cart Button -->
                                <button
                                    @click="handleAddToCart(prod)"
                                    :disabled="!prod.isActive"
                                    class="w-full mt-3 flex items-center justify-center gap-2 text-white bg-orange-500 hover:bg-orange-600 font-medium rounded-lg text-sm px-4 py-2.5 transition-all duration-200 disabled:bg-gray-400 disabled:cursor-not-allowed group-hover:scale-105"
                                >
                                    <ShoppingBasket class="w-4 h-4" />
                                    <span>Add to Cart</span>
                                </button>
                            </div>
                        </div>

                        <!-- No Products State -->
                        <div v-else class="text-center py-12">
                            <ShoppingBasket class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" />
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                                {{ productSearchQuery ? 'No products found' : 'No products available' }}
                            </h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">
                                {{ productSearchQuery ? 'Try a different search term' : 'This category doesn\'t have any products yet.' }}
                            </p>
                            <button
                                v-if="productSearchQuery"
                                @click="productSearchQuery = ''"
                                class="inline-flex items-center gap-2 text-orange-500 hover:text-orange-600 font-medium transition-colors duration-200"
                            >
                                <XIcon class="w-4 h-4" />
                                Clear search
                            </button>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="p-6 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
                        <button
                            @click="router.visit(route('pos.cart'))"
                            class="w-full flex items-center justify-center gap-3 bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-6 rounded-lg shadow-lg transition-all duration-200 hover:shadow-xl"
                        >
                            <ShoppingBasket class="w-5 h-5" />
                            <span class="text-lg">View Cart & Checkout</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Floating Cart Button -->
<button
  v-if="page.props.cartCount > 0 && !selectedMenu"
  @click="router.visit(route('pos.cart'))"
  class="fixed bottom-6 right-6 z-[999] bg-green-500 hover:bg-green-600 text-white rounded-full shadow-lg flex items-center justify-center transition-transform transform hover:scale-110"
  style="width: 64px; height: 64px;"
  :class="{'animate-bounce': page.props.cartCount > 0}"
>
  <div class="relative">
    <ShoppingCartIcon class="w-7 h-7" />
    <span
      v-if="page.props.cartCount && page.props.cartCount > 0"
      class="absolute -top-4 -right-4 bg-red-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full"
    >
      {{ page.props.cartCount }}
    </span>
  </div>
</button>

    </AppLayout>
</template>

<style scoped>
.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.animate-fade-in {
    animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translate(-50%, -20px);
    }
    to {
        opacity: 1;
        transform: translate(-50%, 0);
    }
}

/* Custom scrollbar for drawer */
.overflow-y-auto::-webkit-scrollbar {
    width: 6px;
}

.overflow-y-auto::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 3px;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

.dark .overflow-y-auto::-webkit-scrollbar-track {
    background: #374151;
}

.dark .overflow-y-auto::-webkit-scrollbar-thumb {
    background: #4b5563;
}

.dark .overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #6b7280;
}
@keyframes bounce {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-5px);
  }
}

.animate-bounce {
  animation: bounce 1s infinite;
}
</style>