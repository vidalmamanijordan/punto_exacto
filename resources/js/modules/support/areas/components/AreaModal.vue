<script setup lang="ts">
import { reactive, ref, watch, computed } from 'vue';
import { toast } from 'vue-sonner';
import { Building2, Save, X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
} from 'reka-ui';
import { Button } from '@/components/ui/button';
import AreaForm from './AreaForm.vue';
import { areaService } from '../services/area.service';
import type { Area, AreaFormData } from '../types/area';

const props = defineProps<{
    open: boolean;
    area: Area | null;
}>();

const emit = defineEmits<{
    close: [];
    saved: [];
}>();

const isEditing = computed(
    () => !!props.area
);

const form = reactive<AreaFormData>({
    name: '',
    code: '',
    description: '',
    is_active: true,
});

const errors = reactive({
    name: '',
    code: '',
    description: '',
});

const loading = ref(false);

const resetForm = () => {
    form.name = '';
    form.code = '';
    form.description = '';
    form.is_active = true;
    errors.name = '';
    errors.code = '';
    errors.description = '';
};

const handleClose = () => {
    if (loading.value) {
        return;
    }
    emit('close');
};

watch(
    () => props.area,
    (area) => {
        if (area) {
            form.name = area.name;
            form.code = area.code;
            form.description = area.description ?? '';
            form.is_active = area.is_active;
        } else {
            resetForm();
        }
    },
    { immediate: true }
);

const saveArea = async () => {
    try {
        loading.value = true;
        errors.name = '';
        errors.code = '';
        errors.description = '';

        if (isEditing.value && props.area) {
            await areaService.update(
                props.area.id,
                form
            );
            toast.success(
                'Área actualizada',
                {
                    description:
                        `"${form.name}" fue actualizada exitosamente.`,
                }
            );
        } else {
            await areaService.create(
                form
            );
            toast.success(
                'Área creada',
                {
                    description:
                        `"${form.name}" fue registrada exitosamente.`,
                }
            );
        }
        resetForm();
        emit('saved');
        emit('close');
    } catch (error: any) {
        if (error.response?.status === 422) {
            const validationErrors =
                error.response.data.errors;
            errors.name =
                validationErrors.name?.[0] ?? '';
            errors.code =
                validationErrors.code?.[0] ?? '';
            errors.description =
                validationErrors.description?.[0] ?? '';
            toast.error(
                'Formulario inválido',
                {
                    description:
                        'Revisa los campos marcados y corrígelos antes de continuar.',
                }
            );
            return;
        }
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
                            <Building2 class="h-4 w-4 text-slate-600" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-800">
                                {{ isEditing ? 'Editar área' : 'Nueva área' }}
                            </h2>
                            <p class="text-xs text-slate-400">
                                {{ isEditing ? 'Modifica la información de la oficina' : 'Completa la información de la oficina' }}
                            </p>
                        </div>
                    </div>

                    <DialogClose v-if="!loading"
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600">
                        <X class="h-4 w-4" />
                        <span class="sr-only">Cerrar</span>
                    </DialogClose>
                </div>

                <!-- Form content -->
                <div class="px-6 py-5">
                    <AreaForm :form="form" :errors="errors" />
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between border-t border-slate-100 px-6 py-4">
                    <Button variant="ghost" :disabled="loading" class="text-slate-500" @click="handleClose">
                        Cancelar
                    </Button>

                    <Button :disabled="loading" class="gap-1.5 bg-slate-900 text-white hover:bg-slate-700"
                        @click="saveArea">
                        <span v-if="loading"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                        <Save v-else class="h-4 w-4" />
                        {{ loading ? 'Guardando...' : isEditing ? 'Actualizar' : 'Guardar' }}
                    </Button>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
