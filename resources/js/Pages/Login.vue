<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PrimaryButton from '../Components/PrimaryButton.vue';

defineProps<{
    providers: { name: string; url: string }[];
    entryUrl: string | null;
    accountName: string | null;
    message: string | null;
    unlinked: { provider: string; subject: string } | null;
    logoutUrl: string;
    homeUrl: string;
    modulesUrl: string;
}>();

const form = useForm({});
</script>

<template>
    <main class="mx-auto flex min-h-screen max-w-lg flex-col justify-center gap-5 px-6 py-12">
        <Head title="Acceso a HKW" />
        <h1 class="text-3xl font-semibold text-slate-950">
            {{ accountName ? 'Tu sesión de HKW' : 'Iniciar sesión' }}
        </h1>
        <p v-if="message" class="rounded border border-slate-300 p-3 text-slate-800" role="status">{{ message }}</p>
        <p v-if="unlinked" class="break-all text-sm text-slate-700">
            Identificador verificado para configurar el vínculo en local
            <code>{{ unlinked.provider }} / {{ unlinked.subject }}</code>
        </p>
        <template v-if="accountName">
            <p>Sesión iniciada como {{ accountName }}.</p>
            <Link :href="modulesUrl" class="font-medium text-indigo-700 underline">Abrir gestor de módulos</Link>
            <form @submit.prevent="form.post(logoutUrl)">
                <PrimaryButton :disabled="form.processing">Cerrar sesión</PrimaryButton>
            </form>
        </template>
        <a v-else-if="entryUrl" :href="entryUrl" class="font-medium text-indigo-700 underline">Abrir acceso de HKW</a>
        <template v-else-if="providers.length">
            <form v-for="provider in providers" :key="provider.name" @submit.prevent="form.post(provider.url)">
                <PrimaryButton class="w-full justify-center" :disabled="form.processing">
                    Continuar con {{ provider.name }}
                </PrimaryButton>
            </form>
        </template>
        <p v-else class="text-slate-700">Pide al administrador que habilite un proveedor de inicio de sesión.</p>
        <Link :href="homeUrl" class="text-sm text-slate-700 underline">Volver al inicio</Link>
    </main>
</template>
