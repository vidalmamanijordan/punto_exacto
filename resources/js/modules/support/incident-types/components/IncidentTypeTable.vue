<script setup lang="ts">
import {
    ClipboardList,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { IncidentType } from '../types/incident-type';

defineProps<{
    types: IncidentType[];
}>();

const emit = defineEmits<{
    edit: [IncidentType];
    delete: [IncidentType];
}>();

const audienceLabel: Record<string, string> = {
    all: 'Todos',
    student: 'Estudiantes',
    teacher: 'Docentes',
};
</script>

<template>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full">

            <thead>
                <tr class="border-b border-slate-100 bg-slate-50/80">
                    <th class="w-12 px-5 py-4 text-center text-xs font-medium uppercase tracking-widest text-slate-400">
                        #
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Tipo
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Área
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Atención
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Requisitos
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Estado
                    </th>
                    <th class="px-6 py-4 text-center text-xs font-medium uppercase tracking-widest text-slate-400">
                        Acciones
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                <tr v-for="(type, index) in types" :key="type.id"
                    class="group border-l-2 border-l-transparent transition-all duration-200 hover:border-l-slate-300 hover:bg-slate-50/60">

                    <td class="px-5 py-4 text-center">
                        <span class="font-mono text-xs text-slate-300">
                            {{ String(index + 1).padStart(2, '0') }}
                        </span>
                    </td>

                    <!-- Tipo -->
                    <td class="max-w-sm px-6 py-4">
                        <div class="flex flex-col gap-0.5">
                            <span class="text-sm font-medium text-slate-700">{{ type.name }}</span>
                            <span class="font-mono text-xs text-slate-400">{{ type.code }}</span>
                        </div>
                    </td>

                    <!-- Área -->
                    <td class="px-6 py-4">
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                            {{ type.area?.name ?? '-' }}
                        </span>
                        <p class="mt-1 text-xs text-slate-400">{{ audienceLabel[type.audience] }}</p>
                    </td>

                    <!-- Atención -->
                    <td class="px-6 py-4">
                        <span v-if="type.handling_mode === 'ai_first'"
                            class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-xs font-medium text-sky-600 ring-1 ring-sky-100">
                            Asistente con guía
                        </span>
                        <span v-else
                            class="inline-flex rounded-full bg-violet-50 px-3 py-1 text-xs font-medium text-violet-600 ring-1 ring-violet-100">
                            Solo personal
                        </span>

                        <p v-if="type.guide" class="mt-1 line-clamp-1 text-xs text-slate-400">
                            {{ type.guide.title }}
                        </p>
                    </td>

                    <!-- Requisitos -->
                    <td class="px-6 py-4">
                        <div class="flex flex-wrap gap-1.5">
                            <span v-if="type.requires_identity"
                                class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">
                                Identidad
                            </span>
                            <span v-if="type.requires_photo"
                                class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">
                                Foto DNI
                            </span>
                            <span v-if="!type.requires_identity && !type.requires_photo"
                                class="text-xs text-slate-400">
                                Ninguno
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ type.trigger_phrases.length }}
                            {{ type.trigger_phrases.length === 1 ? 'frase' : 'frases' }}
                        </p>
                    </td>

                    <!-- Estado -->
                    <td class="px-6 py-4">
                        <span v-if="type.is_active"
                            class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-600 ring-1 ring-emerald-100">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" />
                            Activo
                        </span>

                        <span v-else
                            class="inline-flex items-center gap-2 rounded-full bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-400 ring-1 ring-slate-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-300" />
                            Inactivo
                        </span>
                    </td>

                    <!-- Acciones -->
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-center gap-1.5">
                            <Button @click="emit('edit', type)" variant="ghost" size="icon"
                                class="h-8 w-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                                <Pencil class="h-3.5 w-3.5" />
                            </Button>

                            <Button @click="emit('delete', type)" variant="ghost" size="icon"
                                class="h-8 w-8 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-500">
                                <Trash2 class="h-3.5 w-3.5" />
                            </Button>
                        </div>
                    </td>
                </tr>

                <tr v-if="types.length === 0">
                    <td colspan="7" class="py-20 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-50 ring-1 ring-slate-100">
                                <ClipboardList class="h-5 w-5 text-slate-300" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-slate-500">
                                    Sin tipos de incidencia
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    Crea el primer tipo de solicitud que atiende tu oficina.
                                </p>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>

        </table>
    </div>
</template>
