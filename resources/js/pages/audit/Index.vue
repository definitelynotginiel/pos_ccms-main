<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { route } from 'ziggy-js';
import { EyeIcon, Download, Filter, X, BarChart3, Users, Star, Calendar, FileEdit, Trash2, Plus } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useToast } from 'vue-toastification';

// Define props from controller
interface AuditRecord {
    id: number;
    transaction_code: string;
    transaction_type: string;
    description: string;
    details: Record<string, any>;
    user_name: string;
    user_id: number | null;
    created_at: string;
    updated_at: string;
    action: 'created' | 'updated' | 'deleted';
    old_values: Record<string, any> | null;
    new_values: Record<string, any> | null;
}

interface User {
    id: number;
    name: string;
}

interface Summary {
    total_transactions: number;
    total_users_involved: number;
    total_customer_assessments: number;
    date_range: {
        start: string | null;
        end: string | null;
    };
    transaction_breakdown: Record<string, number>;
}

interface Filters {
    start_date: string | null;
    end_date: string | null;
    user_id: string | null;
    transaction_type: string | null;
    action: string | null;
}

const props = defineProps<{
    auditData: AuditRecord[];
    users: User[];
    transactionTypes: Record<string, string>;
    filters: Filters;
    summary: Summary;
}>();

const toast = useToast();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'System Audit Trail',
        href: '/audit',
    },
];

// Reactive data
const showDetailModal = ref(false);
const selectedRecord = ref<AuditRecord | null>(null);
const currentPage = ref(1);
const perPage = ref(10);
const searchQuery = ref("");

// Filter form
const filterForm = useForm({
    start_date: props.filters.start_date || '',
    end_date: props.filters.end_date || '',
    user_id: props.filters.user_id || '',
    transaction_type: props.filters.transaction_type || '',
    action: props.filters.action || '',
});

// Computed properties
const totalPages = computed(() => Math.ceil(filteredData.value.length / perPage.value));

const filteredData = computed(() => {
    if (!searchQuery.value) return props.auditData;
    return props.auditData.filter((record) =>
        record.transaction_code.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        record.transaction_type.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        record.description.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        record.user_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        (record.action && record.action.toLowerCase().includes(searchQuery.value.toLowerCase()))
    );
});

const paginatedData = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    const end = start + perPage.value;
    return filteredData.value.slice(start, end);
});

const visiblePages = computed(() => {
    const pages = [];
    const maxVisible = 5;
    let startPage = Math.max(1, currentPage.value - Math.floor(maxVisible / 2));
    let endPage = Math.min(totalPages.value, startPage + maxVisible - 1);
    
    if (endPage - startPage + 1 < maxVisible) {
        startPage = Math.max(1, endPage - maxVisible + 1);
    }
    
    for (let i = startPage; i <= endPage; i++) {
        pages.push(i);
    }
    return pages;
});

// Methods
const formatDate = (dateString: string) => {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString();
};

const formatDateTime = (dateString: string) => {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getTypeColor = (type: string) => {
    const colors: Record<string, string> = {
        'Product Information': 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 border border-blue-200 dark:border-blue-700',
        'Inventory Update': 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 border border-green-200 dark:border-green-700',
        'Stock Addition': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200 border border-yellow-200 dark:border-yellow-700',
        'Selling Product': 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 border border-purple-200 dark:border-purple-700',
        'Menu Management': 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200 border border-indigo-200 dark:border-indigo-700',
        'Order Processing': 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200 border border-red-200 dark:border-red-700',
        'User Management': 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200 border border-gray-200 dark:border-gray-700',
        'CCMS User Management': 'bg-pink-100 text-pink-800 dark:bg-pink-900 dark:text-pink-200 border border-pink-200 dark:border-pink-700',
        'CCMS Target Setting': 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200 border border-orange-200 dark:border-orange-700',
        'Customer Assessment': 'bg-teal-100 text-teal-800 dark:bg-teal-900 dark:text-teal-200 border border-teal-200 dark:border-teal-700',
        'Void Order': 'bg-red-200 text-red-900 dark:bg-red-800 dark:text-red-100 border border-red-300 dark:border-red-600',
    };
    return colors[type] || 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200 border border-gray-200 dark:border-gray-700';
};

const getActionIcon = (action: string) => {
    const icons: Record<string, any> = {
        'created': Plus,
        'updated': FileEdit,
        'deleted': Trash2,
    };
    return icons[action] || Plus;
};

const getActionColor = (action: string) => {
    const colors: Record<string, string> = {
        'created': 'bg-green-500 text-white',
        'updated': 'bg-blue-500 text-white',
        'deleted': 'bg-red-500 text-white',
    };
    return colors[action] || 'bg-gray-500 text-white';
};

const showDetails = (record: AuditRecord) => {
    selectedRecord.value = record;
    showDetailModal.value = true;
};

const closeModal = () => {
    showDetailModal.value = false;
    selectedRecord.value = null;
};

const applyFilters = () => {
    filterForm.get(route('audit.index'), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Filters applied successfully');
            currentPage.value = 1;
        },
        onError: () => {
            toast.error('Error applying filters');
        }
    });
};

const resetFilterForm = () => {
    Object.assign(filterForm, {
        start_date: '',
        end_date: '',
        user_id: '',
        transaction_type: '',
        action: '',
    });
};

const clearFilters = () => {
    resetFilterForm();
    filterForm.get(route('audit.index'), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Filters cleared');
            currentPage.value = 1;
        }
    });
};

const exportData = () => {
    window.open(route('audit.export', filterForm.data()), '_blank');
    toast.info('Export started...');
};

const previousPage = () => {
    if (currentPage.value > 1) {
        currentPage.value--;
    }
};

const nextPage = () => {
    if (currentPage.value < totalPages.value) {
        currentPage.value++;
    }
};

const goToPage = (page: number) => {
    currentPage.value = page;
};

const formatFieldName = (key: string): string => {
    // Custom field name mappings
    const fieldNames: Record<string, string> = {
        'critical_stacks': 'Critical Stock',
        'isActive': 'Active Status',
        'qty': 'Quantity',
        'updated_at': 'Last Updated',
        'image_path': 'Image',
        'isAchieved': 'Achievement Status',
        'actual_income': 'Actual Revenue',
        'target': 'Target Revenue',
    };

    
    // Return custom name if exists, otherwise format the key
    return fieldNames[key] || String(key).replace(/_/g, ' ')
        .split(' ')
        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
};

const formatValue = (value: any): string => {
    if (value === null || value === undefined) return 'N/A';
    if (typeof value === 'boolean') return value ? 'Yes' : 'No';
    if (typeof value === 'object') return JSON.stringify(value);
    
    // Try to format as date if it looks like a date
    const datePattern = /^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}:\d{2}/;
    if (typeof value === 'string' && datePattern.test(value)) {
        try {
            const date = new Date(value);
            return date.toLocaleString('en-PH', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                timeZone: 'Asia/Manila'
            });
        } catch (e) {
            return String(value);
        }
    }
    
    return String(value);
};
</script>

<template>
    <Head title="System Audit Trail" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4 overflow-x-auto bg-gray-50 dark:bg-gray-900">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">System Audit Trail</h1>
                    <p class="text-gray-600 dark:text-gray-300 mt-1">Monitor and track all system activities and transactions</p>
                </div>
                <div class="flex items-center gap-2">
                    <button 
                        @click="exportData"
                        class="px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 focus:ring-offset-gray-50 dark:focus:ring-offset-gray-900 transition-colors duration-200 flex items-center shadow-md"
                    >
                        <Download class="w-4 h-4 mr-2" />
                        Export Data
                    </button>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid auto-rows-min gap-6 md:grid-cols-4">
                <div class="relative overflow-hidden rounded-xl bg-white dark:bg-gray-800 p-5 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div class="flex flex-col items-start text-left">
                        <div class="flex items-center justify-between w-full">
                            <div>
                                <h3 class="text-gray-600 dark:text-gray-300 text-sm font-medium mb-1">Total Transactions</h3>
                                <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ summary.total_transactions }}</p>
                            </div>
                            <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900/30">
                                <BarChart3 class="w-6 h-6 text-blue-600 dark:text-blue-400" />
                            </div>
                        </div>
                        <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            All system transactions
                        </div>
                    </div>
                </div>
                
                <div class="relative overflow-hidden rounded-xl bg-white dark:bg-gray-800 p-5 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div class="flex flex-col items-start text-left">
                        <div class="flex items-center justify-between w-full">
                            <div>
                                <h3 class="text-gray-600 dark:text-gray-300 text-sm font-medium mb-1">Active Users</h3>
                                <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ summary.total_users_involved }}</p>
                            </div>
                            <div class="p-3 rounded-full bg-purple-100 dark:bg-purple-900/30">
                                <Users class="w-6 h-6 text-purple-600 dark:text-purple-400" />
                            </div>
                        </div>
                        <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            Users involved in transactions
                        </div>
                    </div>
                </div>
                
                <div class="relative overflow-hidden rounded-xl bg-white dark:bg-gray-800 p-5 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div class="flex flex-col items-start text-left">
                        <div class="flex items-center justify-between w-full">
                            <div>
                                <h3 class="text-gray-600 dark:text-gray-300 text-sm font-medium mb-1">Customer Assessments</h3>
                                <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ summary.total_customer_assessments }}</p>
                            </div>
                            <div class="p-3 rounded-full bg-yellow-100 dark:bg-yellow-900/30">
                                <Star class="w-6 h-6 text-yellow-600 dark:text-yellow-400" />
                            </div>
                        </div>
                        <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            Customer evaluation records
                        </div>
                    </div>
                </div>
                
                <div class="relative overflow-hidden rounded-xl bg-white dark:bg-gray-800 p-5 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div class="flex flex-col items-start text-left">
                        <div class="flex items-center justify-between w-full">
                            <div>
                                <h3 class="text-gray-600 dark:text-gray-300 text-sm font-medium mb-1">Date Range</h3>
                                <p class="text-sm text-green-600 dark:text-green-400 font-medium">
                                    {{ filters.start_date ? formatDate(filters.start_date) : 'All time' }} - 
                                    {{ filters.end_date ? formatDate(filters.end_date) : 'Present' }}
                                </p>
                            </div>
                            <div class="p-3 rounded-full bg-green-100 dark:bg-green-900/30">
                                <Calendar class="w-6 h-6 text-green-600 dark:text-green-400" />
                            </div>
                        </div>
                        <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            Filtered date range
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="relative overflow-hidden rounded-xl bg-white dark:bg-gray-800 shadow-lg border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center">
                            <Filter class="w-5 h-5 mr-2 text-orange-500" />
                            Filters & Search
                        </h2>
                        <div class="mt-2 md:mt-0">
                            <button 
                                @click="clearFilters"
                                :disabled="filterForm.processing"
                                class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 disabled:opacity-50 transition-colors duration-200"
                            >
                                Clear Filters
                            </button>
                        </div>
                    </div>
                    
                    <!-- Search Bar -->
                    <div class="mb-6">
                        <div class="relative">
                            <input 
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search transactions, codes, types, or users..."
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 transition-colors duration-200"
                            />
                            <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date</label>
                            <input 
                                type="date" 
                                v-model="filterForm.start_date"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white transition-colors duration-200"
                            >
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">End Date</label>
                            <input 
                                type="date" 
                                v-model="filterForm.end_date"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white transition-colors duration-200"
                            >
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">User</label>
                            <select 
                                v-model="filterForm.user_id"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white transition-colors duration-200"
                            >
                                <option value="">All Users</option>
                                <option v-for="user in users" :key="user.id" :value="user.id">
                                    {{ user.name }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Transaction Type</label>
                            <select 
                                v-model="filterForm.transaction_type"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white transition-colors duration-200"
                            >
                                <option value="">All Types</option>
                                <option v-for="(label, key) in transactionTypes" :key="key" :value="key">
                                    {{ label }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Action</label>
                            <select 
                                v-model="filterForm.action"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white transition-colors duration-200"
                            >
                                <option value="">All Actions</option>
                                <option value="created">Created</option>
                                <option value="updated">Updated</option>
                                <option value="deleted">Deleted</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end mt-6">
                        <button 
                            @click="applyFilters"
                            :disabled="filterForm.processing"
                            class="px-5 py-2.5 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-lg hover:from-green-600 hover:to-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:ring-offset-white dark:focus:ring-offset-gray-800 disabled:opacity-50 transition-colors duration-200 shadow-md"
                        >
                            {{ filterForm.processing ? 'Applying...' : 'Apply Filters' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Transaction Breakdown -->
            <div class="relative overflow-hidden rounded-xl bg-white dark:bg-gray-800 shadow-lg border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h2 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Transaction Breakdown</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div 
                            v-for="(count, type) in summary.transaction_breakdown" 
                            :key="type" 
                            class="flex justify-between items-center p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors duration-200"
                        >
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ type }}</span>
                            <span class="px-3 py-1 bg-green-500 text-white text-sm font-medium rounded-full">{{ count }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Audit Trail Table -->
            <div class="relative flex-1 rounded-xl bg-white dark:bg-gray-800 shadow-lg border border-gray-200 dark:border-gray-700">
                <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-4 md:mb-6">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Audit Trail Records</h2>
                            <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">Showing {{ paginatedData.length }} of {{ filteredData.length }} records</p>
                        </div>
                        <div class="flex items-center mt-2 md:mt-0">
                            <span class="text-sm text-gray-600 dark:text-gray-300 mr-2">Rows per page:</span>
                            <select 
                                v-model="perPage" 
                                class="px-2 py-1 border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm focus:outline-none focus:ring-1 focus:ring-green-500"
                            >
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Mobile Cards View -->
                    <div class="lg:hidden space-y-4">
                        <div 
                            v-for="record in paginatedData" 
                            :key="`${record.transaction_type}-${record.id}`" 
                            class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 shadow-sm"
                        >
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex items-center gap-2">
                                    <component 
                                        :is="getActionIcon(record.action)" 
                                        :class="getActionColor(record.action)"
                                        class="w-5 h-5 p-1 rounded-full flex-shrink-0"
                                    />
                                    <span class="text-gray-900 dark:text-white font-medium text-sm">{{ record.transaction_code }}</span>
                                </div>
                                <button 
                                    @click="showDetails(record)"
                                    class="inline-flex items-center gap-1 text-indigo-600  dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 px-2 py-1 rounded text-xs transition-colors duration-200"
                                >
                                    <EyeIcon class="w-4 h-4" />
                                    View
                                </button>
                            </div>
                            
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-600 dark:text-gray-400">Type:</span>
                                    <span :class="getTypeColor(record.transaction_type)" class="px-2 py-0.5 text-xs rounded-full">
                                        {{ record.transaction_type }}
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600 dark:text-gray-400">User:</span>
                                    <span class="text-gray-700 dark:text-gray-300">{{ record.user_name }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600 dark:text-gray-400">Date:</span>
                                    <span class="text-gray-700 dark:text-gray-300 text-xs">{{ formatDateTime(record.created_at) }}</span>
                                </div>
                                <div class="pt-2 border-t border-gray-200 dark:border-gray-700">
                                    <span class="text-gray-600 dark:text-gray-400 block mb-1">Description:</span>
                                    <span class="text-gray-700 dark:text-gray-300 text-sm line-clamp-2">{{ record.description }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Desktop Table View -->
                    <div class="hidden lg:block overflow-x-auto rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Action
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Transaction Code
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Type
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Description
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        User
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Date & Time
                                    </th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                <tr 
                                    v-for="record in paginatedData" 
                                    :key="`${record.transaction_type}-${record.id}`" 
                                    class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200"
                                >
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <component 
                                            :is="getActionIcon(record.action)" 
                                            :class="getActionColor(record.action)"
                                            class="w-6 h-6 p-1 rounded-full"
                                        />
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                        {{ record.transaction_code }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                        <span :class="getTypeColor(record.transaction_type)" class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full">
                                            {{ record.transaction_type }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900 dark:text-gray-100 max-w-xs truncate">
                                        {{ record.description }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                        {{ record.user_name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                        {{ formatDateTime(record.created_at) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <button 
                                            @click="showDetails(record)"
                                            class="inline-flex items-center gap-1 text-white bg-green-600 hover:bg-green-700 px-3 py-1.5 rounded-lg transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:ring-offset-white dark:focus:ring-offset-gray-800"
                                        >
                                            <EyeIcon class="w-4 h-4" />
                                            <span class="text-sm">View</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Empty State -->
                        <div v-if="paginatedData.length === 0" class="text-center py-12">
                            <div class="text-gray-500 dark:text-gray-400 mb-2">No audit records found</div>
                            <div class="text-sm text-gray-400 dark:text-gray-500">Try adjusting your filters or search query</div>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-3">
                        <div class="text-sm text-gray-600 dark:text-gray-400 order-2 md:order-1">
                            Page {{ currentPage }} of {{ totalPages }} ({{ filteredData.length }} total records)
                        </div>
                        <nav class="flex gap-1 order-1 md:order-2 overflow-x-auto pb-2 md:pb-0 w-full md:w-auto justify-center">
                            <button 
                                @click="previousPage" 
                                :disabled="currentPage === 1"
                                class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm text-gray-700 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-200 whitespace-nowrap flex-shrink-0"
                            >
                                Previous
                            </button>
                            
                            <div class="flex gap-1">
                                <button 
                                    v-for="page in visiblePages" 
                                    :key="page"
                                    @click="goToPage(page)"
                                    class="px-3 py-2 rounded-lg border text-sm transition-colors duration-200 whitespace-nowrap flex-shrink-0 min-w-[2.5rem] flex items-center justify-center"
                                    :class="{
                                        'bg-green-600 text-white border-green-600': page === currentPage,
                                        'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-700': page !== currentPage
                                    }"
                                >
                                    {{ page }}
                                </button>
                            </div>
                            
                            <button 
                                @click="nextPage" 
                                :disabled="currentPage === totalPages"
                                class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm text-gray-700 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-200 whitespace-nowrap flex-shrink-0"
                            >
                                Next
                            </button>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Detail Modal -->
            <div v-if="showDetailModal" class="fixed inset-0 flex items-center justify-center bg-black/70 z-50 p-4">
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto border border-gray-200 dark:border-gray-700">
                    <div class="flex justify-between items-center mb-6 pb-4 border-b border-gray-200 dark:border-gray-700">
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white">Transaction Details</h3>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors duration-200 p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                            <X class="w-6 h-6" />
                        </button>
                    </div>
                    
                    <div v-if="selectedRecord" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                <span class="text-sm text-gray-600 dark:text-gray-300">Transaction Code</span>
                                <p class="text-gray-900 dark:text-white font-medium mt-1">{{ selectedRecord.transaction_code }}</p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                <span class="text-sm text-gray-600 dark:text-gray-300">Type</span>
                                <p class="text-gray-900 dark:text-white font-medium mt-1">{{ selectedRecord.transaction_type }}</p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                <span class="text-sm text-gray-600 dark:text-gray-300">User</span>
                                <p class="text-gray-900 dark:text-white font-medium mt-1">{{ selectedRecord.user_name }}</p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                <span class="text-sm text-gray-600 dark:text-gray-300">Date & Time</span>
                                <p class="text-gray-900 dark:text-white font-medium mt-1">{{ formatDateTime(selectedRecord.created_at) }}</p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg md:col-span-2">
                                <span class="text-sm text-gray-600 dark:text-gray-300">Action</span>
                                <p class="text-gray-900 dark:text-white font-medium mt-1">
                                    <span 
                                        :class="getActionColor(selectedRecord.action)" 
                                        class="px-3 py-1.5 rounded-full text-xs uppercase font-bold inline-flex items-center gap-1"
                                    >
                                        <component :is="getActionIcon(selectedRecord.action)" class="w-4 h-4" />
                                        {{ selectedRecord.action }}
                                    </span>
                                </p>
                            </div>
                        </div>
                        
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-300">Description</span>
                            <p class="text-gray-900 dark:text-white font-medium mt-1">{{ selectedRecord.description }}</p>
                        </div>

                        <!-- Changes Made (for updates) -->
                        <div 
                            v-if="selectedRecord.action === 'updated' && selectedRecord.old_values && selectedRecord.new_values" 
                            class="bg-gradient-to-r from-yellow-50 to-orange-50 dark:from-yellow-900/30 dark:to-orange-900/30 p-5 rounded-lg border-l-4 border-yellow-500"
                        >
                            <h4 class="text-base font-bold text-yellow-700 dark:text-yellow-400 mb-3 flex items-center gap-2">
                                <FileEdit class="w-5 h-5" />
                                Changes Made
                            </h4>
                            <div class="space-y-3">
                                <div 
                                    v-for="(newValue, key) in selectedRecord.new_values" 
                                    :key="key" 
                                    class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-gray-200 dark:border-gray-700"
                                >
                                    <div class="font-semibold text-gray-700 dark:text-gray-300 capitalize mb-2 text-sm">
                                        {{ formatFieldName(key) }}
                                    </div>
                                    <div class="flex flex-col md:flex-row md:items-center gap-3">
                                        <div class="flex-1">
                                            <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">Before:</div>
                                            <div class="text-sm text-red-600 dark:text-red-400 line-through font-mono bg-red-50 dark:bg-red-900/30 px-3 py-2 rounded border border-red-200 dark:border-red-800/50">
                                                {{ formatValue(selectedRecord.old_values?.[key]) }}
                                            </div>
                                        </div>
                                        <div class="text-gray-500 text-xl py-2 hidden md:block">→</div>
                                        <div class="flex-1">
                                            <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">After:</div>
                                            <div class="text-sm text-green-600 dark:text-green-400 font-bold font-mono bg-green-50 dark:bg-green-900/30 px-3 py-2 rounded border border-green-200 dark:border-green-800/50">
                                                {{ formatValue(newValue) }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Old Values (for deletions) -->
                        <div 
                            v-if="selectedRecord.action === 'deleted' && selectedRecord.old_values" 
                            class="bg-gradient-to-r from-red-50 to-pink-50 dark:from-red-900/30 dark:to-pink-900/30 p-5 rounded-lg border-l-4 border-red-500"
                        >
                            <h4 class="text-base font-bold text-red-700 dark:text-red-400 mb-3 flex items-center gap-2">
                                <Trash2 class="w-5 h-5" />
                                Deleted Data
                            </h4>
                            <div class="space-y-2">
                                <div 
                                    v-for="(value, key) in selectedRecord.old_values" 
                                    :key="key" 
                                    class="flex justify-between items-start py-3 px-4 bg-white dark:bg-gray-800 rounded border-b border-red-200 dark:border-red-900/50 last:border-b-0"
                                >
                                    <span class="text-gray-700 dark:text-gray-300 capitalize font-medium text-sm">
                                        {{ String(key).replace(/_/g, ' ') }}:
                                    </span>
                                    <span class="text-red-600 dark:text-red-300 font-mono text-sm font-semibold text-right max-w-[60%] break-words">
                                        {{ formatValue(value) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Transaction Details (immutable snapshot) -->
                        <div v-if="selectedRecord.action !== 'deleted'"
                            class="bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/30 dark:to-emerald-900/30 p-5 rounded-lg border-l-4 border-green-500">
                            <h4 class="text-sm font-bold text-green-700 dark:text-green-400 mb-3 flex items-center gap-2">
                                Transaction Details
                            </h4>
                            <div class="space-y-2">
                                <div 
                                    v-for="(value, key) in selectedRecord.details" 
                                    :key="key" 
                                    class="flex justify-between items-start py-3 px-4 bg-white dark:bg-gray-800 rounded border-b border-gray-200 dark:border-gray-700 last:border-b-0"
                                >
                                    <span class="text-gray-700 dark:text-gray-300 capitalize font-medium">
                                        {{ String(key).replace(/_/g, ' ') }}:
                                    </span>
                                    <span class="text-gray-900 dark:text-white font-semibold text-right max-w-[60%] break-words">
                                        {{ formatValue(value) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Info Banner for Created Records -->
                        <div 
                            v-if="selectedRecord.action === 'created'" 
                            class="bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/30 dark:to-emerald-900/30 p-4 rounded-lg border-l-4 border-green-500"
                        >
                            <div class="flex items-start gap-3">
                                <Plus class="w-5 h-5 text-green-600 dark:text-green-400 mt-0.5" />
                                <div>
                                    <h4 class="text-sm font-bold text-green-700 dark:text-green-400 mb-1">New Record Created</h4>
                                    <p class="text-xs text-green-600 dark:text-green-300">
                                        This transaction represents the creation of a new record. 
                                        The details above shows the initial state of the record.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end mt-8 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button 
                            @click="closeModal"
                            class="px-5 py-2.5 bg-gray-600 text-white rounded-lg hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-colors duration-200"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Add line-clamp utility for mobile description truncation */
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Ensure horizontal scrolling works properly on mobile */
.overflow-x-auto {
    -webkit-overflow-scrolling: touch;
}
</style>