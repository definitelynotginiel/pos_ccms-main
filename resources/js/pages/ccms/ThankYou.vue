<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import { CheckCircle, Star, Heart, Sparkles } from 'lucide-vue-next'
import KioskLayout from '@/layouts/KioskLayout.vue'

// Declare window to fix TypeScript error
declare global {
  interface Window {
    close(): void;
  }
}

const props = defineProps<{
  ccmsUser: {
    id: number
    name: string
    transaction_code: string
    image_path: string
  }
}>()

const countdown = ref(5)
const showAnimation = ref(false)

const closeWindow = () => {
  if (typeof window !== 'undefined') {
    window.close()
  }
}

onMounted(() => {
  // Trigger animation
  setTimeout(() => {
    showAnimation.value = true
  }, 300)

  // Countdown timer
  const timer = setInterval(() => {
    countdown.value--
    if (countdown.value <= 0) {
      clearInterval(timer)
      closeWindow()
    }
  }, 1000)

  // Cleanup timer if component unmounts
  onUnmounted(() => {
    clearInterval(timer)
  })
})
</script>

<template>
  <Head title="Thank You - CCMS Evaluation" />

  <KioskLayout>
    <!-- Background with animated gradient -->
    <div class="relative min-h-screen bg-gradient-to-br from-emerald-400 via-teal-500 to-blue-600 overflow-hidden">
      
      <!-- Animated background elements -->
      <div class="absolute inset-0 opacity-20">
        <!-- Floating circles -->
        <div class="absolute top-20 left-20 w-32 h-32 bg-white rounded-full animate-bounce opacity-30" style="animation-delay: 0s;"></div>
        <div class="absolute top-40 right-32 w-24 h-24 bg-white rounded-full animate-bounce opacity-20" style="animation-delay: 1s;"></div>
        <div class="absolute bottom-32 left-1/4 w-40 h-40 bg-white rounded-full animate-bounce opacity-25" style="animation-delay: 2s;"></div>
        <div class="absolute bottom-20 right-20 w-28 h-28 bg-white rounded-full animate-bounce opacity-30" style="animation-delay: 1.5s;"></div>
        
        <!-- Sparkle effects -->
        <div class="absolute top-1/4 left-1/3 animate-pulse opacity-40">
          <Sparkles class="w-8 h-8 text-white" />
        </div>
        <div class="absolute top-3/4 right-1/4 animate-pulse opacity-30" style="animation-delay: 0.5s;">
          <Sparkles class="w-6 h-6 text-white" />
        </div>
        <div class="absolute top-1/2 left-1/4 animate-pulse opacity-35" style="animation-delay: 1s;">
          <Sparkles class="w-10 h-10 text-white" />
        </div>
      </div>

      <!-- Main content -->
      <div class="relative flex justify-center items-center min-h-screen px-4">
        <div 
          :class="[
            'w-full max-w-lg p-8 sm:p-10 rounded-3xl shadow-2xl backdrop-blur-lg border border-white/30 text-center transform transition-all duration-1000',
            showAnimation ? 'scale-100 opacity-100 translate-y-0' : 'scale-90 opacity-0 translate-y-8'
          ]"
          style="background: rgba(255, 255, 255, 0.15);"
        >
          
          <!-- Success icon with pulse animation -->
          <div class="relative mb-8">
            <div class="absolute inset-0 bg-green-400 rounded-full animate-ping opacity-75"></div>
            <div class="relative bg-white rounded-full p-4 mx-auto w-24 h-24 flex items-center justify-center shadow-lg">
              <CheckCircle class="w-12 h-12 text-green-500 animate-pulse" />
            </div>
          </div>

          <!-- Thank you message -->
          <div class="mb-8">
            <h1 class="text-4xl sm:text-5xl font-black text-white mb-4 tracking-wide drop-shadow-lg">
              Thank You!
            </h1>
            <div class="flex justify-center items-center space-x-2 mb-4">
              <Heart class="w-6 h-6 text-pink-300 animate-pulse" />
              <p class="text-xl text-white/90 font-semibold">
                Your feedback matters to us
              </p>
              <Heart class="w-6 h-6 text-pink-300 animate-pulse" />
            </div>
          </div>

          <!-- User appreciation -->
          <div class="mb-8 p-4 rounded-2xl bg-white/20 backdrop-blur-sm border border-white/20">
            <div class="flex justify-center items-center space-x-3 mb-3">
              <img
                :src="`/storage/${props.ccmsUser.image_path}`"
                alt="User photo"
                class="w-14 h-14 rounded-full object-cover ring-4 ring-white/50 shadow-lg"
              />
              <div class="text-left">
                <h2 class="text-lg font-bold text-white">
                  {{ props.ccmsUser.name }}
                </h2>
                <p class="text-sm text-white/80">
                  Transaction: {{ props.ccmsUser.transaction_code }}
                </p>
              </div>
            </div>
            
            <!-- Rating stars decoration -->
            <div class="flex justify-center space-x-1">
              <Star 
                v-for="i in 5" 
                :key="i" 
                class="w-5 h-5 text-yellow-300 fill-current animate-pulse" 
                :style="{ animationDelay: `${i * 0.1}s` }"
              />
            </div>
          </div>

          <!-- Success message -->
          <div class="mb-6">
            <p class="text-lg text-white/95 mb-2 font-medium">
              Your evaluation has been submitted successfully!
            </p>
            <p class="text-white/80">
              We appreciate your time and valuable feedback.
            </p>
          </div>

          <!-- Auto-close notification -->
          <div class="bg-white/20 backdrop-blur-sm rounded-2xl p-4 border border-white/20">
            <div class="flex justify-center items-center space-x-2 mb-2">
              <div class="w-3 h-3 bg-orange-400 rounded-full animate-pulse"></div>
              <p class="text-white/90 font-semibold">
                Auto-closing in {{ countdown }} seconds
              </p>
            </div>
            <div class="w-full bg-white/20 rounded-full h-2 overflow-hidden">
              <div 
                class="bg-gradient-to-r from-orange-400 to-pink-400 h-full rounded-full transition-all duration-1000 ease-linear"
                :style="{ width: `${(countdown / 5) * 100}%` }"
              ></div>
            </div>
          </div>

          <!-- Optional: Manual close button -->
          <button
            @click="closeWindow"
            class="mt-6 px-8 py-3 bg-white/20 hover:bg-white/30 text-white font-semibold rounded-xl border border-white/30 transition-all duration-300 hover:scale-105 backdrop-blur-sm shadow-lg"
          >
            Close Now
          </button>

        </div>
      </div>

      <!-- Footer sparkles -->
      <div class="absolute bottom-10 left-1/2 transform -translate-x-1/2">
        <div class="flex space-x-4 opacity-60">
          <Sparkles class="w-4 h-4 text-white animate-pulse" />
          <Sparkles class="w-6 h-6 text-white animate-pulse" style="animation-delay: 0.3s;" />
          <Sparkles class="w-4 h-4 text-white animate-pulse" style="animation-delay: 0.6s;" />
        </div>
      </div>
    </div>
  </KioskLayout>
</template>

<style scoped>
@keyframes float {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-10px); }
}

.animate-float {
  animation: float 3s ease-in-out infinite;
}

/* Custom pulse animation for stars */
@keyframes star-pulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.7; transform: scale(1.1); }
}

/* Smooth entrance animation */
@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(30px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}
</style>