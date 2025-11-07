<script setup lang="ts">
import { ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { type BreadcrumbItem } from '@/types';
import { useToast } from 'vue-toastification';

const toast = useToast();

interface Role {
  id: number;
  name: string;
}

const props = defineProps<{
  roles: Role[];
}>();

const csrf = usePage().props.csrf;

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Manage Users', href: '/users' },
  { title: 'New User', href: '/#' },
];

const form = useForm<{
  name: string;
  email: string;
  password: string;
  role_id: number | '';
}>({
  name: '',
  email: '',
  password: '',
  role_id: 3, // default role
});

// Check if selected role is crew
const isCrew = computed(() => {
  const selectedRole = props.roles.find(role => role.id === Number(form.role_id));
  return selectedRole?.name === 'crew';
});

function submit(e: Event) {
  e.preventDefault();

  // Allow only these email domains:
  const allowedDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com'];
  const emailDomain = form.email.split('@')[1];

  if (!emailDomain || !allowedDomains.includes(emailDomain.toLowerCase())) {
    toast.error("Please use a valid email (Gmail, Yahoo, Outlook, or Hotmail).");
    return;
  }

  // Skip password validation for crew members
  if (!isCrew.value && !form.password) {
    toast.error("Password is required for non-crew users.");
    return;
  }

  form.post(route('users.store'), {
    onError: () => {
      toast.error("Something went wrong!");
    }
  });
}
</script>

<template>
    <Head title="Users" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                <div class="max-w-full h-full rounded-xl p-5 overflow-hidden shadow-lg bg-[#213448] border-t-6 border-t-orange-500">
                    <form @submit.prevent="submit">
                        <div class="space-y-12">
                            <div class="border-b border-white/10 pb-12">
                                <h2 class="text-base/7 font-semibold text-white">Users Information</h2>
                                <p class="mt-1 text-sm/6 text-gray-400">This information will be displayed publicly so be careful what you share.</p>

                                <div class="mt-10 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                                    <div class="sm:col-span-4">
                                        <label for="Email" class="block text-sm/6 font-medium text-white">Name</label>
                                        <div class="mt-2">
                                            <div class="flex items-center rounded-md bg-white/5 pl-3 outline-1 -outline-offset-1 outline-white/10 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-indigo-500">
                                            <div class="shrink-0 text-base text-gray-400 select-none sm:text-sm/6">Czaeyra's/</div>
                                                <input id="Email" v-model="form.name" type="text" name="name" placeholder="John Doe" class="block min-w-0 grow bg-transparent py-1.5 pr-3 pl-1 text-base text-white placeholder:text-gray-500 focus:outline-none sm:text-sm/6" />
                                            </div>
                                        </div>
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label for="email" class="block text-sm/6 font-medium text-white">Email</label>
                                        <div class="mt-2">
                                            <input v-model="form.email" name="email" id="email" placeholder="example@test.com" class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6">
                                        </div>
                                        <p v-if="isCrew" class="mt-1 text-xs text-yellow-400">
                                            This email will be used for attendance verification only. User cannot login.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="border-b border-white/10 pb-12">
                            <h2 class="text-base/7 font-semibold text-white">Password And Roles</h2>
                            <p class="mt-1 text-sm/6 text-gray-400">Please enter users password and role.</p>

                            <div class="mt-10 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                                <!-- Only show password field if NOT crew -->
                                <div v-if="!isCrew" class="sm:col-span-3">
                                    <label for="Price" class="block text-sm/6 font-medium text-white">Password</label>
                                    <div class="mt-2">
                                        <input id="Price" v-model="form.password" type="password" name="password" class="block w-full rounded-md bg-white/5 px-3 py-1.5 text-base text-white outline-1 -outline-offset-1 outline-white/10 placeholder:text-gray-500 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6" />
                                    </div>
                                </div>
                                
                                <div v-else class="sm:col-span-3">
                                    <div class="rounded-md bg-yellow-500/10 p-4 border border-yellow-500/20">
                                        <div class="flex">
                                            <div class="flex-shrink-0">
                                                <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                            <div class="ml-3">
                                                <h3 class="text-sm font-medium text-yellow-400">Attendance Only Account</h3>
                                                <div class="mt-2 text-sm text-yellow-300">
                                                    <p>This crew member will only be used for attendance tracking and cannot login to the system.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="sm:col-span-3">
                                    <label for="country" class="block text-sm/6 font-medium text-white">Role</label>
                                    <div class="mt-2 grid grid-cols-1">
                                        <select v-model="form.role_id" class="col-start-1 row-start-1 w-full appearance-none rounded-md bg-white/5 py-1.5 pr-8 pl-3 text-base text-white outline-1 -outline-offset-1 outline-white/10 *:bg-gray-800 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-500 sm:text-sm/6">
                                            <option v-for="role in roles" :value="Number(role.id)" :key="role.id">
                                            {{ role.name }}
                                            </option>
                                        </select>
                                        <svg viewBox="0 0 16 16" fill="currentColor" data-slot="icon" aria-hidden="true" class="pointer-events-none col-start-1 row-start-1 mr-2 size-5 self-center justify-self-end text-gray-400 sm:size-4">
                                            <path d="M4.22 6.22a.75.75 0 0 1 1.06 0L8 8.94l2.72-2.72a.75.75 0 1 1 1.06 1.06l-3.25 3.25a.75.75 0 0 1-1.06 0L4.22 7.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" fill-rule="evenodd" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            </div>
                        </div>
                        <p v-if="form.errors.name" class="text-red-500 text-sm">{{ form.errors.name }}</p>
                        <p v-if="form.errors.password" class="text-red-500 text-sm">{{ form.errors.password }}</p>
                        <p v-if="form.errors.email" class="text-red-500 text-sm">{{ form.errors.email }}</p>

                        <div class="mt-6 flex items-center justify-end gap-x-6">
                            <Link :href="route('users.showadmin')" class="text-sm/6 font-semibold text-white"> Show Administrators Account </Link>
                            <Link :href="route('users.index')" class="text-sm/6 font-semibold text-white"> Cancel</Link>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-indigo-500 px-3 py-2 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>