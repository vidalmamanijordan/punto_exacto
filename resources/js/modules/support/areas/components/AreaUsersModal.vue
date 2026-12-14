<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Save, Users, X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
} from 'reka-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { areaService } from '../services/area.service';
import type { Area, AreaUser, StaffOption } from '../types/area';

const props = defineProps<{
    open: boolean;
    area: Area | null;
    staff: StaffOption[];
}>();

const emit = defineEmits<{
    close: [];
    saved: [];
}>();

const selected = ref<number[]>([]);
const search = ref('');
const loading = ref(false);
const loadingUsers = ref(false);

const filteredStaff = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.staff;
    }

    return props.staff.filter(
        (user) =>
            user.name.toLowerCase().includes(term) ||
            user.email.toLowerCase().includes(term)
    );
});

const handleClose = () => {
    if (loading.value) {
        return;
    }
    emit('close');
};

watch(
    () => [props.open, props.area?.id] as const,
    async ([open, id]) => {
        if (!open || !id) {
            return;
        }

        search.value = '';

        try {
            loadingUsers.value = true;
            const response = await areaService.getOne(id);
            selected.value = (response.data.users ?? []).map(
                (user: AreaUser) => user.id
            );
        } catch (error) {
            console.error(error);
            toast.error(
                'No se pudo cargar el personal',
                {
                    description: 'Inténtalo nuevamente.',
                }
            );
        } finally {
            loadingUsers.value = false;
        }
    },
    { immediate: true }
);

const saveUsers = async () => {
    if (!props.area) {
        return;
    }

    try {
        loading.value = true;

        await areaService.syncUsers(
            props.area.id,
            selected.value
        );

        toast.success(
            'Personal actualizado',
            {
                description:
                    `El personal de "${props.area.name}" fue actualizado.`,
            }
        );

        emit('saved');
        emit('close');
    } catch (error) {
        console.error(error);
        toast.error(
            'No se pudo guardar',
            {
                description:
                    'Ocurrió un error inesperado. Inténtalo nuevamente.',
            }
        );
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <DialogRoot :open="open" @update:open="(val) => !val && handleClose()">
        <DialogPortal>
            <DialogOverlay
                class="data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 fixed inset-0 z-50 bg-black/30 backdrop-blur-sm duration-200" />
            <DialogContent
                class="bg-background data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 fixed top-[50%] left-[50%] z-50 w-full max-w-[calc(100%-2rem)] translate-x-[-50%] translate-y-[-50%] rounded-xl border bg-white shadow-xl duration-200 sm:max-w-xl">

                <!-- Header -->
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100">
                            <Users class="h-4 w-4 text-slate-600" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-800">
                                Personal de {{ area?.name }}
                            </h2>
                            <p class="text-xs text-slate-400">
                                Marca a las personas que atienden esta oficina
                            </p>
                        </div>
                    </div>

                    <DialogClose v-if="!loading"
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600">
                        <X class="h-4 w-4" />
                        <span class="sr-only">Cerrar</span>
                    </DialogClose>
                </div>

                <!-- Content -->
                <div class="space-y-3 px-6 py-5">
                    <Input v-model="search" placeholder="Buscar por nombre o correo..." />

                    <div v-if="loadingUsers" class="py-8 text-center text-sm text-slate-400">
                        Cargando personal...
                    </div>

                    <div v-else class="max-h-72 space-y-1 overflow-y-auto pr-1">
                        <label v-for="user in filteredStaff" :key="user.id"
                            class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-100 px-4 py-2.5 transition-colors hover:bg-slate-50">
                            <input v-model="selected" type="checkbox" :value="user.id"
                                class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-700">{{ user.name }}</p>
                                <p class="truncate text-xs text-slate-400">{{ user.email }}</p>
                            </div>
                        </label>

                        <p v-if="filteredStaff.length === 0" class="py-8 text-center text-sm text-slate-400">
                            No se encontraron usuarios.
                        </p>
                    </div>

                    <p class="text-xs text-slate-400">
                        {{ selected.length }} seleccionado(s)
                    </p>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between border-t border-slate-100 px-6 py-4">
                    <Button variant="ghost" :disabled="loading" class="text-slate-500" @click="handleClose">
                        Cancelar
                    </Button>

                    <Button :disabled="loading || loadingUsers"
                        class="gap-1.5 bg-slate-900 text-white hover:bg-slate-700" @click="saveUsers">
                        <span v-if="loading"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                        <Save v-else class="h-4 w-4" />
                        {{ loading ? 'Guardando...' : 'Guardar' }}
                    </Button>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
