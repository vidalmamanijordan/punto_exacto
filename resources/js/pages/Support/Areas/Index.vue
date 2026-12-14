<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import AreaTable from '@/modules/support/areas/components/AreaTable.vue';
import AreaModal from '@/modules/support/areas/components/AreaModal.vue';
import AreaUsersModal from '@/modules/support/areas/components/AreaUsersModal.vue';
import { areaService } from '@/modules/support/areas/services/area.service';
import type { Area, StaffOption } from '@/modules/support/areas/types/area';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Áreas',
                href: '/support/areas',
            },
        ],
    },
});

const areas = ref<Area[]>([]);
const staff = ref<StaffOption[]>([]);

const loadAreas = async () => {
    try {
        const response = await areaService.getAll();
        areas.value = response.data;
    } catch (error) {
        console.error(error);
    }
};

const loadStaff = async () => {
    try {
        const response = await areaService.getStaff();
        staff.value = response.data;
    } catch (error) {
        console.error(error);
    }
};

const loadData = async () => {
    await Promise.all([
        loadAreas(),
        loadStaff(),
    ]);
};

// Crear / editar
const showModal = ref(false);
const selectedArea = ref<Area | null>(null);

const openCreate = () => {
    selectedArea.value = null;
    showModal.value = true;
};

const openEdit = (area: Area) => {
    selectedArea.value = area;
    showModal.value = true;
};

// Personal del área
const showUsersModal = ref(false);
const usersArea = ref<Area | null>(null);

const openUsers = (area: Area) => {
    usersArea.value = area;
    showUsersModal.value = true;
};

// Eliminar
const showDeleteDialog = ref(false);
const areaToDelete = ref<Area | null>(null);
const deleteLoading = ref(false);

const openDelete = (area: Area) => {
    areaToDelete.value = area;
    showDeleteDialog.value = true;
};

const deleteArea = async () => {
    if (!areaToDelete.value) {
        return;
    }

    try {
        deleteLoading.value = true;

        await areaService.delete(
            areaToDelete.value.id
        );

        toast.success(
            'Área eliminada',
            {
                description:
                    `"${areaToDelete.value.name}" fue eliminada correctamente.`,
            }
        );

        showDeleteDialog.value = false;
        areaToDelete.value = null;

        await loadAreas();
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

    <Head title="Áreas" />

    <div class="p-6">

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-slate-800">
                    Gestión de Áreas
                </h1>

                <p class="mt-0.5 text-sm text-slate-400">
                    Administra las oficinas que atienden solicitudes y su personal.
                </p>
            </div>

            <Button size="sm" class="gap-2" @click="openCreate">
                <Plus class="h-4 w-4" />

                Nueva Área
            </Button>
        </div>

        <AreaTable :areas="areas" @edit="openEdit" @delete="openDelete" @users="openUsers" />

        <AreaModal :open="showModal" :area="selectedArea" @close="showModal = false" @saved="loadAreas" />

        <AreaUsersModal :open="showUsersModal" :area="usersArea" :staff="staff" @close="showUsersModal = false"
            @saved="loadAreas" />

        <ConfirmDialog :open="showDeleteDialog" title="Eliminar área"
            :message="`¿Deseas eliminar el área '${areaToDelete?.name}'?`" :loading="deleteLoading"
            variant="destructive" confirm-label="Eliminar" :confirmation-text="areaToDelete?.name"
            @close="showDeleteDialog = false" @confirm="deleteArea" />
    </div>
</template>
