<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { reportService } from '../services/report.service';
import type { UnansweredGroup, UnansweredStatus } from '../types/report';

const props = defineProps<{
    from: string;
    to: string;
}>();

const selectClass = 'border-input h-9 rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const status = ref<UnansweredStatus>('pending');
const rows = ref<UnansweredGroup[]>([]);
const loading = ref(false);
const busy = ref<string | null>(null);

const emptyText: Record<UnansweredStatus, string> = {
    pending: 'No hay preguntas pendientes en este periodo.',
    handled: 'Aún no hay preguntas marcadas como atendidas.',
    ignored: 'Aún no hay preguntas descartadas.',
};

const load = async () => {
    try {
        loading.value = true;

        const response = await reportService.unanswered(
            { from: props.from, to: props.to },
            status.value
        );
        rows.value = response.data;
    } catch (error) {
        console.error(error);
        toast.error('No se pudieron cargar las preguntas sin respuesta.');
    } finally {
        loading.value = false;
    }
};

const change = async (row: UnansweredGroup, newStatus: UnansweredStatus) => {
    try {
        busy.value = row.normalized;

        await reportService.setUnansweredStatus(row.normalized, newStatus);

        toast.success('Pregunta actualizada.');
        await load();
    } catch (error) {
        console.error(error);
        toast.error('No se pudo actualizar la pregunta.');
    } finally {
        busy.value = null;
    }
};

// Fecha en hora de Bogotá
const formatDate = (iso: string): string =>
    new Date(iso).toLocaleString('es-PE', {
        timeZone: 'America/Bogota',
        dateStyle: 'short',
        timeStyle: 'short',
    });

watch(() => [props.from, props.to, status.value], load);

onMounted(load);
</script>

<template>
    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-700">Preguntas sin respuesta</h3>
                <p class="text-xs text-slate-400">
                    Lo que los usuarios preguntaron y el asistente no pudo resolver. Sirve para decidir qué guías crear.
                </p>
            </div>

            <select v-model="status" :class="selectClass">
                <option value="pending">Pendientes</option>
                <option value="handled">Atendidas</option>
                <option value="ignored">Descartadas</option>
            </select>
        </div>

        <p v-if="!loading && rows.length === 0" class="px-4 py-6 text-center text-sm text-slate-400">
            {{ emptyText[status] }}
        </p>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400">
                        <th class="px-4 py-2 font-medium">Pregunta</th>
                        <th class="px-3 py-2 text-right font-medium">Veces</th>
                        <th class="px-3 py-2 text-right font-medium">Personas</th>
                        <th class="px-3 py-2 font-medium">Última vez</th>
                        <th class="px-4 py-2 text-right font-medium">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    <tr v-for="row in rows" :key="row.normalized" class="border-t border-slate-100">
                        <td class="px-4 py-2.5 text-slate-700">{{ row.sample }}</td>
                        <td class="px-3 py-2.5 text-right font-medium text-slate-800">{{ row.total }}</td>
                        <td class="px-3 py-2.5 text-right text-slate-600">{{ row.people }}</td>
                        <td class="px-3 py-2.5 text-slate-500">{{ formatDate(row.last_at) }}</td>
                        <td class="px-4 py-2.5">
                            <div class="flex justify-end gap-2">
                                <template v-if="status === 'pending'">
                                    <Button variant="outline" size="sm" :disabled="busy === row.normalized"
                                        @click="change(row, 'handled')">
                                        Atendida
                                    </Button>
                                    <Button variant="ghost" size="sm" :disabled="busy === row.normalized"
                                        @click="change(row, 'ignored')">
                                        Descartar
                                    </Button>
                                </template>

                                <Button v-else variant="outline" size="sm" :disabled="busy === row.normalized"
                                    @click="change(row, 'pending')">
                                    Restaurar
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
