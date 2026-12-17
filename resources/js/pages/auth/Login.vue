<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { store } from '@/routes/login';

defineProps<{
    errors: Record<string, string>;
}>();
</script>

<template>
    <Head title="Login" />

    <div class="mx-auto w-full max-w-md p-6">
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-bold text-white">
                LHQC
            </h1>

            <p class="mt-2 text-sm text-gray-300">
                Quality Control System
            </p>
        </div>

        <Form
            v-bind="store.form()"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="flex flex-col gap-2">
                <label
                    for="username"
                    class="text-sm font-medium text-gray-200"
                >
                    Username
                </label>

                <input
                    id="username"
                    name="username"
                    type="text"
                    autocomplete="username"
                    placeholder="Masukkan username"
                    required
                    autofocus
                    class="w-full rounded-md border bg-background px-3 py-2 text-white placeholder:text-gray-400"
                />

                <p
                    v-if="errors.username"
                    class="text-sm text-red-400"
                >
                    {{ errors.username }}
                </p>
            </div>

            <div class="flex flex-col gap-2">
                <label
                    for="password"
                    class="text-sm font-medium text-gray-200"
                >
                    Password
                </label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="Masukkan password"
                    required
                    class="w-full rounded-md border bg-background px-3 py-2 text-white placeholder:text-gray-400"
                />

                <p
                    v-if="errors.password"
                    class="text-sm text-red-400"
                >
                    {{ errors.password }}
                </p>
            </div>

            <button
                type="submit"
                :disabled="processing"
                class="w-full rounded-md border bg-background px-3 py-2 text-white placeholder:text-gray-400"
            >
                {{ processing ? 'Memproses...' : 'Login' }}
            </button>
        </Form>
    </div>
</template>