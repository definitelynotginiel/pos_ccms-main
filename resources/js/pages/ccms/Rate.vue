<script setup lang="ts">
import { useForm, Head } from '@inertiajs/vue3'
import KioskLayout from '@/layouts/KioskLayout.vue'
import { route } from 'ziggy-js'

const props = defineProps<{
  ccmsUser: {
    id: number
    name: string
    transaction_code: string
    image_path: string
  }
}>()

const form = useForm({
  name: '',
  rating: 0,
  comment: ''
})

const setRating = (value: number) => {
  form.rating = value
}

const submitForm = () => {
  form.name = props.ccmsUser.name
  form.post(route('ccmsuser.submitRating', props.ccmsUser.transaction_code))
}

</script>

<template>
  <Head title="CCMS Evaluation" />

  <KioskLayout>
    <!-- Background -->
    <div
      class="flex justify-center items-center min-h-screen bg-gradient-to-br from-gray-100 to-gray-300 dark:from-gray-800 dark:to-gray-900 px-4"
    >
      <!-- Card -->
      <div
        class="w-full max-w-md p-6 sm:p-8 rounded-2xl shadow-2xl bg-white/40 dark:bg-gray-800/40 backdrop-blur-md border border-white/20"
      >
        <!-- Header -->
        <h1
          class="text-2xl font-extrabold text-center text-gray-800 dark:text-white mb-6 tracking-wide"
        >
          CCMS Evaluation
        </h1>

        <!-- User info -->
        <div class="text-center mb-6">
          <img
            :src="`/storage/${props.ccmsUser.image_path}`"
            alt="User photo"
            class="w-20 h-20 sm:w-24 sm:h-24 rounded-full mx-auto shadow-md object-cover ring-4 ring-orange-400/40"
          />
          <h2
            class="mt-3 text-lg sm:text-xl font-semibold text-gray-900 dark:text-white"
          >
            {{ props.ccmsUser.name }}
          </h2>
          <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
            Transaction: {{ props.ccmsUser.transaction_code }}
          </p>
        </div>

        <!-- Rating stars -->
        <div class="flex justify-center space-x-2 mb-6">
            <button
            v-for="i in 5"
            :key="i"
            type="button"
            @click="setRating(i)"
            class="text-3xl sm:text-4xl"
            >
            <span
                :class="form.rating >= i ? 'text-yellow-400' : 'text-green-100'"
            >
                ★
            </span>
            </button>
        </div>

        <!-- Comment -->
        <textarea
          v-model="form.comment"
          placeholder="Leave your feedback..."
          rows="4"
          class="w-full border border-gray-300 dark:border-gray-600 rounded-lg p-3 mb-6 focus:ring-2 focus:ring-orange-400 focus:outline-none resize-none bg-white/70 dark:bg-gray-900/70 text-sm sm:text-base"
        ></textarea>

        <!-- Submit @click="form.post(route('ccmsuser.submitRating', props.ccmsUser.transaction_code))" -->
          <button
            @click="submitForm"
            class="w-full bg-orange-500 hover:bg-orange-600 transition-colors duration-200 text-white font-semibold py-3 rounded-lg shadow-md"
            :disabled="form.processing"
          >
          Submit Evaluation
        </button>
      </div>
    </div>
  </KioskLayout>
</template>
