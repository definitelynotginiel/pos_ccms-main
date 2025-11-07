<script setup lang="ts">
import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { register } from '@/routes';
import { request } from '@/routes/password';
import { Form, Head } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { route } from 'ziggy-js';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Log in" />
    
    <!-- Enhanced Background with Gradients and Patterns -->
    <div class="relative flex min-h-screen flex-col items-center justify-center bg-gradient-to-br from-orange-50 via-white to-pink-50 p-6 text-[#1b1b18] dark:from-gray-900 dark:via-[#0a0a0a] dark:to-gray-800 dark:text-white overflow-hidden">
        
        <!-- Animated Background Elements -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <!-- Floating Circles -->
            <div class="absolute top-20 left-20 w-32 h-32 bg-orange-200/30 rounded-full animate-pulse blur-xl"></div>
            <div class="absolute top-40 right-32 w-24 h-24 bg-pink-200/40 rounded-full animate-bounce blur-lg"></div>
            <div class="absolute bottom-32 left-40 w-40 h-40 bg-yellow-200/20 rounded-full animate-pulse blur-2xl"></div>
            <div class="absolute bottom-20 right-20 w-28 h-28 bg-purple-200/30 rounded-full animate-bounce blur-xl"></div>
            
            <!-- Grid Pattern -->
            <div class="absolute inset-0 opacity-5" 
                 style="background-image: url('data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2240%22 height=%2240%22 viewBox=%220 0 40 40%22><g fill=%22%23000000%22><circle cx=%2220%22 cy=%2220%22 r=%221%22/></g></svg>');">
            </div>
        </div>

        <!-- Main Content Container -->
        <div class="relative z-10 w-full max-w-md">
            <!-- Enhanced Brand Logo Section -->
            <div class="text-center mb-8">
                <div class="relative mb-6">
                    <div class="absolute inset-0 bg-gradient-to-r from-orange-500 to-pink-500 rounded-full blur-2xl opacity-20 animate-pulse"></div>
                    
                    <!-- Custom Czaeyra's Logo Text -->
                    <div class="relative text-center">
                        <!-- Main Brand Name -->
                        <div class="mb-4">
                            <h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-orange-600 via-pink-600 to-purple-600 bg-clip-text text-transparent animate-pulse leading-tight">
                                Czaeyra's
                            </h1>
                            <div class="flex items-center justify-center gap-2 mt-2">
                                <div class="w-6 h-0.5 bg-gradient-to-r from-transparent to-orange-500"></div>
                                <span class="text-lg font-semibold text-orange-600 dark:text-orange-400">CAFE & RESTO</span>
                                <div class="w-6 h-0.5 bg-gradient-to-l from-transparent to-pink-500"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="space-y-2">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Welcome Back!</h2>
                    <p class="text-gray-600 dark:text-gray-300">Sign in to your account to continue</p>
                </div>
            </div>

            <!-- Enhanced Login Form Container -->
            <div class="relative overflow-hidden bg-white/90 backdrop-blur-sm rounded-2xl shadow-2xl border border-white/20 p-8 dark:bg-gray-800/90 dark:border-gray-700/50">
                <!-- Decorative Elements -->
                <div class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-bl from-orange-500/10 to-transparent rounded-full -mr-12 -mt-12"></div>
                <div class="absolute bottom-0 left-0 w-20 h-20 bg-gradient-to-tr from-pink-500/10 to-transparent rounded-full -ml-10 -mb-10"></div>
                
                <!-- Status Message -->
                <div v-if="status" class="relative z-10 mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl">
                    <p class="text-center text-sm font-medium text-green-600 dark:text-green-400">
                        {{ status }}
                    </p>
                </div>

                <!-- Enhanced Form -->
                <Form
                    v-bind="AuthenticatedSessionController.store.form()"
                    :reset-on-success="['password']"
                    v-slot="{ errors, processing }"
                    class="relative z-10 space-y-6"
                >
                    <!-- Email Field -->
                    <div class="space-y-3">
                        <Label for="email" class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                            Email Address
                        </Label>
                        <div class="relative">
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autofocus
                                :tabindex="1"
                                autocomplete="email"
                                placeholder="Enter your email"
                                class="w-full px-4 py-3 border-2 border-gray-200 dark:border-gray-600 rounded-xl bg-white/80 dark:bg-gray-700/80 backdrop-blur-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all duration-300"
                            />
                            <div class="absolute inset-0 rounded-xl bg-gradient-to-r from-orange-500/5 to-pink-500/5 pointer-events-none opacity-0 group-focus-within:opacity-100 transition-opacity duration-300"></div>
                        </div>
                        <InputError :message="errors.email" class="text-red-500 text-sm" />
                    </div>

                    <!-- Password Field -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <Label for="password" class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                                Password
                            </Label>
                            <TextLink 
                                v-if="canResetPassword" 
                                :href="request()" 
                                class="text-sm text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 font-medium transition-colors duration-300" 
                                :tabindex="5"
                            > 
                                Forgot password? 
                            </TextLink>
                        </div>
                        <div class="relative">
                            <Input
                                id="password"
                                type="password"
                                name="password"
                                required
                                :tabindex="2"
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                class="w-full px-4 py-3 border-2 border-gray-200 dark:border-gray-600 rounded-xl bg-white/80 dark:bg-gray-700/80 backdrop-blur-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all duration-300"
                            />
                            <div class="absolute inset-0 rounded-xl bg-gradient-to-r from-orange-500/5 to-pink-500/5 pointer-events-none opacity-0 group-focus-within:opacity-100 transition-opacity duration-300"></div>
                        </div>
                        <InputError :message="errors.password" class="text-red-500 text-sm" />
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between py-2">
                        <Label for="remember" class="flex items-center space-x-3 cursor-pointer group">
                            <Checkbox 
                                id="remember" 
                                name="remember" 
                                :tabindex="3" 
                                class="border-2 border-gray-300 dark:border-gray-600 focus:border-orange-500 focus:ring-orange-500/20" 
                            />
                            <span class="text-sm text-gray-700 dark:text-gray-300 group-hover:text-orange-600 transition-colors duration-300">Remember me</span>
                        </Label>
                    </div>

                    <!-- Enhanced Submit Button -->
                    <Button 
                        type="submit" 
                        class="group relative overflow-hidden w-full bg-gradient-to-r from-orange-600 to-pink-600 hover:from-orange-700 hover:to-pink-700 text-white font-bold py-4 px-6 rounded-xl shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none" 
                        :tabindex="4" 
                        :disabled="processing"
                    >
                        <!-- Button Shine Effect -->
                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-1000"></div>
                        
                        <span class="relative flex items-center justify-center gap-2">
                            <LoaderCircle v-if="processing" class="h-5 w-5 animate-spin" />
                            <span v-if="!processing">-</span>
                            {{ processing ? 'Signing in...' : 'Sign In' }}
                        </span>
                    </Button>

                    <!-- Enhanced Footer Links -->
                    <div class="text-center space-y-4 pt-4 border-t border-gray-200 dark:border-gray-600">
                        <div class="flex items-center justify-center space-x-4">
                            <div class="h-px bg-gray-200 dark:bg-gray-600 flex-1"></div>
                            <span class="text-xs text-gray-500 dark:text-gray-400 px-2">OR</span>
                            <div class="h-px bg-gray-200 dark:bg-gray-600 flex-1"></div>
                        </div>
                        
                        <TextLink 
                            :href="route('attendance.index')" 
                            :tabindex="5" 
                            class="inline-flex items-center gap-2 text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 font-medium transition-colors duration-300"
                        >
                            Check Attendance
                        </TextLink>
                    </div>
                </Form>
            </div>

            <!-- Additional Quick Links -->
            <div class="mt-6 text-center">
                <TextLink 
                    :href="route('kiosk.index')" 
                    class="group inline-flex items-center gap-2 bg-white/80 backdrop-blur-sm border border-orange-200/50 hover:border-orange-300 px-6 py-3 text-sm font-medium text-orange-600 hover:text-orange-700 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 dark:bg-gray-800/80 dark:border-gray-600 dark:text-orange-400 dark:hover:text-orange-300"
                >
                    <span>Continue to Kiosk</span>
                    <div class="w-2 h-2 bg-orange-400 rounded-full animate-pulse group-hover:animate-bounce"></div>
                </TextLink>
            </div>
        </div>
    </div>
</template>