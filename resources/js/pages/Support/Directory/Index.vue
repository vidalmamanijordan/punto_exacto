<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, FileSpreadsheet, Search } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import DirectoryTable from '@/modules/support/directory/components/DirectoryTable.vue';
import ImportModal from '@/modules/support/directory/components/ImportModal.vue';
import ImportHistory from '@/modules/support/directory/components/ImportHistory.vue';
import { directoryService } from '@/modules/support/directory/services/directory.service';
import type {
    DirectoryImport,
    DirectoryPerson,
    PaginationMeta,
} from '@/modules/support/directory/types/directory';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Directorio',
                href: '/support/directory',
            },
        ],
    },
});

const people = ref<DirectoryPerson[]>([]);
const meta = ref<PaginationMeta | null>(null);
const imports = ref<DirectoryImport[]>([]);

const search = ref('');
const page = ref(1);
const loading = ref(false);

const loadPeople = async () => {
    try {
        loading.value = true;

        const response = await directoryService.getAll({
            q: search.value.trim() || undefined,
            page: page.value,
        });

        people.value = response.data;
        meta.value = response.meta;
    } catch (error) {
        console.error(error);
    } finally {
        loading.value = false;
    }
};

const loadImports = async () => {
    try {
        const response = await directoryService.getImports();
        imports.value = response.data;
    } catch (error) {
        console.error(error);
    }
};

// Búsqueda con espera de 350 ms después de dejar de escribir
let searchTimer: ReturnType<typeof setTimeout> | null = null;

watch(search, () => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    searchTimer = setTimeout(() => {
        page.value = 1;
        loadPeople();
    }, 350);
});

const goToPage = (target: number) => {
    if (!meta.value || target < 1 || target > meta.value.last_page) {
        return;
    }

    page.value = target;
    loadPeople();
};

// Importar
const showImportModal = ref(false);

const onImported = async () => {
    page.value = 1;
    await Promise.all([loadPeople(), loadImports()]);
};

onMounted(() => {
    loadPeople();
    loadImports();
});
</script>

<template>

    <Head title="Directorio" />

    <div class="p-6">

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-slate-800">
                    Directorio
                </h1>

                <p class="mt-0.5 text-sm text-slate-400">
                    Estudiantes y docentes que el asistente puede reconocer por su código.
                </p>
            </div>

            <Button size="sm" class="gap-2" @click="showImportModal = true">
                <FileSpreadsheet class="h-4 w-4" />

                Importar Excel
            </Button>
        </div>

        <div class="mb-4 flex items-center justify-between gap-4">
            <div class="relative w-full max-w-sm">
                <Search class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <Input v-model="search" class="pl-9" placeholder="Buscar por nombre, código o correo..." />
            </div>

            <p v-if="meta" class="text-xs text-slate-400">
                {{ meta.total }} {{ meta.total === 1 ? 'persona' : 'personas' }}
            </p>
        </div>

        <DirectoryTable :people="people" :loading="loading" />

        <div v-if="meta && meta.last_page > 1" class="mt-4 flex items-center justify-between">
            <p class="text-xs text-slate-400">
                Página {{ meta.current_page }} de {{ meta.last_page }}
            </p>

            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" class="gap-1" :disabled="meta.current_page <= 1"
                    @click="goToPage(meta.current_page - 1)">
                    <ChevronLeft class="h-4 w-4" />
                    Anterior
                </Button>

                <Button variant="outline" size="sm" class="gap-1" :disabled="meta.current_page >= meta.last_page"
                    @click="goToPage(meta.current_page + 1)">
                    Siguiente
                    <ChevronRight class="h-4 w-4" />
                </Button>
            </div>
        </div>

        <ImportHistory :imports="imports" />

        <ImportModal :open="showImportModal" @close="showImportModal = false" @imported="onImported" />
    </div>
</template>
