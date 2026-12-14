<script setup lang="ts">
import { ref } from 'vue';
import { FlaskConical, Search } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { guideService } from '../services/guide.service';
import type { GuideTestResult } from '../types/guide';

const question = ref('');
const audience = ref('all');
const includeDrafts = ref(false);
const loading = ref(false);
const failed = ref(false);
const result = ref<GuideTestResult | null>(null);

const selectClass = 'border-input h-9 rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const byLabel: Record<string, string> = {
    phrase: 'Frase de activación',
    words: 'Palabras en común',
    title: 'Título',
};

const audienceLabel: Record<string, string> = {
    all: 'Todos',
    student: 'Estudiantes',
    teacher: 'Docentes',
};

const confidence = (score: number) => {
    if (score >= 85) {
        return { label: 'Alta', bar: 'bg-emerald-400', text: 'text-emerald-600' };
    }
    if (score >= 65) {
        return { label: 'Media', bar: 'bg-amber-400', text: 'text-amber-600' };
    }
    return { label: 'Baja', bar: 'bg-slate-300', text: 'text-slate-500' };
};

const runTest = async () => {
    if (!question.value.trim()) {
        return;
    }

    try {
        loading.value = true;
        failed.value = false;

        const response = await guideService.testQuestion(
            question.value,
            audience.value,
            includeDrafts.value
        );

        result.value = response.data;
    } catch (error) {
        console.error(error);
        failed.value = true;
        result.value = null;
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

        <div class="mb-3 flex items-center gap-3">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100">
                <FlaskConical class="h-4 w-4 text-slate-600" />
            </div>
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Probar pregunta</h2>
                <p class="text-xs text-slate-400">
                    Escribe como lo haría un estudiante y mira qué guía respondería el asistente.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <Input v-model="question" class="min-w-64 flex-1" placeholder="Ej. cómo ingreso a b-learning"
                @keydown.enter.prevent="runTest" />

            <select v-model="audience" :class="selectClass">
                <option value="all">Cualquier público</option>
                <option value="student">Soy estudiante</option>
                <option value="teacher">Soy docente</option>
            </select>

            <Button class="gap-2" :disabled="loading || !question.trim()" @click="runTest">
                <span v-if="loading"
                    class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                <Search v-else class="h-4 w-4" />
                Probar
            </Button>
        </div>

        <label class="mt-3 flex cursor-pointer items-center gap-2 text-xs text-slate-500">
            <input v-model="includeDrafts" type="checkbox"
                class="h-3.5 w-3.5 rounded border-slate-300 accent-slate-900" />
            Incluir guías en borrador (el estudiante solo ve las publicadas)
        </label>

        <p v-if="failed" class="mt-4 text-sm text-destructive">
            No se pudo probar la pregunta. Inténtalo nuevamente.
        </p>

        <!-- Resultados -->
        <div v-if="result" class="mt-5 space-y-3">

            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
                <span>Palabras clave que entendió el asistente:</span>
                <span v-for="keyword in result.keywords" :key="keyword"
                    class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-slate-600">
                    {{ keyword }}
                </span>
                <span v-if="result.keywords.length === 0">ninguna</span>
            </div>

            <div v-if="result.matches.length === 0"
                class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center">
                <p class="text-sm font-medium text-slate-600">Sin coincidencias</p>
                <p class="mt-0.5 text-xs text-slate-400">
                    El asistente no tendría una guía para esta pregunta. Agrega una frase de activación parecida
                    a una guía, o crea una nueva.
                </p>
            </div>

            <div v-for="(match, index) in result.matches" :key="match.id"
                class="rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3">

                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-700">
                            <span v-if="index === 0"
                                class="mr-2 rounded-full bg-slate-900 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wider text-white">
                                Respondería
                            </span>
                            {{ match.title }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-400">
                            {{ match.area ?? '-' }} ·
                            {{ audienceLabel[match.audience] }} ·
                            {{ match.steps_count }} {{ match.steps_count === 1 ? 'paso' : 'pasos' }}
                            <span v-if="match.status === 'draft'" class="text-amber-500"> · borrador</span>
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Coincidió por: {{ byLabel[match.matched_by] }}
                            <span v-if="match.matched_phrase" class="font-mono">
                                ("{{ match.matched_phrase }}")
                            </span>
                        </p>
                    </div>

                    <div class="w-28 shrink-0 text-right">
                        <p class="text-lg font-semibold text-slate-700">{{ match.score }}</p>
                        <p class="text-xs" :class="confidence(match.score).text">
                            Confianza {{ confidence(match.score).label.toLowerCase() }}
                        </p>
                    </div>
                </div>

                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full" :class="confidence(match.score).bar"
                        :style="{ width: match.score + '%' }" />
                </div>
            </div>
        </div>
    </div>
</template>
