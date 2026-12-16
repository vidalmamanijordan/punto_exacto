<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { ClipboardList, Save, X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
} from 'reka-ui';
import { Button } from '@/components/ui/button';
import IncidentTypeForm from './IncidentTypeForm.vue';
import { incidentTypeService } from '../services/incident-type.service';
import type {
    AreaOption,
    GuideOption,
    IncidentType,
    IncidentTypeFormData,
} from '../types/incident-type';

const props = defineProps<{
    open: boolean;
    type: IncidentType | null;
    areas: AreaOption[];
    guides: GuideOption[];
}>();

const emit = defineEmits<{
    close: [];
    saved: [];
}>();

const isEditing = computed(
    () => !!props.type
);

const form = reactive<IncidentTypeFormData>({
    area_id: null,
    guide_id: null,
    name: '',
    description: '',
    handling_mode: 'staff_only',
    audience: 'all',
    requires_identity: true,
    requires_photo: false,
    trigger_phrases: [],
    confirmation_message: '',
    is_active: true,
});

const errors = reactive<Record<string, string>>({});

const loading = ref(false);

const clearErrors = () => {
    Object.keys(errors).forEach((key) => delete errors[key]);
};

const resetForm = () => {
    form.area_id = props.areas.length === 1 ? props.areas[0].id : null;
    form.guide_id = null;
    form.name = '';
    form.description = '';
    form.handling_mode = 'staff_only';
    form.audience = 'all';
    form.requires_identity = true;
    form.requires_photo = false;
    form.trigger_phrases = [];
    form.confirmation_message = '';
    form.is_active = true;
    clearErrors();
};

const fillForm = (type: IncidentType) => {
    form.area_id = type.area_id;
    form.guide_id = type.guide_id;
    form.name = type.name;
    form.description = type.description ?? '';
    form.handling_mode = type.handling_mode;
    form.audience = type.audience;
    form.requires_identity = type.requires_identity;
    form.requires_photo = type.requires_photo;
    form.trigger_phrases = [...(type.trigger_phrases ?? [])];
    form.confirmation_message = type.confirmation_message ?? '';
    form.is_active = type.is_active;
    clearErrors();
};

const handleClose = () => {
    if (loading.value) {
        return;
    }
    emit('close');
};

watch(
    () => [props.open, props.type?.id] as const,
    ([open]) => {
        if (!open) {
            return;
        }

        if (props.type) {
            fillForm(props.type);
        } else {
            resetForm();
        }
    },
    { immediate: true }
);

const saveType = async () => {
    try {
        loading.value = true;
        clearErrors();

        if (isEditing.value && props.type) {
            await incidentTypeService.update(
                props.type.id,
                form
            );
            toast.success(
                'Tipo actualizado',
                {
                    description:
                        `"${form.name}" fue actualizado exitosamente.`,
                }
            );
        } else {
            await incidentTypeService.create(
                form
            );
            toast.success(
                'Tipo creado',
                {
                    description:
                        `"${form.name}" fue registrado exitosamente.`,
                }
            );
        }

        emit('saved');
        emit('close');
    } catch (error: any) {
        if (error.response?.status === 422) {
            const validationErrors: Record<string, string[]> =
                error.response.data.errors ?? {};

            Object.entries(validationErrors).forEach(
                ([key, messages]) => {
                    errors[key] = messages[0];
                }
            );

            toast.error(
                'Formulario inválido',
                {
                    description:
                        'Revisa los campos marcados y corrígelos antes de continuar.',
                }
            );
            return;
        }

        if (error.response?.status === 403) {
            toast.error(
                'Sin acceso',
                {
                    description:
                        error.response.data?.message ?? 'No tienes acceso a esta área.',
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
                class="bg-background data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 fixed top-[50%] left-[50%] z-50 flex max-h-[90vh] w-full max-w-[calc(100%-2rem)] translate-x-[-50%] translate-y-[-50%] flex-col rounded-xl border bg-white shadow-xl duration-200 sm:max-w-2xl">

                <!-- Header -->
                <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100">
                            <ClipboardList class="h-4 w-4 text-slate-600" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-800">
                                {{ isEditing ? 'Editar tipo de incidencia' : 'Nuevo tipo de incidencia' }}
                            </h2>
                            <p class="text-xs text-slate-400">
                                Define qué solicitud atiende tu oficina y cómo se resuelve.
                            </p>
                        </div>
                    </div>

                    <DialogClose v-if="!loading"
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600">
                        <X class="h-4 w-4" />
                        <span class="sr-only">Cerrar</span>
                    </DialogClose>
                </div>

                <!-- Contenido con scroll -->
                <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                    <IncidentTypeForm :form="form" :errors="errors" :areas="areas" :guides="guides" />
                </div>

                <!-- Footer -->
                <div class="flex shrink-0 items-center justify-between border-t border-slate-100 px-6 py-4">
                    <Button variant="ghost" :disabled="loading" class="text-slate-500" @click="handleClose">
                        Cancelar
                    </Button>

                    <Button :disabled="loading" class="gap-1.5 bg-slate-900 text-white hover:bg-slate-700"
                        @click="saveType">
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
