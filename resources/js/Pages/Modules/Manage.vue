<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PrimaryButton from '../../Components/PrimaryButton.vue';

type Module = { id: string; name: string; version: string; enabled: boolean; active: boolean; updateUrl: string | null };

defineProps<{
    company: { name: string; tenant: string };
    modules: Module[];
    menu: { module: string; label: string; url: string }[];
    companiesUrl: string;
    message: string | null;
}>();

const form = useForm({ active: false });

function toggle(module: Module) {
    if (module.updateUrl && !form.processing) {
        form.active = !module.enabled;
        form.put(module.updateUrl, { preserveScroll: true });
    }
}
</script>

<template>
    <main class="mx-auto max-w-3xl space-y-6 px-6 py-12">
        <Head title="Gestor de módulos" />
        <Link :href="companiesUrl" class="text-sm text-indigo-700 underline">Cambiar empresa</Link>
        <div>
            <h1 class="text-3xl font-semibold text-slate-950">Módulos de {{ company.name }}</h1>
            <p class="mt-1 text-slate-600">{{ company.tenant }}</p>
        </div>
        <p v-if="message" role="status" class="rounded border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">{{ message }}</p>
        <p v-if="form.errors.active" role="alert" class="rounded border border-red-200 bg-red-50 p-3 text-red-900">{{ form.errors.active }}</p>
        <nav v-if="menu.length" aria-label="Módulos activos" class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="font-semibold text-slate-900">Abrir un módulo</h2>
            <ul class="mt-2 space-y-2">
                <li v-for="entry in menu" :key="`${entry.module}-${entry.url}`">
                    <Link :href="entry.url" class="text-indigo-700 underline">{{ entry.label }}</Link>
                </li>
            </ul>
        </nav>
        <p v-if="!modules.length" class="text-slate-700">No hay módulos instalados.</p>
        <ul v-else class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
            <li v-for="module in modules" :key="module.id" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ module.name }}</h2>
                    <p class="text-sm text-slate-600">{{ module.active ? 'Activo' : module.enabled ? 'No disponible' : 'Inactivo' }} · {{ module.version }}</p>
                </div>
                <PrimaryButton
                    v-if="module.updateUrl"
                    type="button"
                    :aria-label="`${module.enabled ? 'Desactivar' : 'Activar'} ${module.name}`"
                    :disabled="form.processing"
                    @click="toggle(module)"
                >
                    {{ module.enabled ? 'Desactivar' : 'Activar' }}
                </PrimaryButton>
            </li>
        </ul>
    </main>
</template>
