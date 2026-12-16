<script setup lang="ts">
import { Eye, Inbox } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import IncidentStatusBadge from './IncidentStatusBadge.vue';
import type { Incident } from '../types/incident';

defineProps<{
    incidents: Incident[];
}>();

const emit = defineEmits<{
    view: [Incident];
}>();

const resolvedLabel: Record<string, string> = {
    ai: 'Asistente',
    staff: 'Personal',
};

const formatDate = (value: string) =>
    new Date(value).toLocaleString('es-PE', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
</script>

<template>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full">

            <thead>
                <tr class="border-b border-slate-100 bg-slate-50/80">
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Código
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Solicitud
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Área
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Estado
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Resuelta por
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Responsable
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Fecha
                    </th>
                    <th class="px-6 py-4 text-center text-xs font-medium uppercase tracking-widest text-slate-400">
                        Ver
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                <tr v-for="incident in incidents" :key="incident.id"
                    class="group cursor-pointer border-l-2 border-l-transparent transition-all duration-200 hover:border-l-slate-300 hover:bg-slate-50/60"
                    @click="emit('view', incident)">

                    <td class="px-6 py-4">
                        <span class="whitespace-nowrap font-mono text-xs text-slate-500">{{ incident.code }}</span>
                    </td>

                    <td class="max-w-sm px-6 py-4">
                        <p class="text-sm font-medium text-slate-700">{{ incident.subject }}</p>
                        <p class="mt-0.5 line-clamp-1 text-xs text-slate-400">
                            {{ incident.requester?.name ?? (incident.has_account ? 'Con cuenta' : 'Anónimo') }}
                        </p>
                    </td>

                    <td class="px-6 py-4">
                        <span class="whitespace-nowrap rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                            {{ incident.area?.name ?? '-' }}
                        </span>
                    </td>

                    <td class="px-6 py-4">
                        <IncidentStatusBadge :status="incident.status" />
                    </td>

                    <td class="px-6 py-4 text-sm text-slate-500">
                        {{ incident.resolved_by ? resolvedLabel[incident.resolved_by] : '-' }}
                    </td>

                    <td class="px-6 py-4 text-sm text-slate-500">
                        {{ incident.assignee?.name ?? 'Sin asignar' }}
                    </td>

                    <td class="px-6 py-4 text-xs text-slate-400">
                        {{ formatDate(incident.created_at) }}
                    </td>

                    <td class="px-6 py-4 text-center">
                        <Button variant="ghost" size="icon"
                            class="h-8 w-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            @click.stop="emit('view', incident)">
                            <Eye class="h-3.5 w-3.5" />
                        </Button>
                    </td>
                </tr>

                <tr v-if="incidents.length === 0">
                    <td colspan="8" class="py-20 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-50 ring-1 ring-slate-100">
                                <Inbox class="h-5 w-5 text-slate-300" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-slate-500">
                                    Sin incidencias
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    No hay solicitudes que coincidan con los filtros.
                                </p>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>

        </table>
    </div>
</template>
