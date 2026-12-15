<script setup lang="ts">
import { ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { FileSpreadsheet, Upload, X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
} from 'reka-ui';
import { Button } from '@/components/ui/button';
import { directoryService } from '../services/directory.service';
import type { DirectoryImport } from '../types/directory';

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    close: [];
    imported: [];
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const file = ref<File | null>(null);
const loading = ref(false);
const result = ref<DirectoryImport | null>(null);
const errorMessage = ref('');

watch(
    () => props.open,
    (open) => {
        if (open) {
            file.value = null;
            result.value = null;
            errorMessage.value = '';
        }
    }
);

const handleClose = () => {
    if (loading.value) {
        return;
    }
    emit('close');
};

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    file.value = input.files?.[0] ?? null;
    errorMessage.value = '';
};

const formatSize = (bytes: number) => {
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const startImport = async () => {
    if (!file.value) {
        errorMessage.value = 'Selecciona un archivo.';
        return;
    }

    try {
        loading.value = true;
        errorMessage.value = '';

        const response = await directoryService.importFile(file.value);
        result.value = response.data;

        if (response.success) {
            toast.success('Importación completada', { description: response.message });
        } else {
            toast.error('No se pudo importar', {
                description: response.data?.errors?.[0]?.message ?? response.message,
            });
        }

        emit('imported');
    } catch (error: any) {
        if (error.response?.status === 422) {
            errorMessage.value = error.response.data.errors?.file?.[0] ?? 'Archivo no válido.';
            return;
        }

        if (error.response?.status === 403) {
            toast.error('Sin permiso', {
                description: 'No tienes permiso para importar el directorio.',
            });
            return;
        }

        console.error(error);
        toast.error('No se pudo importar', {
            description: 'Ocurrió un error inesperado. Inténtalo nuevamente.',
        });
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
                class="bg-background data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 fixed top-[50%] left-[50%] z-50 w-full max-w-[calc(100%-2rem)] translate-x-[-50%] translate-y-[-50%] rounded-xl border bg-white shadow-xl duration-200 sm:max-w-lg">

                <!-- Header -->
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100">
                            <FileSpreadsheet class="h-4 w-4 text-slate-600" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-800">Importar estudiantes</h2>
                            <p class="text-xs text-slate-400">Carga el Excel de estudiantes matriculados.</p>
                        </div>
                    </div>

                    <DialogClose v-if="!loading"
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600">
                        <X class="h-4 w-4" />
                        <span class="sr-only">Cerrar</span>
                    </DialogClose>
                </div>

                <div class="space-y-4 px-6 py-5">

                    <!-- Selector de archivo -->
                    <div v-if="!result">
                        <input ref="fileInput" type="file" accept=".xlsx,.xls,.csv" class="hidden"
                            @change="onFileChange" />

                        <button type="button"
                            class="flex w-full flex-col items-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center transition-colors hover:border-slate-400 hover:bg-slate-50"
                            @click="fileInput?.click()">
                            <Upload class="h-5 w-5 text-slate-400" />

                            <span v-if="file" class="text-sm font-medium text-slate-700">
                                {{ file.name }}
                                <span class="font-normal text-slate-400">({{ formatSize(file.size) }})</span>
                            </span>
                            <span v-else class="text-sm text-slate-500">
                                Haz clic para elegir un archivo .xlsx o .csv
                            </span>
                        </button>

                        <p v-if="errorMessage" class="mt-2 text-xs text-destructive">{{ errorMessage }}</p>

                        <p class="mt-3 text-xs text-slate-400">
                            Si un estudiante ya existe (mismo código), se actualizan sus datos; no se duplica.
                            El archivo debe tener, como mínimo, las columnas "Código estudiante" y "Estudiante".
                        </p>
                    </div>

                    <!-- Resultado -->
                    <div v-else class="space-y-4">
                        <div class="grid grid-cols-4 gap-2 text-center">
                            <div class="rounded-lg bg-emerald-50 px-2 py-3">
                                <p class="text-lg font-semibold text-emerald-600">{{ result.created_count }}</p>
                                <p class="text-xs text-emerald-600/80">Nuevos</p>
                            </div>
                            <div class="rounded-lg bg-sky-50 px-2 py-3">
                                <p class="text-lg font-semibold text-sky-600">{{ result.updated_count }}</p>
                                <p class="text-xs text-sky-600/80">Actualizados</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-2 py-3">
                                <p class="text-lg font-semibold text-slate-600">{{ result.skipped_count }}</p>
                                <p class="text-xs text-slate-500">Omitidos</p>
                            </div>
                            <div class="rounded-lg bg-red-50 px-2 py-3">
                                <p class="text-lg font-semibold text-red-600">{{ result.error_count }}</p>
                                <p class="text-xs text-red-600/80">Con error</p>
                            </div>
                        </div>

                        <p class="text-xs text-slate-400">
                            {{ result.total_rows }} filas leídas de "{{ result.file_name }}".
                        </p>

                        <div v-if="result.errors?.length"
                            class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-red-100 bg-red-50/50 p-3">
                            <p v-for="(item, index) in result.errors" :key="index" class="text-xs text-red-600">
                                <span v-if="item.row">Fila {{ item.row }}: </span>{{ item.message }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between border-t border-slate-100 px-6 py-4">
                    <Button variant="ghost" :disabled="loading" class="text-slate-500" @click="handleClose">
                        {{ result ? 'Cerrar' : 'Cancelar' }}
                    </Button>

                    <Button v-if="!result" :disabled="loading || !file"
                        class="gap-1.5 bg-slate-900 text-white hover:bg-slate-700" @click="startImport">
                        <span v-if="loading"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                        <Upload v-else class="h-4 w-4" />
                        {{ loading ? 'Importando...' : 'Importar' }}
                    </Button>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
