<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@/types';
import { useToast } from 'vue-toastification';
import { route } from 'ziggy-js';
import { ref, computed } from 'vue';

const props = defineProps<{ 
  order: any;
  userRole: string;
}>()

const page = usePage();
const currentUser = page.props.auth.user;
const toast = useToast();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Manage Orders', href: '/orders' },
  { title: 'View Order', href: '#' },
];

// Payment & Discount states
const amountReceived = ref<number>(0);
const discountType = ref<'none' | 'percentage' | 'fixed'>('none');
const discountValue = ref<number>(0);
const showPaymentModal = ref(false);
const showDiscountModal = ref(false);

// Computed values
const subtotal = computed(() => parseFloat(props.order.total_amount));

const discountAmount = computed(() => {
  if (discountType.value === 'percentage') {
    return (subtotal.value * discountValue.value) / 100;
  } else if (discountType.value === 'fixed') {
    return Math.min(discountValue.value, subtotal.value);
  }
  return 0;
});

const totalAfterDiscount = computed(() => {
  return Math.max(0, subtotal.value - discountAmount.value);
});

const changeAmount = computed(() => {
  return Math.max(0, amountReceived.value - totalAfterDiscount.value);
});

const isPaymentValid = computed(() => {
  return amountReceived.value >= totalAfterDiscount.value;
});

// Permissions
const canVoidOrders = ['admin', 'supervisor'].includes(props.userRole);
const canApplyDiscount = props.userRole === 'admin';
const isPaidOrCancelled = ['paid', 'cancelled'].includes(props.order.status);
const isAssessedByKiosk = !props.order.user;
const isAssessedByCurrentUser = props.order.user?.id === currentUser?.id;

const canMarkAsSuccess =
  !isPaidOrCancelled && (
    ['admin', 'supervisor'].includes(props.userRole) ||
    (props.userRole === 'cashier' && (isAssessedByKiosk || isAssessedByCurrentUser))
  );

function openPaymentModal() {
  if (!canMarkAsSuccess) {
    toast.warning('You are not allowed to mark this order as success.');
    return;
  }
  amountReceived.value = totalAfterDiscount.value;
  showPaymentModal.value = true;
}

function openDiscountModal() {
  if (!canApplyDiscount) {
    toast.warning('Only admins can apply discounts.');
    return;
  }
  showDiscountModal.value = true;
}

function applyDiscount() {
  if (discountType.value === 'percentage' && (discountValue.value < 0 || discountValue.value > 100)) {
    toast.error('Percentage discount must be between 0 and 100');
    return;
  }
  if (discountType.value === 'fixed' && discountValue.value < 0) {
    toast.error('Fixed discount cannot be negative');
    return;
  }
  showDiscountModal.value = false;
  toast.success('Discount applied successfully');
}

function resetDiscount() {
  discountType.value = 'none';
  discountValue.value = 0;
  showDiscountModal.value = false;
}

function updateStatus(orderId: number, status: 'paid' | 'cancelled') {
  if (status === 'paid' && !canMarkAsSuccess) {
    toast.warning('You are not allowed to mark this order as success.');
    return;
  }

  const data: any = { status };
  
  // Include discount details for paid orders
  if (status === 'paid') {
    data.original_amount = subtotal.value;
    data.discount_type = discountType.value;
    data.discount_value = discountValue.value;
    data.discount_amount = discountAmount.value;
    data.total_amount = totalAfterDiscount.value;
  }

  router.post(route('orders.updateStatus', orderId), data, {
    preserveState: true,
    onSuccess: () => {
      toast.success(`Order marked as ${status === 'paid' ? 'Success' : 'Void'}!`);
      showPaymentModal.value = false;
    },
    onError: () => {
      toast.error('Failed to update order status.');
    }
  });
}

function setQuickAmount(multiplier: number) {
  const amount = Math.ceil(totalAfterDiscount.value / multiplier) * multiplier;
  amountReceived.value = amount;
}
</script>

<template>
  <Head title="Order Details" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
      <!-- Header Card -->
      <div class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border bg-white dark:bg-gray-900 shadow-lg">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Order #{{ props.order.transaction_code }}
              </h1>
              <p class="text-gray-600 dark:text-gray-400 mt-1">
                Created on {{ new Date(props.order.created_at).toLocaleString() }}
              </p>
            </div>
            <div class="mt-3 sm:mt-0">
              <span
                :class="[
                  'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                  {
                    'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300': props.order.status === 'pending',
                    'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300': props.order.status === 'paid',
                    'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300': props.order.status === 'cancelled'
                  }
                ]"
              >
                <span 
                  :class="[
                    'w-2 h-2 rounded-full mr-2',
                    {
                      'bg-yellow-500': props.order.status === 'pending',
                      'bg-green-500': props.order.status === 'paid',
                      'bg-red-500': props.order.status === 'cancelled'
                    }
                  ]"
                ></span>
                {{ props.order.status?.charAt(0).toUpperCase() + props.order.status?.slice(1) }}
              </span>
            </div>
          </div>
        </div>

        <!-- Order Information -->
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <!-- Show live discount calculation for pending orders -->
          <template v-if="props.order.status === 'pending'">
            <div class="space-y-1">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Subtotal</label>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">₱{{ subtotal.toFixed(2) }}</p>
            </div>

            <div v-if="discountAmount > 0" class="space-y-1">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Discount</label>
              <p class="text-2xl font-bold text-red-600 dark:text-red-400">-₱{{ discountAmount.toFixed(2) }}</p>
              <p class="text-xs text-gray-500">
                {{ discountType === 'percentage' ? `${discountValue}%` : 'Fixed' }}
              </p>
            </div>

            <div class="space-y-1">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Amount</label>
              <p class="text-2xl font-bold text-green-600 dark:text-green-400">₱{{ totalAfterDiscount.toFixed(2) }}</p>
            </div>
          </template>

          <!-- Show saved discount data for paid/cancelled orders -->
          <template v-else>
            <!-- Original Amount (only if discount was applied) -->
            <div v-if="props.order.original_amount" class="space-y-1">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Original Amount</label>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">₱{{ parseFloat(props.order.original_amount).toFixed(2) }}</p>
            </div>

            <!-- Discount Applied (only if exists) -->
            <div v-if="props.order.discount_amount && props.order.discount_amount > 0" class="space-y-1">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Discount Applied</label>
              <p class="text-2xl font-bold text-red-600 dark:text-red-400">-₱{{ parseFloat(props.order.discount_amount).toFixed(2) }}</p>
              <p class="text-xs text-gray-500">
                {{ props.order.discount_type === 'percentage' ? `${props.order.discount_value}%` : 'Fixed Amount' }}
              </p>
            </div>

            <!-- Final/Total Amount -->
            <div class="space-y-1">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">
                {{ props.order.original_amount ? 'Final Amount' : 'Total Amount' }}
              </label>
              <p class="text-2xl font-bold text-green-600 dark:text-green-400">₱{{ parseFloat(props.order.total_amount).toFixed(2) }}</p>
            </div>
          </template>
          
          <div class="space-y-1">
            <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Assessed By</label>
            <div class="flex items-center">
              <div class="w-2 h-2 rounded-full bg-blue-500 mr-2"></div>
              <p class="text-gray-900 dark:text-white font-medium">{{ props.order.user?.name ?? 'KIOSK' }}</p>
            </div>
          </div>

          <div v-if="props.order.status === 'paid'" class="space-y-1">
            <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Marked as Success By</label>
            <p class="text-gray-900 dark:text-white font-medium">{{ props.order.updated_by?.name ?? 'Unknown User' }}</p>
          </div>

          <div v-else-if="props.order.status === 'cancelled'" class="space-y-1">
            <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Marked as Void By</label>
            <p class="text-gray-900 dark:text-white font-medium">{{ props.order.updated_by?.name ?? 'Unknown User' }}</p>
          </div>
        </div>
      </div>

      <!-- Items Card -->
      <div class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border bg-white dark:bg-gray-900 shadow-lg">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
          <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Order Items</h2>
        </div>
        <div class="p-6">
          <div class="space-y-4">
            <div 
              v-for="item in props.order.items" 
              :key="item.id" 
              class="flex items-center justify-between p-4 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
            >
              <div class="flex items-center space-x-4">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                  <span class="text-blue-600 dark:text-blue-300 font-semibold">{{ item.quantity }}x</span>
                </div>
                <div>
                  <h3 class="font-medium text-gray-900 dark:text-white">{{ item.product.name }}</h3>
                  <p class="text-sm text-gray-500 dark:text-gray-400">₱{{ item.price }} each</p>
                </div>
              </div>
              <div class="text-right">
                <p class="font-semibold text-gray-900 dark:text-white">₱{{ (item.price * item.quantity).toFixed(2) }}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ item.quantity }} × ₱{{ item.price }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border bg-white dark:bg-gray-900 shadow-lg">
        <div class="p-6">
          <div class="flex flex-col sm:flex-row gap-3 items-center">
            <!-- Apply Discount -->
            <button
              v-if="!isPaidOrCancelled"
              :disabled="!canApplyDiscount"
              @click="openDiscountModal"
              :class="[
                'flex items-center justify-center px-6 py-3 rounded-lg font-medium transition-all duration-200',
                canApplyDiscount
                  ? 'bg-purple-500 hover:bg-purple-600 text-white shadow-sm hover:shadow-md transform hover:-translate-y-0.5'
                  : 'bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400 cursor-not-allowed'
              ]"
            >
              <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              Apply Discount
            </button>

            <!-- Mark as Success -->
            <button
              v-if="!isPaidOrCancelled"
              :disabled="!canMarkAsSuccess"
              @click="openPaymentModal"
              :class="[
                'flex items-center justify-center px-6 py-3 rounded-lg font-medium transition-all duration-200',
                canMarkAsSuccess 
                  ? 'bg-green-500 hover:bg-green-600 text-white shadow-sm hover:shadow-md transform hover:-translate-y-0.5' 
                  : 'bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400 cursor-not-allowed'
              ]"
            >
              <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
              </svg>
              Mark as Success
            </button>

            <!-- Mark as Void -->
            <button
              v-if="!isPaidOrCancelled && canVoidOrders"
              @click="updateStatus(props.order.id, 'cancelled')"
              class="flex items-center justify-center px-6 py-3 rounded-lg font-medium bg-red-500 hover:bg-red-600 text-white shadow-sm hover:shadow-md transform hover:-translate-y-0.5 transition-all duration-200"
            >
              <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
              </svg>
              Mark as Void
            </button>

            <Link 
              href="/orders" 
              class="sm:ml-auto flex items-center justify-center px-6 py-3 rounded-lg font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 border border-gray-300 dark:border-gray-600 transition-all duration-200"
            >
              <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
              </svg>
              Back to Orders
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Modal -->
    <Teleport to="body">
      <div v-if="showPaymentModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl max-w-md w-full">
          <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Process Payment</h3>
          </div>
          
          <div class="p-6 space-y-4">
            <!-- Total to Pay -->
            <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
              <label class="text-sm font-medium text-blue-700 dark:text-blue-300">Total to Pay</label>
              <p class="text-3xl font-bold text-blue-900 dark:text-blue-100">₱{{ totalAfterDiscount.toFixed(2) }}</p>
            </div>

            <!-- Amount Received -->
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Amount Received</label>
              <input
                v-model.number="amountReceived"
                type="number"
                step="0.01"
                class="w-full px-4 py-3 text-lg font-semibold border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent bg-white dark:bg-gray-800 text-gray-900 dark:text-white"
                placeholder="0.00"
              />
            </div>

            <!-- Quick Amount Buttons -->
            <div class="grid grid-cols-3 gap-2">
              <button
                @click="setQuickAmount(100)"
                class="px-4 py-2 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg font-medium text-gray-700 dark:text-gray-300 transition-colors"
              >
                +₱100
              </button>
              <button
                @click="setQuickAmount(500)"
                class="px-4 py-2 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg font-medium text-gray-700 dark:text-gray-300 transition-colors"
              >
                +₱500
              </button>
              <button
                @click="setQuickAmount(1000)"
                class="px-4 py-2 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg font-medium text-gray-700 dark:text-gray-300 transition-colors"
              >
                +₱1000
              </button>
            </div>

            <!-- Change Amount -->
            <div v-if="amountReceived > 0" class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg">
              <label class="text-sm font-medium text-green-700 dark:text-green-300">Change</label>
              <p class="text-3xl font-bold text-green-900 dark:text-green-100">₱{{ changeAmount.toFixed(2) }}</p>
            </div>

            <!-- Validation Message -->
            <div v-if="amountReceived > 0 && !isPaymentValid" class="text-red-600 dark:text-red-400 text-sm">
              Insufficient amount received
            </div>
          </div>

          <div class="p-6 border-t border-gray-200 dark:border-gray-700 flex gap-3">
            <button
              @click="showPaymentModal = false"
              class="flex-1 px-4 py-3 rounded-lg font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
            >
              Cancel
            </button>
            <button
              @click="updateStatus(props.order.id, 'paid')"
              :disabled="!isPaymentValid"
              :class="[
                'flex-1 px-4 py-3 rounded-lg font-medium transition-colors',
                isPaymentValid
                  ? 'bg-green-500 hover:bg-green-600 text-white'
                  : 'bg-gray-300 dark:bg-gray-700 text-gray-500 cursor-not-allowed'
              ]"
            >
              Confirm Payment
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Discount Modal -->
    <Teleport to="body">
      <div v-if="showDiscountModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl max-w-md w-full">
          <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Apply Discount</h3>
          </div>
          
          <div class="p-6 space-y-4">
            <!-- Discount Type -->
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Discount Type</label>
              <div class="grid grid-cols-3 gap-2">
                <button
                  @click="discountType = 'none'; discountValue = 0"
                  :class="[
                    'px-4 py-2 rounded-lg font-medium transition-colors',
                    discountType === 'none'
                      ? 'bg-purple-500 text-white'
                      : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'
                  ]"
                >
                  None
                </button>
                <button
                  @click="discountType = 'percentage'"
                  :class="[
                    'px-4 py-2 rounded-lg font-medium transition-colors',
                    discountType === 'percentage'
                      ? 'bg-purple-500 text-white'
                      : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'
                  ]"
                >
                  Percentage
                </button>
                <button
                  @click="discountType = 'fixed'"
                  :class="[
                    'px-4 py-2 rounded-lg font-medium transition-colors',
                    discountType === 'fixed'
                      ? 'bg-purple-500 text-white'
                      : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'
                  ]"
                >
                  Fixed
                </button>
              </div>
            </div>

            <!-- Discount Value -->
            <div v-if="discountType !== 'none'">
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                {{ discountType === 'percentage' ? 'Percentage (%)' : 'Amount (₱)' }}
              </label>
              <input
                v-model.number="discountValue"
                type="number"
                step="0.01"
                :max="discountType === 'percentage' ? 100 : subtotal"
                class="w-full px-4 py-3 text-lg font-semibold border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent bg-white dark:bg-gray-800 text-gray-900 dark:text-white"
                placeholder="0"
              />
            </div>

            <!-- Preview -->
            <div v-if="discountAmount > 0" class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg space-y-2">
              <div class="flex justify-between text-sm">
                <span class="text-gray-600 dark:text-gray-400">Subtotal:</span>
                <span class="font-medium text-gray-900 dark:text-white">₱{{ subtotal.toFixed(2) }}</span>
              </div>
              <div class="flex justify-between text-sm">
                <span class="text-gray-600 dark:text-gray-400">Discount:</span>
                <span class="font-medium text-red-600 dark:text-red-400">-₱{{ discountAmount.toFixed(2) }}</span>
              </div>
              <div class="flex justify-between pt-2 border-t border-purple-200 dark:border-purple-800">
                <span class="font-semibold text-gray-900 dark:text-white">Total:</span>
                <span class="font-bold text-purple-600 dark:text-purple-400">₱{{ totalAfterDiscount.toFixed(2) }}</span>
              </div>
            </div>
          </div>

          <div class="p-6 border-t border-gray-200 dark:border-gray-700 flex gap-3">
            <button
              @click="resetDiscount"
              class="flex-1 px-4 py-3 rounded-lg font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
            >
              Cancel
            </button>
            <button
              @click="applyDiscount"
              class="flex-1 px-4 py-3 rounded-lg font-medium bg-purple-500 hover:bg-purple-600 text-white transition-colors"
            >
              Apply
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>