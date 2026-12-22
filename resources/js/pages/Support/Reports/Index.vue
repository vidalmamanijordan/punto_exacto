<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { reportService } from '@/modules/support/reports/services/report.service';
import ReportBreakdownTable from '@/modules/support/reports/components/ReportBreakdownTable.vue';
import ReportSummaryCards from '@/modules/support/reports/components/ReportSummaryCards.vue';
import UnansweredQuestionsTable from '@/modules/support/reports/components/UnansweredQuestionsTable.vue';
import type {
    ReportBreakdown,
    ReportFilters,
    ReportSummary,
} from '@/modules/support/reports/types/report';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Reportes de soporte',
                href: '/support/reports',
            },
        ],
    },
});

const summary = ref<ReportSummary | null>(null);
const breakdown = ref<ReportBreakdown | null>(null);
const loading = ref(false);
const failed = ref(false);

const filters = reactive<ReportFilters>({
    from: '',
    to: '',
});

// Fechas en hora de Bogotá (YYYY-MM-DD)
const bogotaDate = (daysAgo = 0): string =>
    new Date(Date.now() - daysAgo * 86400000).toLocaleDateString('en-CA', {
        timeZone: 'America/Bogota',
    });

const setRange = (days: number | null) => {
    if (days === null) {
        filters.from = '';
        filters.to = '';

        return;
    }

    filters.from = bogotaDate(days);
    filters.to = bogotaDate(0);
};

const load = async () => {
    try {
        loading.value = true;
        failed.value = false;

        const [summaryResponse, breakdownResponse] = await Promise.all([
            reportService.summary(filters),
            reportService.breakdown(filters),
        ]);

        summary.value = summaryResponse.data;
        breakdown.value = breakdownResponse.data;
    } catch (error) {
        console.error(error);
        failed.value = true;
    } finally {
        loading.value = false;
    }
};

watch(() => [filters.from, filters.to], load);

onMounted(load);
</script>

<template>

    <Head title="Reportes de soporte" />

    <div class="p-6">

        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-slate-800">
                Reportes de soporte
            </h1>

            <p class="mt-0.5 text-sm text-slate-400">
                Cómo se atienden las solicitudes: asistente, personal y tiempos.
            </p>
        </div>

        <!-- Filtros de fecha -->
        <div class="mb-6 flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-xs text-slate-500">Desde</label>
                <Input v-model="filters.from" type="date" class="w-40" />
            </div>

            <div>
                <label class="mb-1 block text-xs text-slate-500">Hasta</label>
                <Input v-model="filters.to" type="date" class="w-40" />
            </div>

            <div class="flex gap-2">
                <Button variant="outline" size="sm" @click="setRange(0)">Hoy</Button>
                <Button variant="outline" size="sm" @click="setRange(6)">7 días</Button>
                <Button variant="outline" size="sm" @click="setRange(29)">30 días</Button>
                <Button variant="outline" size="sm" @click="setRange(null)">Todo</Button>
            </div>
        </div>

        <p v-if="failed" class="text-sm text-red-500">
            No se pudo cargar el reporte. Revisa tus permisos o las fechas elegidas.
        </p>

        <p v-else-if="!summary && loading" class="text-sm text-slate-400">
            Cargando…
        </p>

        <template v-else-if="summary">

            <ReportSummaryCards :summary="summary" />

            <div v-if="breakdown" class="mt-6 space-y-6">
                <ReportBreakdownTable title="Por área" label="Área" :rows="breakdown.by_area" />
                <ReportBreakdownTable title="Por tipo de incidencia" label="Tipo" :rows="breakdown.by_type" />
            </div>
        </template>
        <UnansweredQuestionsTable class="mt-6" :from="filters.from" :to="filters.to" />
    </div>
</template>

