<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PrimaryButton from '../../Components/PrimaryButton.vue';

const props = defineProps<{
    companyName: string;
    body: string | null;
    revision: number | null;
    updateUrl: string | null;
    modulesUrl: string;
    message: string | null;
}>();

const form = useForm({ body: props.body ?? '' });

function save() {
    if (props.updateUrl) {
        form.put(props.updateUrl, { preserveScroll: true });
    }
}
</script>

<template>
    <main class="mx-auto max-w-3xl space-y-6 px-6 py-12">
        <Head title="Notas de ejemplo" />
        <Link :href="modulesUrl" class="text-sm text-indigo-700 underline">Volver a módulos</Link>
        <div>
            <h1 class="text-3xl font-semibold text-slate-950">Notas de ejemplo</h1>
            <p class="mt-1 text-slate-600">{{ companyName }}</p>
            <p v-if="revision !== null" class="text-sm text-slate-600">Revisión {{ revision }}</p>
        </div>
        <p v-if="message" role="status" class="rounded border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">{{ message }}</p>
        <form v-if="updateUrl" class="space-y-3 rounded-lg border border-slate-200 bg-white p-4" @submit.prevent="save">
            <label for="note" class="block font-semibold text-slate-900">Nota de la empresa</label>
            <textarea
                id="note"
                v-model="form.body"
                class="block w-full rounded-md border-slate-300 text-slate-900"
                rows="5"
                maxlength="4000"
                required
                :aria-invalid="Boolean(form.errors.body)"
                :aria-describedby="form.errors.body ? 'note-error' : undefined"
            />
            <p v-if="form.errors.body" id="note-error" role="alert" class="text-sm text-red-800">{{ form.errors.body }}</p>
            <PrimaryButton :disabled="form.processing">Guardar nota</PrimaryButton>
        </form>
        <p v-else class="whitespace-pre-wrap break-words rounded-lg border border-slate-200 bg-white p-4 text-slate-800">
            {{ body ?? 'Todavía no hay una nota guardada.' }}
        </p>
    </main>
</template>
