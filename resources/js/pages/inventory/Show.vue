<script setup lang="ts">

import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head , Link , router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { StepBack} from 'lucide-vue-next';
import { ref } from 'vue';
import FormCard from '@/components/FormCard.vue';

const props = defineProps<{
  product: { 
    encrypted_id: string; 
    id: number; 
    name: string; 
    price: number; 
    qty: number;
    critical_stacks: number;
    isActive: number;
    category: string;
    measurement: string;
    image_path: string;
    transaction_code: string;
    user: { name: string } 
  }
}>();

const product = props.product;
const page = usePage();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Inventory Module',
        href: '/Inventory',
    },
    {
        title: 'Product Inventory Stock',
        href: '/#',
    },
];
const qty = ref('');
const isSubmitting = ref(false);

function submit() {
  if (qty.value && !isSubmitting.value) {
    isSubmitting.value = true;

    router.post(route('inventory.store'), {
      id: props.product.id,
      name: props.product.name,
      qty: qty.value,
    }, {
      onFinish: () => {
        isSubmitting.value = false;
      }
    }, {
      onSuccess: () => {
        qty.value = ''; // Clear input on success
      }
    });
  }
}

</script>

<template>
    <Head title="Product Inventory" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="grid auto-rows-min gap-4 md:grid-cols-2">
                <div class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <div class="max-w-full h-full rounded-xl p-5 overflow-hidden shadow-lg bg-gradient-to-r from-orange-600 to-green-900">
                        <img v-if="product.image_path" :src="`/storage/${product.image_path}`" alt="img" class="w-full h-full object-cover rounded" />
                    </div>
                </div>
                 <FormCard title="Product Inventory" border-color="orange">
                    <form @submit.prevent="submit">
                        <div class="flex gap-5 my-2">
                            <h1 class="text-white">Product Inventory</h1>
                        </div>
                        <div class="sm:col-span-4">
                            <div class="mt-2">
                                <div class="flex items-center rounded-md bg-white/5 pl-3 outline-1 -outline-offset-1 outline-white/10 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-indigo-500">
                                    <div class="shrink-0 text-base text-gray-400 select-none sm:text-sm/6">Product ID/</div>
                                    <input type="text" :value="product.id" disabled class="block min-w-0 grow bg-transparent py-1.5 pr-3 pl-1 text-base text-white placeholder:text-gray-500 focus:outline-none sm:text-sm/6" />
                                </div>
                            </div>
                        </div>

                        <div class="sm:col-span-4">
                            <div class="mt-2">
                                <div class="flex items-center rounded-md bg-white/5 pl-3 outline-1 -outline-offset-1 outline-white/10 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-indigo-500">
                                    <div class="shrink-0 text-base text-gray-400 select-none sm:text-sm/6">Product Name/</div>
                                    <input type="text" :value="product.name" disabled class="block min-w-0 grow bg-transparent py-1.5 pr-3 pl-1 text-base text-white placeholder:text-gray-500 focus:outline-none sm:text-sm/6" />
                                </div>
                            </div>
                        </div>
                        
                        <div class="sm:col-span-2 sm:col-start-1">
                            <label class="block text-sm font-medium text-white">Enter Quantity to Inventory</label>
                            <input v-model="qty" type="number" class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6" />
                            <p v-if="page.props.flash.error" class="text-red-500 mt-2">{{ page.props.flash.error }}</p>
                        </div>
                        
                        <div class="flex justify-end gap-2 mt-4">
                            <button type="reset"
                                :disabled="isSubmitting"
                                :class="{ 'opacity-50 cursor-not-allowed': isSubmitting }"
                                class="px-3 py-1 rounded bg-gray-300">Cancel
                            </button>
                            <button 
                                type="submit" 
                                :disabled="isSubmitting || !qty"
                                :class="{ 'opacity-50': isSubmitting || !qty }"
                                class="px-3 py-1 rounded bg-green-500 text-white">
                                {{ isSubmitting ? 'Saving...' : 'Save' }}
                            </button>
                        </div>
                    </form>
                 </FormCard>
            </div>
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                <div class="max-w-full h-full rounded-2xl p-5 overflow-hidden shadow-lg bg-[#213448]  border-t-6 border-t-orange-500">
                    <div class="flex gap-5">
                        <h1 class="text-white">Product Record</h1>
                        <span 
                            :class="product.isActive ? 'badge bg-green-500 px-2 rounded-2xl' : 'badge bg-red-400 mx-2 px-2 rounded-2xl'">
                            {{ product.isActive ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <div class="mt-10 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                        <div class="sm:col-span-4">
                            <label for="username" class="block text-sm/6 font-medium text-white">Product Code</label>
                            <div class="mt-2">
                                <div class="flex items-center rounded-md bg-white/5 pl-3 outline-1 -outline-offset-1 outline-white/10 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-indigo-500">
                                    <div class="shrink-0 text-base text-gray-400 select-none sm:text-sm/6">Czaeyra's Cafe & Resto/</div>
                                    <input type="text" :value="product.transaction_code" disabled class="block min-w-0 grow bg-transparent py-1.5 pr-3 pl-1 text-base text-white placeholder:text-gray-500 focus:outline-none sm:text-sm/6" />
                                </div>
                            </div>
                        </div>

                        <div class="sm:col-span-4">
                            <label for="username" class="block text-sm/6 font-medium text-white">Product Name</label>
                            <div class="mt-2">
                                <div class="flex items-center rounded-md bg-white/5 pl-3 outline-1 -outline-offset-1 outline-white/10 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-indigo-500">
                                    <div class="shrink-0 text-base text-gray-400 select-none sm:text-sm/6">Czaeyra's Cafe & Resto/</div>
                                    <input type="text" :value="product.name" disabled class="block min-w-0 grow bg-transparent py-1.5 pr-3 pl-1 text-base text-white placeholder:text-gray-500 focus:outline-none sm:text-sm/6" />
                                </div>
                            </div>
                        </div>
                        <div class="sm:col-span-2 sm:col-start-1">
                            <label for="city" class="block text-sm/6 font-medium text-white">Price</label>
                            <div class="mt-2">
                                <input  :value="product.price" disabled class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6" />
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="city" class="block text-sm/6 font-medium text-white">Current Stock</label>
                            <div class="mt-2">
                                <input :value="product.qty" disabled class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6" />
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="city" class="block text-sm/6 font-medium text-white">Critical Stock</label>
                            <div class="mt-2">
                                <input :value="product.critical_stacks" disabled class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6" />
                            </div>
                        </div>

                        <div class="sm:col-span-2 sm:col-start-1">
                            <label for="city" class="block text-sm/6 font-medium text-white">Measurement</label>
                            <div class="mt-2">
                                <input  :value="product.measurement" disabled class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6" />
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="city" class="block text-sm/6 font-medium text-white">Category</label>
                            <div class="mt-2">
                                <input :value="product.category" disabled class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6" />
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="city" class="block text-sm/6 font-medium text-white">Created by</label>
                            <div class="mt-2">
                                <input :value="product.user.name" disabled class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6" />
                            </div>
                        </div>

                        <div class="sm:col-span-1">
                            <Link :href="route('inventory.index')"
                                class="flex  text-green-50 bg-green-500 px-5 my-1 py-1 rounded-2xl hover:bg-green-600 justify-center">
                                <StepBack class="w-5 h-5" /> Back
                            </Link>
                        </div>
                        

                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
