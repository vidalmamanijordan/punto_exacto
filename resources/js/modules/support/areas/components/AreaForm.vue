<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    form: {
        name: string;
        code: string;
        description: string;
        is_active: boolean;
    };
    errors: {
        name: string;
        code: string;
        description: string;
    };
}>();

const textareaClass = 'border-input h-auto w-full resize-none rounded-md border bg-transparent px-3 py-2 text-sm leading-relaxed shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';
</script>

<template>
    <div class="space-y-4">

        <!-- Nombre -->
        <div class="space-y-1.5">
            <Label for="area-name">Nombre</Label>
            <Input id="area-name" v-model="form.name" placeholder="Ej. Mesa de Ayuda"
                :aria-invalid="!!errors.name" />
            <p v-if="errors.name" class="text-xs text-destructive">{{ errors.name }}</p>
        </div>

        <!-- Código -->
        <div class="space-y-1.5">
            <Label for="area-code">Código</Label>
            <Input id="area-code" v-model="form.code" placeholder="Ej. mesa-ayuda"
                :aria-invalid="!!errors.code" />
            <p class="text-xs text-slate-400">Sin espacios ni tildes. Se usa internamente para identificar el área.</p>
            <p v-if="errors.code" class="text-xs text-destructive">{{ errors.code }}</p>
        </div>

        <!-- Descripción -->
        <div class="space-y-1.5">
            <Label for="area-description">Descripción</Label>
            <textarea id="area-description" v-model="form.description" rows="3"
                placeholder="Qué atiende esta oficina" :class="textareaClass" />
            <p v-if="errors.description" class="text-xs text-destructive">{{ errors.description }}</p>
        </div>

        <!-- Estado -->
        <div class="flex items-center gap-3 rounded-lg border border-slate-100 bg-slate-50/60 px-4 py-3">
            <input id="area-active" v-model="form.is_active" type="checkbox"
                class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
            <div>
                <label for="area-active" class="cursor-pointer text-sm font-medium text-slate-700">
                    Área activa
                </label>
                <p class="text-xs text-slate-400">Solo las áreas activas reciben solicitudes</p>
            </div>
        </div>
    </div>
</template>
