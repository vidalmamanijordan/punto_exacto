<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import IncidentTypeTable from '@/modules/support/incident-types/components/IncidentTypeTable.vue';
import IncidentTypeModal from '@/modules/support/incident-types/components/IncidentTypeModal.vue';
import { incidentTypeService } from '@/modules/support/incident-types/services/incident-type.service';
import type {
    AreaOption,
    GuideOption,
    IncidentType,
} from '@/modules/support/incident-types/types/incident-type';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tipos de incidencia',
                href: '/support/incident-types',
            },
        ],
    },
});

const types = ref<IncidentType[]>([]);
const areas = ref<AreaOption[]>([]);
const guides = ref<GuideOption[]>([]);

const loadTypes = async () => {
    try {
        const response = await incidentTypeService.getAll();
        types.value = response.data;
    } catch (error) {
        console.error(error);
    }
};

const loadOptions = async () => {
    try {
        const response = await incidentTypeService.getOptions();
        areas.value = response.data.areas;
        guides.value = response.data.guides;
    } catch (error) {
        console.error(error);
    }
};

const loadData = async () => {
    await Promise.all([
        loadTypes(),
        loadOptions(),
    ]);
};

// Crear / editar
const showModal = ref(false);
const selectedType = ref<IncidentType | null>(null);

const openCreate = () => {
    selectedType.value = null;
    showModal.value = true;
};

const openEdit = (type: IncidentType) => {
    selectedType.value = type;
    showModal.value = true;
};

// Eliminar
const showDeleteDialog = ref(false);
const typeToDelete = ref<IncidentType | null>(null);
const deleteLoading = ref(false);

const openDelete = (type: IncidentType) => {
    typeToDelete.value = type;
    showDeleteDialog.value = true;
};

const deleteType = async () => {
    if (!typeToDelete.value) {
        return;
    }

    try {
        deleteLoading.value = true;

        await incidentTypeService.delete(
            typeToDelete.value.id
        );

        toast.success(
            'Tipo eliminado',
            {
                description:
                    `"${typeToDelete.value.name}" fue eliminado correctamente.`,
            }
        );

        showDeleteDialog.value = false;
        typeToDelete.value = null;

        await loadTypes();
    } catch (error: any) {
        console.error(error);

        toast.error(
            'No se pudo eliminar',
            {
                description:
                    error.response?.data?.message ?? 'Ocurrió un error inesperado.',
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

    <Head title="Tipos de incidencia" />

    <div class="p-6">

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-slate-800">
                    Tipos de incidencia
                </h1>

                <p class="mt-0.5 text-sm text-slate-400">
                    Las solicitudes que atiende cada oficina y cómo se resuelven.
                </p>
            </div>

            <Button size="sm" class="gap-2" @click="openCreate">
                <Plus class="h-4 w-4" />

                Nuevo Tipo
            </Button>
        </div>

        <IncidentTypeTable :types="types" @edit="openEdit" @delete="openDelete" />

        <IncidentTypeModal :open="showModal" :type="selectedType" :areas="areas" :guides="guides"
            @close="showModal = false" @saved="loadTypes" />

        <ConfirmDialog :open="showDeleteDialog" title="Eliminar tipo de incidencia"
            :message="`¿Deseas eliminar el tipo '${typeToDelete?.name}'?`" :loading="deleteLoading"
            variant="destructive" confirm-label="Eliminar" :confirmation-text="typeToDelete?.name"
            @close="showDeleteDialog = false" @confirm="deleteType" />
    </div>
</template>
