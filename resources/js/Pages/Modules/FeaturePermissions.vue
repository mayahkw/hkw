<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PrimaryButton from '../../Components/PrimaryButton.vue';

type Rule = { key: string; name: string; feature: string; override: boolean | null; url: string };

defineProps<{
    company: string;
    members: { id: number; name: string; url: string }[];
    selectedId: number | null;
    rules: Rule[];
    tenantUrl: string;
    message: string | null;
}>();

const form = useForm<{ allowed: boolean | null }>({ allowed: null });
const options = [
    { value: null, label: 'Según su rol' },
    { value: true, label: 'Permitir' },
    { value: false, label: 'Denegar' },
];

function update(rule: Rule, allowed: boolean | null) {
    if (!form.processing && rule.override !== allowed) {
        form.allowed = allowed;
        form.put(rule.url, { preserveScroll: true });
    }
}
</script>

<template>
    <main class="mx-auto max-w-3xl space-y-6 px-6 py-12">
        <Head title="Permisos por función" />
        <Link :href="tenantUrl" class="text-sm text-indigo-700 underline">Volver a administración</Link>
        <h1 class="text-3xl font-semibold text-slate-950">Permisos de {{ company }}</h1>
        <p v-if="message" role="status" class="rounded border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">{{ message }}</p>
        <p v-if="form.errors.allowed" role="alert" class="text-sm text-red-800">{{ form.errors.allowed }}</p>
        <p v-if="!members.length" class="text-slate-700">Esta empresa aún no tiene usuarios asignados.</p>
        <nav v-else aria-label="Usuarios asignados" class="flex flex-wrap gap-3">
            <Link v-for="member in members" :key="member.id" :href="member.url" :aria-current="selectedId === member.id ? 'page' : undefined" class="rounded border border-slate-300 px-3 py-2 text-indigo-700 underline aria-[current=page]:bg-indigo-100">
                {{ member.name }}
            </Link>
        </nav>
        <p v-if="selectedId && !rules.length" class="text-slate-700">Los módulos instalados no publican permisos por función.</p>
        <ul v-if="rules.length" class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
            <li v-for="rule in rules" :key="rule.key" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ rule.name }}</h2>
                    <p class="text-sm text-slate-700">{{ rule.feature === 'view' ? 'Ver' : rule.feature === 'edit' ? 'Editar' : rule.feature }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <PrimaryButton v-for="option in options" :key="option.label" type="button"
                        :aria-pressed="rule.override === option.value" :disabled="form.processing || rule.override === option.value"
                        @click="update(rule, option.value)">
                        {{ option.label }}
                    </PrimaryButton>
                </div>
            </li>
        </ul>
    </main>
</template>
