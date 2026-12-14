<script setup lang="ts">
import { ref } from 'vue';
import { ArrowDown, ArrowUp, Plus, Trash2, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AreaOption, GuideFormData } from '../types/guide';

const props = defineProps<{
    form: GuideFormData;
    errors: Record<string, string>;
    areas: AreaOption[];
}>();

const selectClass = 'border-input h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';
const textareaClass = 'border-input h-auto w-full resize-none rounded-md border bg-transparent px-3 py-2 text-sm leading-relaxed shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

// Frases de activación
const phraseInput = ref('');

const addPhrase = () => {
    const values = phraseInput.value
        .split(/[,;]/)
        .map((value) => value.trim())
        .filter((value) => value !== '');

    values.forEach((value) => {
        const exists = props.form.trigger_phrases.some(
            (phrase) => phrase.toLowerCase() === value.toLowerCase()
        );

        if (!exists) {
            props.form.trigger_phrases.push(value);
        }
    });

    phraseInput.value = '';
};

const removePhrase = (index: number) => {
    props.form.trigger_phrases.splice(index, 1);
};

// Pasos
const addStep = () => {
    props.form.steps.push({ title: '', content: '' });
};

const removeStep = (index: number) => {
    props.form.steps.splice(index, 1);
};

const moveStep = (index: number, direction: -1 | 1) => {
    const target = index + direction;

    if (target < 0 || target >= props.form.steps.length) {
        return;
    }

    const [step] = props.form.steps.splice(index, 1);
    props.form.steps.splice(target, 0, step);
};
</script>

<template>
    <div class="space-y-5">

        <!-- Área y público -->
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="space-y-1.5">
                <Label for="guide-area">Área</Label>
                <select id="guide-area" v-model="form.area_id" :class="selectClass">
                    <option :value="null" disabled>Selecciona un área</option>
                    <option v-for="area in areas" :key="area.id" :value="area.id">
                        {{ area.name }}
                    </option>
                </select>
                <p v-if="errors.area_id" class="text-xs text-destructive">{{ errors.area_id }}</p>
            </div>

            <div class="space-y-1.5">
                <Label for="guide-audience">Público</Label>
                <select id="guide-audience" v-model="form.audience" :class="selectClass">
                    <option value="all">Todos</option>
                    <option value="student">Estudiantes</option>
                    <option value="teacher">Docentes</option>
                </select>
                <p v-if="errors.audience" class="text-xs text-destructive">{{ errors.audience }}</p>
            </div>

            <div class="space-y-1.5">
                <Label for="guide-status">Estado</Label>
                <select id="guide-status" v-model="form.status" :class="selectClass">
                    <option value="draft">Borrador</option>
                    <option value="published">Publicada</option>
                </select>
                <p v-if="errors.status" class="text-xs text-destructive">{{ errors.status }}</p>
            </div>
        </div>

        <!-- Título -->
        <div class="space-y-1.5">
            <Label for="guide-title">Título</Label>
            <Input id="guide-title" v-model="form.title" placeholder="Ej. Cómo ingreso a B-Learning"
                :aria-invalid="!!errors.title" />
            <p v-if="errors.title" class="text-xs text-destructive">{{ errors.title }}</p>
        </div>

        <!-- Resumen -->
        <div class="space-y-1.5">
            <Label for="guide-summary">Introducción</Label>
            <textarea id="guide-summary" v-model="form.summary" rows="2"
                placeholder="Texto breve que el asistente muestra antes de los pasos" :class="textareaClass" />
            <p v-if="errors.summary" class="text-xs text-destructive">{{ errors.summary }}</p>
        </div>

        <!-- Frases de activación -->
        <div class="space-y-1.5">
            <Label for="guide-phrase">Frases de activación</Label>
            <Input id="guide-phrase" v-model="phraseInput" placeholder="Escribe una frase y pulsa Enter"
                @keydown.enter.prevent="addPhrase" @keydown.,.prevent="addPhrase" @blur="addPhrase" />
            <p class="text-xs text-slate-400">
                Cómo suelen preguntarlo los usuarios. Ej: "ingresar a b-learning", "no puedo entrar al aula virtual".
            </p>

            <div v-if="form.trigger_phrases.length" class="flex flex-wrap gap-2 pt-1">
                <span v-for="(phrase, index) in form.trigger_phrases" :key="phrase"
                    class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 py-1 pr-1.5 pl-3 text-xs text-slate-600">
                    {{ phrase }}
                    <button type="button"
                        class="flex h-4 w-4 items-center justify-center rounded-full text-slate-400 hover:bg-slate-200 hover:text-slate-600"
                        @click="removePhrase(index)">
                        <X class="h-3 w-3" />
                    </button>
                </span>
            </div>
            <p v-if="errors.trigger_phrases" class="text-xs text-destructive">{{ errors.trigger_phrases }}</p>
        </div>

        <!-- Pasos -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <Label>Pasos</Label>
                <Button type="button" variant="outline" size="sm" class="gap-1.5" @click="addStep">
                    <Plus class="h-3.5 w-3.5" />
                    Agregar paso
                </Button>
            </div>

            <p v-if="errors.steps" class="text-xs text-destructive">{{ errors.steps }}</p>

            <div v-for="(step, index) in form.steps" :key="index"
                class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/50 p-4">

                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-widest text-slate-400">
                        Paso {{ index + 1 }}
                    </span>

                    <div class="flex items-center gap-1">
                        <Button type="button" variant="ghost" size="icon" class="h-7 w-7 text-slate-400"
                            :disabled="index === 0" @click="moveStep(index, -1)">
                            <ArrowUp class="h-3.5 w-3.5" />
                        </Button>
                        <Button type="button" variant="ghost" size="icon" class="h-7 w-7 text-slate-400"
                            :disabled="index === form.steps.length - 1" @click="moveStep(index, 1)">
                            <ArrowDown class="h-3.5 w-3.5" />
                        </Button>
                        <Button type="button" variant="ghost" size="icon"
                            class="h-7 w-7 text-slate-400 hover:bg-red-50 hover:text-red-500"
                            @click="removeStep(index)">
                            <Trash2 class="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </div>

                <Input v-model="step.title" placeholder="Título del paso (opcional)" />

                <textarea v-model="step.content" rows="3" placeholder="Qué debe hacer la persona en este paso"
                    :class="textareaClass" />

                <p v-if="errors[`steps.${index}.content`]" class="text-xs text-destructive">
                    {{ errors[`steps.${index}.content`] }}
                </p>
            </div>
        </div>
    </div>
</template>
