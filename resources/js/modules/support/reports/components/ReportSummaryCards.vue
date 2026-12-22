<script setup lang="ts">
import { computed } from 'vue';
import { ArrowUpRight, Bot, Clock, Hourglass, Inbox, UserCheck } from '@lucide/vue';
import type { ReportSummary } from '../types/report';

const props = defineProps<{
    summary: ReportSummary;
}>();

const cards = computed(() => [
    {
        label: 'Incidencias',
        value: props.summary.total,
        hint: `${props.summary.resolution.pending} pendientes`,
        icon: Inbox,
    },
    {
        label: 'Resueltas por el asistente',
        value: props.summary.resolution.by_ai,
        hint: `${props.summary.rates.ai}% del total`,
        icon: Bot,
    },
    {
        label: 'Resueltas por el personal',
        value: props.summary.resolution.by_staff,
        hint: `${props.summary.rates.staff}% del total`,
        icon: UserCheck,
    },
    {
        label: 'Sin confirmar',
        value: props.summary.resolution.unconfirmed,
        hint: `${props.summary.rates.unconfirmed}% del total`,
        icon: Hourglass,
    },
    {
        label: 'Escaladas al personal',
        value: props.summary.resolution.escalated,
        hint: 'El asistente no resolvió',
        icon: ArrowUpRight,
    },
]);

// Minutos → texto legible
const formatMinutes = (minutes: number | null): string => {
    if (minutes === null) return '—';
    if (minutes < 60) return `${minutes} min`;
    if (minutes < 60 * 24) return `${(minutes / 60).toFixed(1)} h`;

    return `${(minutes / 60 / 24).toFixed(1)} días`;
};

const times = computed(() => [
    {
        label: 'Primera respuesta del personal',
        value: formatMinutes(props.summary.times.first_response_minutes),
                hint: props.summary.times.first_response_count === 1
            ? '1 incidencia con respuesta'
            : `${props.summary.times.first_response_count} incidencias con respuesta`,
    },
    {
        label: 'Resolución por el asistente',
        value: formatMinutes(props.summary.times.resolution_ai_minutes),
        hint: 'Tiempo promedio hasta resolverse',
    },
    {
        label: 'Resolución por el personal',
        value: formatMinutes(props.summary.times.resolution_staff_minutes),
        hint: 'Tiempo promedio hasta cerrarse',
    },
]);
</script>

<template>
    <div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div v-for="card in cards" :key="card.label" class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500">{{ card.label }}</p>
                    <component :is="card.icon" class="h-4 w-4 text-slate-400" />
                </div>
                <p class="mt-2 text-2xl font-semibold text-slate-800">{{ card.value }}</p>
                <p class="mt-0.5 text-xs text-slate-400">{{ card.hint }}</p>
            </div>
        </div>

        <h2 class="mt-6 mb-3 flex items-center gap-2 text-sm font-semibold text-slate-700">
            <Clock class="h-4 w-4 text-slate-400" />
            Tiempos de atención
        </h2>

        <div class="grid gap-4 sm:grid-cols-3">
            <div v-for="item in times" :key="item.label" class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium text-slate-500">{{ item.label }}</p>
                <p class="mt-2 text-xl font-semibold text-slate-800">{{ item.value }}</p>
                <p class="mt-0.5 text-xs text-slate-400">{{ item.hint }}</p>
            </div>
        </div>
    </div>
</template>
