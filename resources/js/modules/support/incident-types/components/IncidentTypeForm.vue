<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { X } from '@lucide/vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    AreaOption,
    GuideOption,
    IncidentTypeFormData,
} from '../types/incident-type';

const props = defineProps<{
    form: IncidentTypeFormData;
    errors: Record<string, string>;
    areas: AreaOption[];
    guides: GuideOption[];
}>();

const selectClass = 'border-input h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';
const textareaClass = 'border-input h-auto w-full resize-none rounded-md border bg-transparent px-3 py-2 text-sm leading-relaxed shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const modes = [
    {
        value: 'ai_first',
        title: 'El asistente responde con una guía',
        text: 'Se registra la consulta y, si el usuario no queda conforme, pasa al personal.',
    },
    {
        value: 'staff_only',
        title: 'Solo personal de la oficina',
        text: 'Va directo a la bandeja del área, por ejemplo un restablecimiento de contraseña.',
    },
] as const;

// Solo las guías del área elegida
const areaGuides = computed(() =>
    props.guides.filter((guide) => guide.area_id === props.form.area_id)
);

// Si cambia el área, la guía elegida deja de ser válida
watch(
    () => props.form.area_id,
    () => {
        const stillValid = areaGuides.value.some(
            (guide) => guide.id === props.form.guide_id
        );

        if (!stillValid) {
            props.form.guide_id = null;
        }
    }
);

// Pedir la foto del DNI implica pedir identidad
watch(
    () => props.form.requires_photo,
    (value) => {
        if (value) {
            props.form.requires_identity = true;
        }
    }
);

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
</script>

<template>
    <div class="space-y-5">

        <!-- Área y público -->
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <Label for="type-area">Área</Label>
                <select id="type-area" v-model="form.area_id" :class="selectClass">
                    <option :value="null" disabled>Selecciona un área</option>
                    <option v-for="area in areas" :key="area.id" :value="area.id">
                        {{ area.name }}
                    </option>
                </select>
                <p v-if="errors.area_id" class="text-xs text-destructive">{{ errors.area_id }}</p>
            </div>

            <div class="space-y-1.5">
                <Label for="type-audience">Público</Label>
                <select id="type-audience" v-model="form.audience" :class="selectClass">
                    <option value="all">Todos</option>
                    <option value="student">Estudiantes</option>
                    <option value="teacher">Docentes</option>
                </select>
                <p v-if="errors.audience" class="text-xs text-destructive">{{ errors.audience }}</p>
            </div>
        </div>

        <!-- Nombre -->
        <div class="space-y-1.5">
            <Label for="type-name">Nombre</Label>
            <Input id="type-name" v-model="form.name" placeholder="Ej. Olvidé mi contraseña de B-Learning"
                :aria-invalid="!!errors.name" />
            <p v-if="errors.name" class="text-xs text-destructive">{{ errors.name }}</p>
        </div>

        <!-- Descripción -->
        <div class="space-y-1.5">
            <Label for="type-description">Descripción</Label>
            <textarea id="type-description" v-model="form.description" rows="2"
                placeholder="Para qué sirve este tipo de solicitud" :class="textareaClass" />
            <p v-if="errors.description" class="text-xs text-destructive">{{ errors.description }}</p>
        </div>

        <!-- Modo de atención -->
        <div class="space-y-2">
            <Label>Cómo se atiende</Label>

            <div class="grid gap-3 sm:grid-cols-2">
                <button v-for="mode in modes" :key="mode.value" type="button"
                    class="rounded-xl border px-4 py-3 text-left transition-colors"
                    :class="form.handling_mode === mode.value
                        ? 'border-slate-900 bg-slate-50 ring-1 ring-slate-900'
                        : 'border-slate-200 hover:border-slate-300'"
                    @click="form.handling_mode = mode.value">
                    <p class="text-sm font-medium text-slate-700">{{ mode.title }}</p>
                    <p class="mt-0.5 text-xs text-slate-400">{{ mode.text }}</p>
                </button>
            </div>
            <p v-if="errors.handling_mode" class="text-xs text-destructive">{{ errors.handling_mode }}</p>
        </div>

        <!-- Guía (solo asistente) -->
        <div v-if="form.handling_mode === 'ai_first'" class="space-y-1.5">
            <Label for="type-guide">Guía que usa el asistente</Label>
            <select id="type-guide" v-model="form.guide_id" :class="selectClass" :disabled="!form.area_id">
                <option :value="null" disabled>
                    {{ form.area_id ? 'Selecciona una guía' : 'Primero elige un área' }}
                </option>
                <option v-for="guide in areaGuides" :key="guide.id" :value="guide.id">
                    {{ guide.title }}{{ guide.status === 'draft' ? ' (borrador)' : '' }}
                </option>
            </select>
            <p v-if="form.area_id && areaGuides.length === 0" class="text-xs text-amber-600">
                Esta área aún no tiene guías. Crea una en Soporte → Guías.
            </p>
            <p v-if="errors.guide_id" class="text-xs text-destructive">{{ errors.guide_id }}</p>
        </div>

        <!-- Requisitos -->
        <div class="grid gap-3 sm:grid-cols-2">
            <label
                class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-100 bg-slate-50/60 px-4 py-3">
                <input v-model="form.requires_identity" type="checkbox" :disabled="form.requires_photo"
                    class="mt-0.5 h-4 w-4 rounded border-slate-300 accent-slate-900" />
                <div>
                    <p class="text-sm font-medium text-slate-700">Pedir identificación</p>
                    <p class="text-xs text-slate-400">Pide el código y saluda por su nombre</p>
                </div>
            </label>

            <label
                class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-100 bg-slate-50/60 px-4 py-3">
                <input v-model="form.requires_photo" type="checkbox"
                    class="mt-0.5 h-4 w-4 rounded border-slate-300 accent-slate-900" />
                <div>
                    <p class="text-sm font-medium text-slate-700">Pedir foto del DNI</p>
                    <p class="text-xs text-slate-400">Implica pedir identificación</p>
                </div>
            </label>
        </div>

        <!-- Frases de activación -->
        <div class="space-y-1.5">
            <Label for="type-phrase">Frases de activación</Label>
            <Input id="type-phrase" v-model="phraseInput" placeholder="Escribe una frase y pulsa Enter"
                @keydown.enter.prevent="addPhrase" @blur="addPhrase" />
            <p class="text-xs text-slate-400">
                Cómo suelen pedirlo los usuarios. Una frase por vez; puedes separar varias con comas.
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

        <!-- Mensaje de confirmación -->
        <div class="space-y-1.5">
            <Label for="type-confirmation">Mensaje al registrar la solicitud</Label>
            <textarea id="type-confirmation" v-model="form.confirmation_message" rows="2"
                placeholder="Ej. Tu solicitud fue registrada. Mesa de Ayuda la atenderá pronto."
                :class="textareaClass" />
            <p v-if="errors.confirmation_message" class="text-xs text-destructive">
                {{ errors.confirmation_message }}
            </p>
        </div>

        <!-- Estado -->
        <div class="flex items-center gap-3 rounded-lg border border-slate-100 bg-slate-50/60 px-4 py-3">
            <input id="type-active" v-model="form.is_active" type="checkbox"
                class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
            <div>
                <label for="type-active" class="cursor-pointer text-sm font-medium text-slate-700">
                    Tipo activo
                </label>
                <p class="text-xs text-slate-400">Solo los tipos activos los detecta el asistente</p>
            </div>
        </div>
    </div>
</template>
