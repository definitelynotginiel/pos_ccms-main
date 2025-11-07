<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm , usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Edit3Icon, Trash2, PlusCircle, Album, BookCheck, BookXIcon, BookHeart, Eye } from 'lucide-vue-next';
import { ref } from 'vue'
import html2canvas from 'html2canvas'
// @ts-ignore
import domtoimage from 'dom-to-image-more'

const props = defineProps<{
  ccmsUser: {
    encrypted_id: string;
    id: number;
    name: string;
    isActive: number;
    transaction_code: string;
    image_path: string;
    qr_code_path: string;
  };
}>();

const cardRef = ref<HTMLElement | null>(null)

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'CCMS',
        href: '/ccms',
    },
    {
        title: 'View User',
        href: '/#',
    },
];

const downloadAsImage = async () => {
  if (cardRef.value) {
    const dataUrl = await domtoimage.toPng(cardRef.value)
    const link = document.createElement('a')
    link.download = `${Date.now()}-ccms-card.png`
    link.href = dataUrl
    link.click()
  }
}
</script>


<template>
    <Head title="Ordering System" />

    <AppLayout :breadcrumbs="breadcrumbs">

    <div class="border-b border-gray-200 dark:border-gray-700">
        <ul class="flex flex-wrap -mb-px text-sm font-medium text-center text-gray-500 dark:text-gray-400">
            <li class="me-2">
                <Link :href="route('ccmsuser.index')" class="inline-flex items-center justify-center p-4 border-b-2 border-transparent rounded-t-lg hover:text-gray-600 hover:border-gray-300 dark:hover:text-gray-300 group">
                    <UserCircle2Icon class="w-5 h-5 text-gray-400 mx-1" /> CCMS Users
                </Link>
            </li>
            <li class="me-2">
                <Link :href="route('ccmstarget.index')" class="inline-flex items-center justify-center p-4 border-b-2 border-transparent rounded-t-lg hover:text-gray-600 hover:border-gray-300 dark:hover:text-gray-300 group">
                    <CalendarRange class="w-5 h-5 text-gray-400 mx-1" /> CCMS Monthly Target
                </Link>
            </li>
            <li class="me-2">
                <a href="#" class="inline-flex items-center justify-center p-4 border-b-2 border-transparent rounded-t-lg hover:text-gray-600 hover:border-gray-300 dark:hover:text-gray-300 group">
                    <LineChart class="w-5 h-5 text-gray-400 mx-1" /> CCMS Users Rating
                </a>
            </li>
        </ul>
    </div>

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-1">
            <div class="p-6">
                <div ref="cardRef" class="w-full max-w-sm bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-800 dark:border-gray-700">
                    <img :src="`/storage/${props.ccmsUser.image_path}`" :alt="props.ccmsUser.name" class="w-full h-50 object-cover rounded-t-lg" />
                    <div class="px-5 pb-5">
                        <h5 class="text-xl font-semibold tracking-tight text-gray-900 dark:text-white mt-2">
                            {{ props.ccmsUser.name }}
                        </h5>

                        <div class="flex items-center mt-2.5 mb-5 justify-between">
                            <p class="text-sm text-gray-500 dark:text-gray-300">
                                {{ props.ccmsUser.transaction_code }}
                            </p>
                        </div>
                        <div class="px-2 flex items-center justify-between mt-4 pt-3 border-t">
                            <img :src="`/storage/${props.ccmsUser.qr_code_path}`" :alt="props.ccmsUser.qr_code_path" class="w-auto h-30 object-cover rounded" />
                        </div>
                    </div>
                </div>
                <div class="border-t">
                    <button
                        @click="downloadAsImage"
                        class="w-full text-center text-white bg-orange-500 hover:bg-orange-800 focus:ring-4 focus:outline-none focus:ring-orange-300 font-medium rounded-b-lg text-sm px-5 py-2.5">
                        Print
                    </button>
                </div>
            </div>
        </div>
    </div>


    </AppLayout>
</template>