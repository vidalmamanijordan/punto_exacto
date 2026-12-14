<script setup lang="ts">
import {
    BookOpen,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Guide } from '../types/guide';

defineProps<{
    guides: Guide[];
}>();

const emit = defineEmits<{
    edit: [Guide];
    delete: [Guide];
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
                        Guía
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Área
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Público
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Contenido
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
                <tr v-for="(guide, index) in guides" :key="guide.id"
                    class="group border-l-2 border-l-transparent transition-all duration-200 hover:border-l-slate-300 hover:bg-slate-50/60">

                    <td class="px-5 py-4 text-center">
                        <span class="font-mono text-xs text-slate-300">
                            {{ String(index + 1).padStart(2, '0') }}
                        </span>
                    </td>

                    <!-- Guía -->
                    <td class="max-w-sm px-6 py-4">
                        <div class="flex flex-col gap-0.5">
                            <span class="text-sm font-medium text-slate-700">
                                {{ guide.title }}
                            </span>
                            <span class="line-clamp-1 text-xs text-slate-400">
                                {{ guide.summary ?? '-' }}
                            </span>
                        </div>
                    </td>

                    <!-- Área -->
                    <td class="px-6 py-4">
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                            {{ guide.area?.name ?? '-' }}
                        </span>
                    </td>

                    <!-- Público -->
                    <td class="px-6 py-4">
                        <span class="text-sm text-slate-500">
                            {{ audienceLabel[guide.audience] }}
                        </span>
                    </td>

                    <!-- Contenido -->
                    <td class="px-6 py-4">
                        <div class="flex flex-col gap-0.5 text-xs text-slate-500">
                            <span>
                                {{ guide.steps_count ?? 0 }}
                                {{ (guide.steps_count ?? 0) === 1 ? 'paso' : 'pasos' }}
                            </span>
                            <span class="text-slate-400">
                                {{ guide.trigger_phrases.length }}
                                {{ guide.trigger_phrases.length === 1 ? 'frase' : 'frases' }}
                            </span>
                        </div>
                    </td>

                    <!-- Estado -->
                    <td class="px-6 py-4">
                        <span v-if="guide.status === 'published'"
                            class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-600 ring-1 ring-emerald-100">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" />
                            Publicada
                        </span>

                        <span v-else
                            class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-600 ring-1 ring-amber-100">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-400" />
                            Borrador
                        </span>
                    </td>

                    <!-- Acciones -->
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-center gap-1.5">
                            <Button @click="emit('edit', guide)" variant="ghost" size="icon"
                                class="h-8 w-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                                <Pencil class="h-3.5 w-3.5" />
                            </Button>

                            <Button @click="emit('delete', guide)" variant="ghost" size="icon"
                                class="h-8 w-8 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-500">
                                <Trash2 class="h-3.5 w-3.5" />
                            </Button>
                        </div>
                    </td>
                </tr>

                <tr v-if="guides.length === 0">
                    <td colspan="7" class="py-20 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-50 ring-1 ring-slate-100">
                                <BookOpen class="h-5 w-5 text-slate-300" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-slate-500">
                                    Sin guías registradas
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    Crea la primera guía para que el asistente pueda responder.
                                </p>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>

        </table>
    </div>
</template>
