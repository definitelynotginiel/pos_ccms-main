<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { PlusCircle, Trash2, Eye, EyeOff, Download, Loader2 } from 'lucide-vue-next';
import { route } from 'ziggy-js';
import { ref, onMounted, computed } from 'vue';
import { useToast } from 'vue-toastification';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'BIR Certificate',
        href: '/bir',
    },
];

const props = defineProps<{
    details: {
        id: number;
        name: string;
        image_path: string;
        transaction_code: string;
    } | null;
}>();

const form = useForm({
    name: '',
    image: '',
});

const deleteId = ref<number | null>(null);
const showDeleteModal = ref(false);
const isLoading = ref(false);
const imageLoaded = ref(false);
const imageError = ref(false);
const toast = useToast();

// Computed properties
const hasCertificate = computed(() => props.details !== null);
const certificateName = computed(() => props.details?.name || 'N/A');
const certificateId = computed(() => props.details?.id || 'N/A');
const imageUrl = computed(() => {
    if (!props.details?.image_path) return null;
    return `/storage/${props.details.image_path}`;
});

// Methods
function openDeleteModal(id: number) {
    if (!hasCertificate.value) return;
    
    deleteId.value = id;
    showDeleteModal.value = true;
}

function confirmDelete() {
    if (deleteId.value) {
        isLoading.value = true;
        form.delete(route('bir.destroy', { id: deleteId.value }), {
            onSuccess: () => {
                showDeleteModal.value = false;
                deleteId.value = null;
                isLoading.value = false;
                toast.success("Certificate deleted successfully!");
            },
            onError: () => {
                isLoading.value = false;
                toast.error("Failed to delete certificate. Please try again.");
            }
        });
    }
}

function cancelDelete() {
    showDeleteModal.value = false;
    deleteId.value = null;
}

function handleImageLoad() {
    imageLoaded.value = true;
    imageError.value = false;
}

function handleImageError() {
    imageLoaded.value = false;
    imageError.value = true;
    toast.error("Failed to load certificate image");
}

function downloadImage() {
    if (!imageUrl.value) return;
    
    try {
        const link = document.createElement('a');
        link.href = imageUrl.value;
        link.download = `bir-certificate-${certificateName.value}.jpg`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        toast.success("Certificate download started");
    } catch (error) {
        toast.error("Failed to download certificate");
    }
}



// Lifecycle
onMounted(() => {
    if (props.details) {
        form.name = props.details.name;
    }
});
</script>

<template>
    <Head title="BIR Certificate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                <!-- Header Section -->
                <div class="max-w-full rounded-xl p-5 overflow-hidden shadow-lg bg-[#213448]">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-6 gap-4">
                        <div>
                            <h1 class="text-2xl font-bold text-white mb-2">BIR Registration Certificate</h1>
                            <p class="text-green-100 text-sm">Manage your BIR certificate details and documents</p>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="flex items-center gap-2 flex-wrap">
                            <!-- Add Button -->
                            <Link 
                                :href="route('bir.create')"
                                class="flex items-center gap-2 text-green-50 bg-green-500 px-4 py-2 rounded-xl hover:bg-green-600 transition-colors duration-200 shadow-md"
                            >
                                <PlusCircle class="w-4 h-4" />
                                <span class="hidden sm:inline">Add Certificate</span>
                            </Link>
                        </div>
                    </div>
                    
                    <!-- Certificate Info Section -->
                    <div class="bg-[#2d445c] rounded-xl p-4 mb-6 border border-sidebar-border/50">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div class="flex-1">
                                <div class="text-green-200 text-sm mb-1">Certificate Information</div>
                                <div class="text-white font-semibold" v-if="hasCertificate">
                                    {{ certificateName }} 
                                    <span class="text-green-300 text-sm ml-2">(ID: {{ certificateId }})</span>
                                </div>
                                <div class="text-red-200 font-semibold" v-else>
                                    No Certificate Found
                                </div>
                                <div v-if="props.details?.transaction_code" class="text-green-100 text-sm mt-1">
                                    Transaction: {{ props.details.transaction_code }}
                                </div>
                            </div>
                            
                            <!-- Delete Button -->
                            <button 
                                v-if="hasCertificate"
                                @click="openDeleteModal(props.details.id)" 
                                class="flex items-center gap-2 text-white bg-red-500 hover:bg-red-600 px-4 py-2 rounded-xl transition-colors duration-200 shadow-md disabled:opacity-50 disabled:cursor-not-allowed"
                                :disabled="isLoading"
                            >
                                <Trash2 class="w-4 h-4" />
                                <span class="hidden sm:inline">Delete</span>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Certificate Display Section -->
                    <div class="overflow-x-auto rounded-2xl">
                        <div class="max-w-full rounded-xl p-5 overflow-hidden shadow-lg bg-gradient-to-r from-orange-600 to-green-900 relative">
                            <!-- Loading State -->
                            <div v-if="!hasCertificate" class="text-center py-12">
                                <div class="text-white text-lg mb-4">No certificate available</div>
                                <Link 
                                    :href="route('bir.create')"
                                    class="inline-flex items-center gap-2 text-green-50 bg-green-500 px-4 py-2 rounded-xl hover:bg-green-600 transition-colors duration-200"
                                >
                                    <PlusCircle class="w-4 h-4" />
                                    Add Your First Certificate
                                </Link>
                            </div>
                            
                            <!-- Certificate Image -->
                            <div v-else class="relative">
                                
                                <!-- Image Container -->
                                <div class="relative bg-white/10 rounded-xl p-2 border-2 border-white/20">
                                    <!-- Loading Spinner -->
                                    <div v-if="!imageLoaded && !imageError" class="flex justify-center items-center py-12">
                                        <Loader2 class="w-8 h-8 text-white animate-spin" />
                                    </div>
                                    
                                    <!-- Error State -->
                                    <div v-if="imageError" class="text-center py-12">
                                        <div class="text-red-200 text-lg mb-2">Failed to load image</div>
                                        <button 
                                            @click="handleImageLoad"
                                            class="text-blue-200 hover:text-blue-100 underline"
                                        >
                                            Retry
                                        </button>
                                    </div>
                                    
                                    <!-- Image -->
                                    <img 
                                        v-if="imageUrl && !imageError"
                                        :src="imageUrl" 
                                        :alt="`BIR Certificate - ${certificateName}`"
                                        class="w-full h-auto max-h-[70vh] object-contain rounded-lg transition-opacity duration-300"
                                        :class="imageLoaded ? 'opacity-100' : 'opacity-0'"
                                        @load="handleImageLoad"
                                        @error="handleImageError"
                                    />
                                    
                                    <!-- Image Overlay Info -->
                                    <div v-if="imageLoaded" class="absolute bottom-4 left-4 bg-black/50 text-white px-3 py-1 rounded-lg text-sm">
                                        {{ certificateName }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center bg-black/50 z-50">
            <div class="bg-[#213448] p-6 rounded-2xl shadow-lg w-[350px] border-4 border-indigo-200 border-t-orange-500 transform transition-colors duration-200 scale-100">
                <h2 class="text-lg font-bold mb-4 text-white">Confirm Deletion</h2>
                <p class="text-white mb-6">Are you sure you want to delete this certificate? This action cannot be undone.</p>
                <div class="flex justify-end gap-3">
                    <button 
                        @click="cancelDelete" 
                        class="px-4 py-2 rounded-lg bg-gray-500 text-white hover:bg-gray-600 transition-colors duration-200 disabled:opacity-50"
                        :disabled="isLoading"
                    >
                        Cancel
                    </button>
                    <button 
                        @click="confirmDelete" 
                        class="px-4 py-2 rounded-lg bg-red-500 text-white hover:bg-red-600 transition-colors duration-200 flex items-center gap-2 disabled:opacity-50"
                        :disabled="isLoading"
                    >
                        <Loader2 v-if="isLoading" class="w-4 h-4 animate-spin" />
                        {{ isLoading ? 'Deleting...' : 'Delete' }}
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Smooth transitions for interactive elements */
button {
    transition: all 0.2s ease-in-out;
}

/* Custom scrollbar for the main container */
.overflow-x-auto::-webkit-scrollbar {
    height: 6px;
}

.overflow-x-auto::-webkit-scrollbar-track {
    background: #1e293b;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
    background: #475569;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}
</style>