<script setup lang="ts">
import { Head, Link, useForm, usePage  } from '@inertiajs/vue3';
import { ref } from 'vue';
import { route } from 'ziggy-js';

// Add type assertion para sa page props
const page = usePage();

const form = useForm<{
  email: string;
}>({
  email: '',
});

const showOtpForm = ref(false);
const otpForm = useForm({
  email: '',
  otp_code: ''
});

function submit(e: Event) {
  e.preventDefault();
  form.post(route('attendance.store'), {
    onSuccess: () => {
      showOtpForm.value = true;
      otpForm.email = form.email;
    }
  });
}

function submitOtp(e: Event) {
  e.preventDefault();
  otpForm.post(route('attendance.verify'), {
    onSuccess: () => {
      showOtpForm.value = false;
      form.reset();
      otpForm.reset();
    }
  });
}
</script>

<template>
    <Head title="Daily Attendance" />
    
    <div class="flex min-h-screen flex-col items-center bg-[#FDFDFC] p-6 text-[#1b1b18] lg:justify-center lg:p-8 dark:bg-[#0a0a0a]">
        <header class="mb-6 w-full max-w-[335px] text-sm not-has-[nav]:hidden lg:max-w-4xl">
            <nav class="flex items-center justify-end gap-4">
                <Link
                    href="/"
                    class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]"
                >
                    ← Back to Home
                </Link>
            </nav>
        </header>

        <div class="flex w-full items-center justify-center opacity-100 transition-opacity duration-750 lg:grow starting:opacity-0">
            <main class="flex w-full max-w-[335px] flex-col-reverse overflow-hidden rounded-lg lg:max-w-4xl lg:flex-row">
                <!-- Main Form -->
                <div class="flex-1 rounded-br-lg rounded-bl-lg bg-white p-6 pb-12 text-[13px] leading-[20px] shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] lg:rounded-tl-lg lg:rounded-br-none lg:p-20 dark:bg-[#161615] dark:text-[#EDEDEC] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]">
                    
                    <!-- Success/Error Messages -->
                    <div v-if="($page.props as any).flash?.success" class="mb-4 p-4 bg-green-100...">
                        {{ ($page.props as any).flash.success }}
                    </div>

                    <div v-if="page.props.errors?.email" class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded dark:bg-red-900 dark:border-red-700 dark:text-red-100">
                        {{ page.props.errors.email }}
                    </div>

                    <h1 class="mb-1 font-medium text-lg">Daily Attendance</h1>
                    <p class="mb-6 text-[#706f6c] dark:text-[#A1A09A]">
                        Enter your email to record your attendance
                    </p>

                    <!-- Email Form -->
                    <form v-if="!showOtpForm" @submit.prevent="submit">
                        <div class="space-y-4">
                            <div>
                                <label for="email" class="block text-sm font-medium mb-2">Email Address</label>
                                <input 
                                    v-model="form.email" 
                                    name="email" 
                                    id="email" 
                                    type="email"
                                    placeholder="your.email@example.com" 
                                    class="block w-full rounded-md bg-white border border-gray-300 px-3 py-2 text-base outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 dark:bg-gray-800 dark:border-gray-600 dark:text-white dark:focus:border-orange-400"
                                    required
                                >
                                <p v-if="form.errors.email" class="text-red-500 text-sm mt-1">{{ form.errors.email }}</p>
                            </div>

                            <button 
                                type="submit" 
                                :disabled="form.processing"
                                class="w-full rounded-md bg-orange-500 px-4 py-2 text-white font-semibold hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span v-if="form.processing">Sending...</span>
                                <span v-else>Send Verification Code</span>
                            </button>
                        </div>
                    </form>

                    <!-- OTP Verification Form -->
                    <div v-if="showOtpForm" class="space-y-4">
                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg dark:bg-blue-900/20 dark:border-blue-800">
                            <h3 class="text-lg font-medium mb-2">Enter Verification Code</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                We've sent a 6-digit code to <strong>{{ otpForm.email }}</strong>
                            </p>
                        </div>
                        
                        <form @submit.prevent="submitOtp">
                            <div class="mb-4">
                                <label for="otp_code" class="block text-sm font-medium mb-2">Verification Code</label>
                                <input 
                                    v-model="otpForm.otp_code" 
                                    type="text" 
                                    id="otp_code"
                                    maxlength="6"
                                    placeholder="000000"
                                    class="block w-full rounded-md px-3 py-3 text-center text-2xl tracking-widest border border-gray-300 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 dark:bg-gray-800 dark:border-gray-600 dark:text-white"
                                    required
                                >
                                <p v-if="otpForm.errors.otp_code" class="text-red-500 text-sm mt-1">{{ otpForm.errors.otp_code }}</p>
                                <p v-if="otpForm.errors.email" class="text-red-500 text-sm mt-1">{{ otpForm.errors.email }}</p>
                            </div>
                            
                            <div class="flex gap-3">
                                <button 
                                    type="button"
                                    @click="showOtpForm = false; otpForm.reset()"
                                    class="flex-1 rounded-md border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-800"
                                >
                                    Back
                                </button>
                                <button 
                                    type="submit" 
                                    :disabled="otpForm.processing"
                                    class="flex-1 rounded-md bg-green-500 px-4 py-2 text-white font-semibold hover:bg-green-600 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <span v-if="otpForm.processing">Verifying...</span>
                                    <span v-else>Record Attendance</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Logo Section -->
                <div class="relative -mb-px aspect-335/376 w-full shrink-0 overflow-hidden rounded-t-lg bg-[#fff2f2] lg:mb-0 lg:-ml-px lg:aspect-auto lg:w-[438px] lg:rounded-t-none lg:rounded-r-lg dark:bg-[#1D0002] flex items-center justify-center">
                    <img src="/images/applogoC.png" class="h-80 w-auto" alt="CCMS Logo">
                    <div class="absolute inset-0 rounded-t-lg shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] lg:overflow-hidden lg:rounded-t-none lg:rounded-r-lg dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]" />
                </div>
            </main>
        </div>
        
        <div class="hidden h-14.5 lg:block"></div>
    </div>
</template>