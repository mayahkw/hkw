<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    companies: { id: number; name: string; tenant: string; url: string }[];
    administration: { id: number; name: string; url: string }[];
    homeUrl: string;
}>();
</script>

<template>
    <main class="mx-auto max-w-3xl space-y-6 px-6 py-12">
        <Head title="Módulos por empresa" />
        <Link :href="homeUrl" class="text-sm text-indigo-700 underline">Inicio</Link>
        <h1 class="text-3xl font-semibold text-slate-950">Módulos por empresa</h1>
        <p v-if="!companies.length" class="text-slate-700">Tu cuenta aún no tiene empresas asignadas.</p>
        <ul v-else class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
            <li v-for="company in companies" :key="company.id">
                <Link :href="company.url" class="block p-4 text-indigo-700 hover:bg-slate-50">
                    <span class="block font-semibold">{{ company.name }}</span>
                    <span class="text-sm text-slate-600">{{ company.tenant }}</span>
                </Link>
            </li>
        </ul>
        <section v-if="administration.length" aria-labelledby="tenant-administration">
            <h2 id="tenant-administration" class="mb-3 text-xl font-semibold text-slate-950">Administración por cliente</h2>
            <ul class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                <li v-for="client in administration" :key="client.id">
                    <Link :href="client.url" class="block p-4 font-semibold text-indigo-700 hover:bg-slate-50">{{ client.name }}</Link>
                </li>
            </ul>
        </section>
    </main>
</template>
