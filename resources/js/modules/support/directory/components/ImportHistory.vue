<script setup lang="ts">
import type { DirectoryImport } from '../types/directory';

defineProps<{
    imports: DirectoryImport[];
}>();

const formatDateTime = (value: string | null) => {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleString('es-PE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const statusLabel: Record<string, string> = {
    completed: 'Completada',
    failed: 'Fallida',
    processing: 'En proceso',
};

const statusClass: Record<string, string> = {
    completed: 'bg-emerald-50 text-emerald-600 ring-emerald-100',
    failed: 'bg-red-50 text-red-600 ring-red-100',
    processing: 'bg-amber-50 text-amber-600 ring-amber-100',
};
</script>

<template>
    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-4">
            <h2 class="text-sm font-semibold text-slate-800">Historial de importaciones</h2>
            <p class="text-xs text-slate-400">Las últimas cargas del directorio.</p>
        </div>

        <table class="min-w-full">
            <thead>
                <tr class="border-b border-slate-100 bg-slate-50/80">
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-widest text-slate-400">Fecha</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-widest text-slate-400">Archivo</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-widest text-slate-400">Estado</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-widest text-slate-400">Resultado</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-widest text-slate-400">Por</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                <tr v-for="item in imports" :key="item.id">
                    <td class="px-6 py-3 text-sm text-slate-500">{{ formatDateTime(item.started_at) }}</td>
                    <td class="max-w-xs px-6 py-3">
                        <span class="line-clamp-1 text-sm text-slate-600">{{ item.file_name }}</span>
                    </td>
                    <td class="px-6 py-3">
                        <span class="rounded-full px-3 py-1 text-xs font-medium ring-1"
                            :class="statusClass[item.status]">
                            {{ statusLabel[item.status] }}
                        </span>
                    </td>
                    <td class="px-6 py-3 text-xs text-slate-500">
                        {{ item.created_count }} nuevos · {{ item.updated_count }} actualizados ·
                        {{ item.error_count }} con error
                    </td>
                    <td class="px-6 py-3 text-sm text-slate-500">{{ item.importer_name ?? '-' }}</td>
                </tr>

                <tr v-if="imports.length === 0">
                    <td colspan="5" class="py-10 text-center text-sm text-slate-400">
                        Aún no hay importaciones.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
