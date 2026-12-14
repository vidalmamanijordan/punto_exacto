<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { BookOpen, Save, X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
} from 'reka-ui';
import { Button } from '@/components/ui/button';
import GuideForm from './GuideForm.vue';
import { guideService } from '../services/guide.service';
import type { AreaOption, Guide, GuideFormData } from '../types/guide';

const props = defineProps<{
    open: boolean;
    guide: Guide | null;
    areas: AreaOption[];
}>();

const emit = defineEmits<{
    close: [];
    saved: [];
}>();

const isEditing = computed(
    () => !!props.guide
);

const form = reactive<GuideFormData>({
    area_id: null,
    title: '',
    summary: '',
    audience: 'all',
    status: 'draft',
    trigger_phrases: [],
    steps: [{ title: '', content: '' }],
});

const errors = reactive<Record<string, string>>({});

const loading = ref(false);
const loadingGuide = ref(false);

const clearErrors = () => {
    Object.keys(errors).forEach((key) => delete errors[key]);
};

const resetForm = () => {
    form.area_id = props.areas.length === 1 ? props.areas[0].id : null;
    form.title = '';
    form.summary = '';
    form.audience = 'all';
    form.status = 'draft';
    form.trigger_phrases = [];
    form.steps = [{ title: '', content: '' }];
    clearErrors();
};

const fillForm = (guide: Guide) => {
    form.area_id = guide.area_id;
    form.title = guide.title;
    form.summary = guide.summary ?? '';
    form.audience = guide.audience;
    form.status = guide.status;
    form.trigger_phrases = [...(guide.trigger_phrases ?? [])];
    form.steps = (guide.steps ?? []).map((step) => ({
        title: step.title ?? '',
        content: step.content,
    }));

    if (form.steps.length === 0) {
        form.steps = [{ title: '', content: '' }];
    }
};

const handleClose = () => {
    if (loading.value) {
        return;
    }
    emit('close');
};

watch(
    () => [props.open, props.guide?.id] as const,
    async ([open, id]) => {
        if (!open) {
            return;
        }

        clearErrors();

        if (!id) {
            resetForm();
            return;
        }

        try {
            loadingGuide.value = true;
            const response = await guideService.getOne(id);
            fillForm(response.data);
        } catch (error) {
            console.error(error);
            toast.error(
                'No se pudo cargar la guía',
                {
                    description: 'Inténtalo nuevamente.',
                }
            );
            emit('close');
        } finally {
            loadingGuide.value = false;
        }
    },
    { immediate: true }
);

const saveGuide = async () => {
    try {
        loading.value = true;
        clearErrors();

        if (isEditing.value && props.guide) {
            await guideService.update(
                props.guide.id,
                form
            );
            toast.success(
                'Guía actualizada',
                {
                    description:
                        `"${form.title}" fue actualizada exitosamente.`,
                }
            );
        } else {
            await guideService.create(
                form
            );
            toast.success(
                'Guía creada',
                {
                    description:
                        `"${form.title}" fue registrada exitosamente.`,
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
                class="bg-background data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 fixed top-[50%] left-[50%] z-50 flex max-h-[90vh] w-full max-w-[calc(100%-2rem)] translate-x-[-50%] translate-y-[-50%] flex-col rounded-xl border bg-white shadow-xl duration-200 sm:max-w-3xl">

                <!-- Header -->
                <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100">
                            <BookOpen class="h-4 w-4 text-slate-600" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-800">
                                {{ isEditing ? 'Editar guía' : 'Nueva guía' }}
                            </h2>
                            <p class="text-xs text-slate-400">
                                Lo que escribas aquí es lo que el asistente responderá.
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
                    <div v-if="loadingGuide" class="py-16 text-center text-sm text-slate-400">
                        Cargando guía...
                    </div>

                    <GuideForm v-else :form="form" :errors="errors" :areas="areas" />
                </div>

                <!-- Footer -->
                <div class="flex shrink-0 items-center justify-between border-t border-slate-100 px-6 py-4">
                    <Button variant="ghost" :disabled="loading" class="text-slate-500" @click="handleClose">
                        Cancelar
                    </Button>

                    <Button :disabled="loading || loadingGuide"
                        class="gap-1.5 bg-slate-900 text-white hover:bg-slate-700" @click="saveGuide">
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
