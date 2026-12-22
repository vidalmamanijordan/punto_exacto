<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Search } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import IncidentTable from '@/modules/support/incidents/components/IncidentTable.vue';
import IncidentDetailModal from '@/modules/support/incidents/components/IncidentDetailModal.vue';
import { incidentService } from '@/modules/support/incidents/services/incident.service';
import type {
    Incident,
    IncidentFilters,
    PageMeta,
} from '@/modules/support/incidents/types/incident';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Bandeja de incidencias',
                href: '/support/incidents',
            },
        ],
    },
});

const selectClass = 'border-input h-9 rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const incidents = ref<Incident[]>([]);
const meta = ref<PageMeta | null>(null);
const page = ref(1);
const loading = ref(false);

const filters = reactive<IncidentFilters>({
    q: '',
    status: '',
    resolved_by: '',
    mine: false,
});

const loadIncidents = async () => {
    try {
        loading.value = true;

        const response = await incidentService.getAll(filters, page.value);
        incidents.value = response.data;
        meta.value = response.meta;
    } catch (error) {
        console.error(error);
    } finally {
        loading.value = false;
    }
};

// Búsqueda con pequeña espera para no consultar en cada tecla
let timer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => filters.q,
    () => {
        if (timer) {
            clearTimeout(timer);
        }

        timer = setTimeout(() => {
            page.value = 1;
            loadIncidents();
        }, 400);
    }
);

watch(
    () => [filters.status, filters.resolved_by, filters.mine],
    () => {
        page.value = 1;
        loadIncidents();
    }
);

const goTo = (target: number) => {
    page.value = target;
    loadIncidents();
};

// Detalle
const showDetail = ref(false);
const selectedId = ref<number | null>(null);

const openDetail = (incident: Incident) => {
    selectedId.value = incident.id;
    showDetail.value = true;
};

onMounted(() => {
    loadIncidents();
});
</script>

<template>

    <Head title="Bandeja de incidencias" />

    <div class="p-6">

        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-slate-800">
                Bandeja de incidencias
            </h1>

            <p class="mt-0.5 text-sm text-slate-400">
                Solicitudes de soporte de las áreas que gestionas.
            </p>
        </div>

        <!-- Filtros -->
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <div class="relative w-full max-w-xs">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <Input v-model="filters.q" placeholder="Buscar por código o asunto" class="pl-9" />
            </div>

            <select v-model="filters.status" :class="selectClass">
                <option value="">Todos los estados</option>
                <option value="open">Abiertas</option>
                <option value="awaiting_user">Esperando confirmación</option>
                <option value="in_progress">En curso</option>
                <option value="resolved">Resueltas</option>
                <option value="closed">Cerradas</option>
                <option value="unconfirmed">Sin confirmar</option>
            </select>

            <select v-model="filters.resolved_by" :class="selectClass">
                <option value="">Quién la resolvió</option>
                <option value="ai">Asistente</option>
                <option value="staff">Personal</option>
            </select>

            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                <input v-model="filters.mine" type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
                Solo mías
            </label>
        </div>

        <IncidentTable :incidents="incidents" @view="openDetail" />

        <!-- Paginación -->
        <div v-if="meta && meta.last_page > 1" class="mt-4 flex items-center justify-between">
            <p class="text-xs text-slate-400">
                Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} incidencias
            </p>

            <div class="flex gap-2">
                <Button variant="outline" size="sm" :disabled="meta.current_page <= 1 || loading"
                    @click="goTo(meta.current_page - 1)">
                    <ChevronLeft class="h-4 w-4" />
                    Anterior
                </Button>
                <Button variant="outline" size="sm" :disabled="meta.current_page >= meta.last_page || loading"
                    @click="goTo(meta.current_page + 1)">
                    Siguiente
                    <ChevronRight class="h-4 w-4" />
                </Button>
            </div>
        </div>

        <IncidentDetailModal :open="showDetail" :incident-id="selectedId" @close="showDetail = false"
            @changed="loadIncidents" />
    </div>
</template>
