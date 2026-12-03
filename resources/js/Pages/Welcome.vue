<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{ appName: string; loginUrl: string; modulesUrl: string }>();
</script>

<template>
    <Head :title="appName" />
    <main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-6 py-16">
        <p class="text-sm font-semibold uppercase tracking-widest text-indigo-700">{{ appName }}</p>
        <h1 class="mt-3 text-4xl font-semibold tracking-tight text-slate-950">Base greenfield lista para crecer.</h1>
        <p class="mt-4 max-w-2xl text-lg leading-8 text-slate-600">
            Accede a tu cuenta para trabajar con las empresas y sucursales que tienes asignadas.
        </p>
        <nav aria-label="Estado del sistema" class="mt-8 flex flex-wrap gap-4 text-sm">
            <Link class="rounded-md bg-indigo-700 px-4 py-2 font-medium text-white hover:bg-indigo-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2" :href="loginUrl">Iniciar sesión</Link>
            <Link class="rounded-md border border-slate-300 px-4 py-2 font-medium text-slate-800" :href="modulesUrl">Módulos</Link>
            <a class="rounded-md border border-slate-300 px-4 py-2 font-medium text-slate-800 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2" href="/up">Estado web</a>
            <a class="rounded-md border border-slate-300 px-4 py-2 font-medium text-slate-800 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2" href="/api/v1/health">Estado API</a>
        </nav>
    </main>
</template>
