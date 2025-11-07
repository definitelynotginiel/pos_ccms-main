<script setup lang="ts">
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { type BreadcrumbItem } from '@/types';
import { PlusCircle } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'BIR Information', href: '/bir' },
    { title: 'Add BIR Information', href: '/#' },
];

const previewUrl = ref<string | null>(null);

const form = useForm({
  name: '',
  image: null as File | null,
});

function handleFileChange(e: Event) {
  const input = e.target as HTMLInputElement;
  if (!input.files || !input.files[0]) {
    form.image = null;
    previewUrl.value = null;
    return;
  }
  const file = input.files[0];
  form.image = file;
  previewUrl.value = URL.createObjectURL(file);
}

function submit(e: Event) {
  e.preventDefault();
  // Inertia automatically serializes file into FormData when a File object is present
  form.post(route('bir.store'), {
    onStart: () => { /* optional loading state */ },
    onSuccess: () => {
      // You can redirect or clear form if desired
    },
    onError: () => { /* errors available as form.errors */ }
  });
}
</script>

<template>
    <Head title="BIR Information" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                <div class="max-w-full h-full rounded-xl p-5 overflow-hidden shadow-lg bg-[#213448] border-t-6 border-t-orange-500">
                    <form @submit.prevent="submit">
                        <div class="space-y-12">
                            <div class="border-b border-white/10 pb-12">
                                <h2 class="text-base/7 font-semibold text-white">Czaeyra's Cafe and Resto</h2>
                                <p class="mt-1 text-sm/6 text-gray-400">This information will be displayed publicly so be careful what you share.</p>

                                <div class="mt-10 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                                    <div class="sm:col-span-4">
                                        <label for="Productname" class="block text-sm/6 font-medium text-white">Business ID</label>
                                        <div class="mt-2">
                                            <div class="flex items-center rounded-md bg-white/5 pl-3 outline-1 -outline-offset-1 outline-white/10 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-indigo-500">
                                            <div class="shrink-0 text-base text-gray-400 select-none sm:text-sm/6">Czaeyra's/</div>
                                                <input id="Productname" v-model="form.name" type="text" name="name" placeholder="XX-XXXX-XX" class="block min-w-0 grow bg-transparent py-1.5 pr-3 pl-1 text-base text-white placeholder:text-gray-500 focus:outline-none sm:text-sm/6" />
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-span-full">
                                        <label for="cover-photo" class="block text-sm/6 font-medium text-white">Certificate of Registration Photo</label>
                                        <div class="mt-2 flex justify-center rounded-lg border border-dashed border-white/25 px-6 py-10">
                                            <div class="text-center">
                                            <svg v-if="!previewUrl" viewBox="0 0 24 24" fill="currentColor" data-slot="icon" aria-hidden="true" class="mx-auto size-12 text-gray-600">
                                                <path d="M1.5 6a2.25 2.25 0 0 1 2.25-2.25h16.5A2.25 2.25 0 0 1 22.5 6v12a2.25 2.25 0 0 1-2.25 2.25H3.75A2.25 2.25 0 0 1 1.5 18V6ZM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0 0 21 18v-1.94l-2.69-2.689a1.5 1.5 0 0 0-2.12 0l-.88.879.97.97a.75.75 0 1 1-1.06 1.06l-5.16-5.159a1.5 1.5 0 0 0-2.12 0L3 16.061Zm10.125-7.81a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Z" clip-rule="evenodd" fill-rule="evenodd" />
                                            </svg>
                                            <img v-if="previewUrl" :src="previewUrl" class="w-50 h-32 object-cover rounded mx-auto size-12 text-gray-600" />
                                            <div class="mt-4 flex text-sm/6 text-gray-400">
                                                <label for="file-upload" class="relative cursor-pointer rounded-md bg-transparent font-semibold text-indigo-400 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-indigo-500 hover:text-indigo-300">
                                                <span>Upload a file</span>
                                                    <input id="file-upload" type="file" @change="handleFileChange" class="sr-only" />
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs/5 text-gray-400">PNG, JPG, GIF up to 10MB</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-if="form.errors.name" class="text-red-500 text-sm">{{ form.errors.name }}</p>

                        <div class="mt-6 flex items-center justify-end gap-x-6">
                            <Link :href="route('bir.index')" class="text-sm/6 font-semibold text-white"> Cancel</Link>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-indigo-500 px-3 py-2 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
