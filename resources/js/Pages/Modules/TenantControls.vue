<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PrimaryButton from '../../Components/PrimaryButton.vue';

type Module = { id: string; name: string; allowed: boolean; licenseRequired: boolean; licensedThrough: string | null; url: string };

defineProps<{
    tenant: string;
    modules: Module[];
    companies: { id: number; name: string; url: string }[];
    companiesUrl: string;
    message: string | null;
}>();

const form = useForm({ allowed: true });

function toggle(module: Module) {
    form.allowed = !module.allowed;
    form.put(module.url, { preserveScroll: true });
}
</script>

<template>
    <main class="mx-auto max-w-3xl space-y-6 px-6 py-12">
        <Head title="Administración de módulos" />
        <Link :href="companiesUrl" class="text-sm text-indigo-700 underline">Volver a módulos</Link>
        <h1 class="text-3xl font-semibold text-slate-950">Administrar módulos de {{ tenant }}</h1>
        <p class="text-slate-700">Bloquear un módulo suspende su acceso en las empresas del cliente y conserva sus datos.</p>
        <p v-if="message" role="status" class="rounded border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">{{ message }}</p>
        <p v-if="form.errors.allowed" role="alert" class="text-sm text-red-800">{{ form.errors.allowed }}</p>
        <p v-if="!modules.length" class="text-slate-700">No hay módulos instalados.</p>
        <ul v-else class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
            <li v-for="module in modules" :key="module.id" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ module.name }}</h2>
                    <p class="text-sm text-slate-600">{{ module.allowed ? 'Permitido' : 'Bloqueado' }}</p>
                    <p v-if="module.licenseRequired" class="text-sm text-slate-600">
                        {{ module.licensedThrough ? 'Licencia hasta ' + module.licensedThrough : 'Sin licencia asignada' }}
                    </p>
                </div>
                <PrimaryButton type="button" :disabled="form.processing" :aria-label="(module.allowed ? 'Bloquear ' : 'Permitir ') + module.name" @click="toggle(module)">
                    {{ module.allowed ? 'Bloquear' : 'Permitir' }}
                </PrimaryButton>
            </li>
        </ul>
        <section v-if="companies.length" aria-labelledby="feature-permissions">
            <h2 id="feature-permissions" class="text-xl font-semibold text-slate-950">Permisos por función</h2>
            <ul class="mt-3 space-y-2">
                <li v-for="company in companies" :key="company.id">
                    <Link :href="company.url" class="text-indigo-700 underline">{{ company.name }}</Link>
                </li>
            </ul>
        </section>
    </main>
</template>
