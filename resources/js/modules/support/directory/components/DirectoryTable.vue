<script setup lang="ts">
import { UsersRound } from '@lucide/vue';
import type { DirectoryPerson } from '../types/directory';

defineProps<{
    people: DirectoryPerson[];
    loading: boolean;
}>();

const formatDate = (value: string | null) => {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleDateString('es-PE', {
        timeZone: 'UTC',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
};
</script>

<template>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full">

            <thead>
                <tr class="border-b border-slate-100 bg-slate-50/80">
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Código
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Estudiante
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Programa
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Sede
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Ciclo
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Matrícula
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-medium uppercase tracking-widest text-slate-400">
                        Documento
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100" :class="{ 'opacity-60': loading }">
                <tr v-for="person in people" :key="person.id"
                    class="border-l-2 border-l-transparent transition-all duration-200 hover:border-l-slate-300 hover:bg-slate-50/60">

                    <td class="px-6 py-4">
                        <span class="font-mono text-xs text-slate-500">{{ person.code }}</span>
                    </td>

                    <td class="px-6 py-4">
                        <div class="flex flex-col gap-0.5">
                            <span class="text-sm font-medium text-slate-700">{{ person.full_name }}</span>
                            <span class="text-xs text-slate-400">{{ person.institutional_email ?? '-' }}</span>
                        </div>
                    </td>

                    <td class="max-w-xs px-6 py-4">
                        <div class="flex flex-col gap-0.5">
                            <span class="line-clamp-1 text-sm text-slate-600">{{ person.program ?? '-' }}</span>
                            <span class="line-clamp-1 text-xs text-slate-400">{{ person.faculty ?? '' }}</span>
                        </div>
                    </td>

                    <td class="px-6 py-4">
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                            {{ person.campus ?? '-' }}
                        </span>
                    </td>

                    <td class="px-6 py-4 text-sm text-slate-500">
                        {{ person.cycle ?? '-' }}
                        <span v-if="person.group_name" class="text-slate-400">· G{{ person.group_name }}</span>
                    </td>

                    <td class="px-6 py-4 text-sm text-slate-500">
                        {{ formatDate(person.enrolled_at) }}
                    </td>

                    <td class="px-6 py-4">
                        <span class="font-mono text-xs text-slate-400">{{ person.document_masked ?? '-' }}</span>
                    </td>
                </tr>

                <tr v-if="people.length === 0">
                    <td colspan="7" class="py-20 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-50 ring-1 ring-slate-100">
                                <UsersRound class="h-5 w-5 text-slate-300" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-slate-500">
                                    Sin personas en el directorio
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    Importa el Excel de estudiantes matriculados para cargarlo.
                                </p>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>

        </table>
    </div>
</template>
