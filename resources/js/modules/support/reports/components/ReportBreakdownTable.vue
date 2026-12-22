<script setup lang="ts">
import type { BreakdownRow } from '../types/report';

defineProps<{
    title: string;
    label: string;
    rows: BreakdownRow[];
}>();
</script>

<template>
    <div>
        <h2 class="mb-3 text-sm font-semibold text-slate-700">{{ title }}</h2>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-medium">{{ label }}</th>
                        <th class="px-4 py-2.5 text-right font-medium">Total</th>
                        <th class="px-4 py-2.5 text-right font-medium">Por asistente</th>
                        <th class="px-4 py-2.5 text-right font-medium">Por personal</th>
                        <th class="px-4 py-2.5 text-right font-medium">Sin confirmar</th>
                        <th class="px-4 py-2.5 text-right font-medium">Pendientes</th>
                        <th class="px-4 py-2.5 text-right font-medium">Tasa IA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-if="rows.length === 0">
                        <td colspan="7" class="px-4 py-4 text-center text-slate-400">
                            Sin datos para el período seleccionado.
                        </td>
                    </tr>
                    <tr v-for="row in rows" :key="row.id" class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 font-medium text-slate-700">{{ row.name }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ row.total }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ row.by_ai }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ row.by_staff }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ row.unconfirmed }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ row.pending }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ row.ai_rate }}%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
