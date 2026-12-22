<script setup lang="ts">
import { computed } from 'vue';
import { statusLabels } from '../types/incident';

const props = defineProps<{
    status: string;
}>();

const styles: Record<string, string> = {
    open: 'bg-amber-50 text-amber-600 ring-amber-100',
    in_progress: 'bg-sky-50 text-sky-600 ring-sky-100',
    resolved: 'bg-emerald-50 text-emerald-600 ring-emerald-100',
    closed: 'bg-slate-50 text-slate-500 ring-slate-200',
    unconfirmed: 'bg-violet-50 text-violet-600 ring-violet-100',
    awaiting_user: 'bg-orange-50 text-orange-600 ring-orange-100',
};

const classes = computed(
    () => styles[props.status] ?? styles.closed
);
</script>

<template>
    <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium ring-1" :class="classes">
        {{ statusLabels[status] ?? status }}
    </span>
</template>
