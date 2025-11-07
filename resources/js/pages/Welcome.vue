<script setup lang="ts">
import { dashboard, login, register } from '@/routes';
import { Head, Link } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
</script>

<template>
    <Head title="Welcome">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>
    
    <!-- Enhanced Background with Gradients and Patterns -->
    <div class="relative flex min-h-screen flex-col items-center bg-gradient-to-br from-orange-50 via-white to-pink-50 p-6 text-[#1b1b18] lg:justify-center lg:p-8 dark:from-gray-900 dark:via-[#0a0a0a] dark:to-gray-800 dark:text-white overflow-hidden">
        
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

        <!-- Enhanced Header with Glass Effect -->
        <header class="relative z-10 mb-8 w-full max-w-[335px] text-sm lg:max-w-4xl">
            <nav class="flex items-center justify-end gap-4">
                <!-- Dashboard Link -->
                <Link
                    v-if="$page.props.auth.user"
                    :href="dashboard()"
                    class="group relative overflow-hidden bg-white/80 backdrop-blur-sm border border-orange-200/50 hover:border-orange-300 px-6 py-3 text-sm font-medium leading-normal text-[#1b1b18] rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 dark:bg-gray-800/80 dark:border-gray-600 dark:text-[#EDEDEC] dark:hover:border-gray-500"
                >
                    <span class="relative z-10">🏠 Dashboard</span>
                    <div class="absolute inset-0 bg-gradient-to-r from-orange-500/10 to-pink-500/10 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                </Link>
                
                <!-- Guest Links -->
                <template v-else>
                    <Link
                        :href="login()"
                        class="group relative overflow-hidden bg-white/80 backdrop-blur-sm border border-orange-200/50 hover:border-orange-300 px-6 py-3 text-sm font-medium leading-normal text-[#1b1b18] rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 dark:bg-gray-800/80 dark:border-gray-600 dark:text-[#EDEDEC] dark:hover:border-gray-500"
                    >
                        <span class="relative z-10">🔐 Log in</span>
                        <div class="absolute inset-0 bg-gradient-to-r from-blue-500/10 to-cyan-500/10 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    </Link>
                    
                    <Link
                        :href="route('attendance.index')"
                        class="group relative overflow-hidden bg-white/80 backdrop-blur-sm border border-green-200/50 hover:border-green-300 px-6 py-3 text-sm font-medium leading-normal text-[#1b1b18] rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 dark:bg-gray-800/80 dark:border-gray-600 dark:text-[#EDEDEC] dark:hover:border-gray-500"
                    >
                        <span class="relative z-10">📝 Attendance</span>
                        <div class="absolute inset-0 bg-gradient-to-r from-green-500/10 to-emerald-500/10 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    </Link>
                    
                    <Link
                        :href="route('kiosk.index')"
                        class="group relative overflow-hidden bg-gradient-to-r from-orange-500 to-pink-500 hover:from-orange-600 hover:to-pink-600 px-6 py-3 text-sm font-bold leading-normal text-white rounded-xl shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1 animate-pulse"
                    >
                        <span class="relative z-10">🛒 KIOSK</span>
                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-1000"></div>
                    </Link>
                </template>
            </nav>
        </header>

        <!-- Enhanced Main Content -->
        <div class="relative z-10 flex w-full items-center justify-center opacity-100 transition-opacity duration-750 lg:grow starting:opacity-0">
            <main class="flex w-full max-w-[335px] flex-col-reverse overflow-hidden rounded-2xl shadow-2xl lg:max-w-5xl lg:flex-row">
                
                <!-- Enhanced Left Content Panel -->
                <div class="flex-1 relative overflow-hidden rounded-br-2xl rounded-bl-2xl bg-white/90 backdrop-blur-sm p-8 pb-12 text-[14px] leading-[22px] shadow-xl lg:rounded-tl-2xl lg:rounded-br-none lg:p-20 dark:bg-gray-800/90 dark:text-[#EDEDEC]">
                    
                    <!-- Decorative Elements -->
                    <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-bl from-orange-500/10 to-transparent rounded-full -mr-16 -mt-16"></div>
                    <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-tr from-pink-500/10 to-transparent rounded-full -ml-12 -mb-12"></div>
                    
                    <!-- Enhanced Title Section -->
                    <div class="relative z-10 mb-8">
                        <h1 class="text-3xl lg:text-4xl font-bold mb-4 bg-gradient-to-r from-orange-600 to-pink-600 bg-clip-text text-transparent">
                            Welcome to Czaeyra's
                        </h1>
                        <div class="w-16 h-1 bg-gradient-to-r from-orange-500 to-pink-500 rounded-full mb-4"></div>
                        <p class="text-lg text-gray-600 dark:text-[#A1A09A] leading-relaxed">
                            Your favorite cafe and restaurant management system. <br />Explore our features and get started with the following options.
                        </p>
                    </div>

                    <!-- Enhanced Steps List -->
                    <ul class="mb-8 flex flex-col lg:mb-10 space-y-6">
                        <!-- Kiosk Ordering Step -->
                        <li class="group relative flex items-start gap-6 p-4 rounded-xl hover:bg-orange-50/50 dark:hover:bg-gray-700/30 transition-all duration-300">
                            <!-- Enhanced Timeline Connector -->
                            <div class="relative flex flex-col items-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-orange-500 to-pink-500 shadow-lg group-hover:scale-110 transition-transform duration-300">
                                    <span class="text-2xl">🛒</span>
                                </div>
                                <div class="w-0.5 h-8 bg-gradient-to-b from-orange-300 to-pink-300 mt-2"></div>
                            </div>
                            
                            <!-- Enhanced Content -->
                            <div class="flex-1 pt-2">
                                <span class="text-base font-semibold text-gray-900 dark:text-white block mb-2">
                                    Try our Self-Service Kiosk
                                </span>
                                <a
                                    :href="route('kiosk.index')"
                                    class="inline-flex items-center space-x-2 font-medium text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 underline underline-offset-4 transition-colors duration-300 group-hover:scale-105 transform"
                                >
                                    <span>Order Now</span>
                                    <svg
                                        width="12"
                                        height="12"
                                        viewBox="0 0 10 11"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="transition-transform duration-300 group-hover:translate-x-1 group-hover:-translate-y-1"
                                    >
                                        <path d="M7.70833 6.95834V2.79167H3.54167M2.5 8L7.5 3.00001" stroke="currentColor" stroke-linecap="square" />
                                    </svg>
                                </a>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                    Browse our menu and place your order directly from the kiosk
                                </p>
                            </div>
                        </li>

                        <!-- Attendance Step -->
                        <li class="group relative flex items-start gap-6 p-4 rounded-xl hover:bg-green-50/50 dark:hover:bg-gray-700/30 transition-all duration-300">
                            <!-- Enhanced Timeline Connector -->
                            <div class="relative flex flex-col items-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-green-500 to-emerald-500 shadow-lg group-hover:scale-110 transition-transform duration-300">
                                    <span class="text-2xl">📝</span>
                                </div>
                            </div>
                            
                            <!-- Enhanced Content -->
                            <div class="flex-1 pt-2">
                                <span class="text-base font-semibold text-gray-900 dark:text-white block mb-2">
                                    Staff Attendance System
                                </span>
                                <a
                                    :href="route('attendance.index')"
                                    class="inline-flex items-center space-x-2 font-medium text-green-600 hover:text-green-700 dark:text-green-400 dark:hover:text-green-300 underline underline-offset-4 transition-colors duration-300 group-hover:scale-105 transform"
                                >
                                    <span>Check Attendance</span>
                                    <svg
                                        width="12"
                                        height="12"
                                        viewBox="0 0 10 11"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="transition-transform duration-300 group-hover:translate-x-1 group-hover:-translate-y-1"
                                    >
                                        <path d="M7.70833 6.95834V2.79167H3.54167M2.5 8L7.5 3.00001" stroke="currentColor" stroke-linecap="square" />
                                    </svg>
                                </a>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                    Manage staff attendance and work schedules efficiently
                                </p>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Enhanced Right Visual Panel -->
                <div class="relative -mb-px aspect-335/376 w-full shrink-0 overflow-hidden rounded-t-2xl bg-gradient-to-br from-orange-100 to-pink-100 lg:mb-0 lg:-ml-px lg:aspect-auto lg:w-[500px] lg:rounded-t-none lg:rounded-r-2xl dark:from-gray-800 dark:to-gray-700">
                    
                    <!-- Animated Background Pattern -->
                    <div class="absolute inset-0 opacity-10">
                        <div class="absolute top-10 left-10 w-20 h-20 bg-orange-400 rounded-full animate-pulse"></div>
                        <div class="absolute top-32 right-16 w-16 h-16 bg-pink-400 rounded-full animate-bounce"></div>
                        <div class="absolute bottom-20 left-20 w-24 h-24 bg-yellow-400 rounded-full animate-pulse"></div>
                        <div class="absolute bottom-40 right-12 w-12 h-12 bg-purple-400 rounded-full animate-bounce"></div>
                    </div>

                    <!-- Enhanced Laravel Logo -->
                    <div class="relative z-10 flex items-center justify-center h-full p-8">
                        <div class="text-center">
                            <!-- Logo Container with Glow Effect -->
                            <div class="relative mb-8">
                                <div class="absolute inset-0 bg-gradient-to-r from-orange-500 to-pink-500 rounded-full blur-2xl opacity-20 animate-pulse"></div>
                                
                                <!-- Custom Czaeyra's Logo Text -->
                                <div class="relative text-center">
                                    <!-- Main Brand Name -->
                                    <div class="mb-4">
                                        <h1 class="text-4xl lg:text-5xl font-bold bg-gradient-to-r from-orange-600 via-pink-600 to-purple-600 bg-clip-text text-transparent animate-pulse leading-tight">
                                            Czaeyra's
                                        </h1>
                                        <div class="flex items-center justify-center gap-2 mt-2">
                                            <div class="w-8 h-0.5 bg-gradient-to-r from-transparent to-orange-500"></div>
                                            <span class="text-xl font-semibold text-orange-600 dark:text-orange-400">CAFE & RESTO</span>
                                            <div class="w-8 h-0.5 bg-gradient-to-l from-transparent to-pink-500"></div>
                                        </div>
                                    </div>
                                    
                                    <!-- Decorative Elements -->
                                    <div class="flex justify-center items-center gap-4 text-2xl mb-4">
                                        <span class="animate-bounce">☕</span>
                                        <span class="w-2 h-2 bg-orange-400 rounded-full animate-pulse"></span>
                                        <span class="animate-bounce delay-100">🍽️</span>
                                        <span class="w-2 h-2 bg-pink-400 rounded-full animate-pulse"></span>
                                        <span class="animate-bounce delay-200">🥐</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Welcome Text -->
                            <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white mb-4">
                                Czaeyra's Cafe & Resto
                            </h2>
                            <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                                Your Digital Restaurant Management System
                            </p>
                            
                            <!-- Feature Badges -->
                            <div class="flex flex-wrap justify-center gap-3">
                                <span class="px-4 py-2 bg-white/80 backdrop-blur-sm text-orange-600 font-semibold rounded-full shadow-lg text-sm">
                                    ☕ Fresh Coffee
                                </span>
                                <span class="px-4 py-2 bg-white/80 backdrop-blur-sm text-pink-600 font-semibold rounded-full shadow-lg text-sm">
                                    🍽️ Delicious Food
                                </span>
                                <span class="px-4 py-2 bg-white/80 backdrop-blur-sm text-purple-600 font-semibold rounded-full shadow-lg text-sm">
                                    💫 Great Service
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Glass Overlay Effect -->
                    <div class="absolute inset-0 rounded-t-2xl shadow-xl lg:rounded-t-none lg:rounded-r-2xl border border-white/20"></div>
                </div>
            </main>
        </div>
        
        <!-- Enhanced Footer Space -->
        <div class="hidden h-16 lg:block"></div>
    </div>
</template>