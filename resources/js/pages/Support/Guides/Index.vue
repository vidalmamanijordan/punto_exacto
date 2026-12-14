<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import GuideTable from '@/modules/support/guides/components/GuideTable.vue';
import GuideModal from '@/modules/support/guides/components/GuideModal.vue';
import { guideService } from '@/modules/support/guides/services/guide.service';
import type { AreaOption, Guide } from '@/modules/support/guides/types/guide';
import GuideTester from '@/modules/support/guides/components/GuideTester.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Guías',
                href: '/support/guides',
            },
        ],
    },
});

const guides = ref<Guide[]>([]);
const areas = ref<AreaOption[]>([]);

const loadGuides = async () => {
    try {
        const response = await guideService.getAll();
        guides.value = response.data;
    } catch (error) {
        console.error(error);
    }
};

const loadAreas = async () => {
    try {
        const response = await guideService.getAreas();
        areas.value = response.data;
    } catch (error) {
        console.error(error);
    }
};

const loadData = async () => {
    await Promise.all([
        loadGuides(),
        loadAreas(),
    ]);
};

// Crear / editar
const showModal = ref(false);
const selectedGuide = ref<Guide | null>(null);

const openCreate = () => {
    selectedGuide.value = null;
    showModal.value = true;
};

const openEdit = (guide: Guide) => {
    selectedGuide.value = guide;
    showModal.value = true;
};

// Eliminar
const showDeleteDialog = ref(false);
const guideToDelete = ref<Guide | null>(null);
const deleteLoading = ref(false);

const openDelete = (guide: Guide) => {
    guideToDelete.value = guide;
    showDeleteDialog.value = true;
};

const deleteGuide = async () => {
    if (!guideToDelete.value) {
        return;
    }

    try {
        deleteLoading.value = true;

        await guideService.delete(
            guideToDelete.value.id
        );

        toast.success(
            'Guía eliminada',
            {
                description:
                    `"${guideToDelete.value.title}" fue eliminada correctamente.`,
            }
        );

        showDeleteDialog.value = false;
        guideToDelete.value = null;

        await loadGuides();
    } catch (error) {
        console.error(error);

        toast.error(
            'No se pudo eliminar',
            {
                description:
                    'Ocurrió un error inesperado.',
            }
        );
    } finally {
        deleteLoading.value = false;
    }
};

onMounted(() => {
    loadData();
});
</script>

<template>

    <Head title="Guías" />

    <div class="p-6">

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-slate-800">
                    Guías de atención
                </h1>

                <p class="mt-0.5 text-sm text-slate-400">
                    Procesos y pasos que el asistente usa para responder a estudiantes y docentes.
                </p>
            </div>

            <Button size="sm" class="gap-2" @click="openCreate">
                <Plus class="h-4 w-4" />

                Nueva Guía
            </Button>
        </div>
        <GuideTester />
        <GuideTable :guides="guides" @edit="openEdit" @delete="openDelete" />

        <GuideModal :open="showModal" :guide="selectedGuide" :areas="areas" @close="showModal = false"
            @saved="loadGuides" />

        <ConfirmDialog :open="showDeleteDialog" title="Eliminar guía"
            :message="`¿Deseas eliminar la guía '${guideToDelete?.title}'?`" :loading="deleteLoading"
            variant="destructive" confirm-label="Eliminar" :confirmation-text="guideToDelete?.title"
            @close="showDeleteDialog = false" @confirm="deleteGuide" />
    </div>
</template>
