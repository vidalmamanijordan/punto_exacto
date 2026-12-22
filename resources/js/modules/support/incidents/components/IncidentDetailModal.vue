<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Eye, Inbox, Send, X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
} from 'reka-ui';
import { Button } from '@/components/ui/button';
import IncidentStatusBadge from './IncidentStatusBadge.vue';
import { incidentService } from '../services/incident.service';
import {
    finalStatuses,
    type Assignee,
    type Incident,
    type IncidentEvent,
} from '../types/incident';

const props = defineProps<{
    open: boolean;
    incidentId: number | null;
}>();

const emit = defineEmits<{
    close: [];
    changed: [];
}>();

const selectClass = 'border-input h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';
const textareaClass = 'border-input h-auto w-full resize-none rounded-md border bg-transparent px-3 py-2 text-sm leading-relaxed shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const incident = ref<Incident | null>(null);
const assignees = ref<Assignee[]>([]);
const loading = ref(false);
const busy = ref(false);

const replyBody = ref('');
const assignTo = ref<number | null>(null);
const closing = ref(false);
const closeNote = ref('');

const photoUrl = ref<string | null>(null);
const photoLoading = ref(false);

const releasePhoto = () => {
    if (photoUrl.value) {
        URL.revokeObjectURL(photoUrl.value);
        photoUrl.value = null;
    }
};

const showPhoto = async () => {
    if (!incident.value) {
        return;
    }

    try {
        photoLoading.value = true;

        const blob = await incidentService.photo(incident.value.id);
        releasePhoto();
        photoUrl.value = URL.createObjectURL(blob);

        // La consulta queda en el historial: se recarga para mostrarla
        const detail = await incidentService.get(incident.value.id);
        incident.value = detail.data;
    } catch (error) {
        toast.error('No se pudo abrir la foto', {
            description: 'Es posible que ya no esté disponible.',
        });
    } finally {
        photoLoading.value = false;
    }
};

const isFinal = computed(
    () => !!incident.value && finalStatuses.includes(incident.value.status)
);

const resolvedLabel: Record<string, string> = {
    ai: 'Asistente',
    staff: 'Personal',
};

const eventLabels: Record<string, string> = {
    created: 'Solicitud registrada',
    ai_answered: 'Respuesta del asistente',
    user_confirmed: 'El usuario confirmó la solución',
    user_rejected: 'El usuario no quedó conforme',
    escalated: 'Derivada al personal',
    assigned: 'Asignación de responsable',
    staff_reply: 'Respuesta del personal',
    status_changed: 'Cambio de estado',
    auto_closed: 'Cierre automático (sin confirmar)',
    closed: 'Incidencia cerrada',
    photo_uploaded: 'Foto de DNI recibida',
    photo_viewed: 'Foto de DNI consultada',
    photo_purged: 'Foto de DNI eliminada por retención',
};

const statusText: Record<string, string> = {
    open: 'Abierta',
    in_progress: 'En curso',
    resolved: 'Resuelta',
    closed: 'Cerrada',
    unconfirmed: 'Sin confirmar',
    awaiting_user: 'Esperando confirmación',
};

const formatDate = (value: string) =>
    new Date(value).toLocaleString('es-PE', {
        dateStyle: 'short',
        timeStyle: 'short',
    });

const eventDetail = (event: IncidentEvent): string | null => {
    const meta = event.meta ?? {};

    if (event.type === 'status_changed' || event.type === 'closed') {
        if (meta.from && meta.to) {
            return `${statusText[meta.from] ?? meta.from} → ${statusText[meta.to] ?? meta.to}`;
        }
    }

    if (event.type === 'assigned' && meta.assigned_name) {
        return `Responsable: ${meta.assigned_name}`;
    }

    return null;
};

const errorMessage = (error: any): string => {
    const errors = error.response?.data?.errors;

    if (errors) {
        const first = Object.values(errors)[0] as string[];
        return first[0];
    }

    return error.response?.data?.message ?? 'Ocurrió un error inesperado.';
};

const load = async () => {
    if (!props.incidentId) {
        return;
    }

    try {
        loading.value = true;
        incident.value = null;
        releasePhoto();
        replyBody.value = '';
        closeNote.value = '';
        closing.value = false;

        const detail = await incidentService.get(props.incidentId);
        incident.value = detail.data;
        assignTo.value = detail.data.assignee?.id ?? null;

        const list = await incidentService.assignees(props.incidentId);
        assignees.value = list.data;
    } catch (error: any) {
        console.error(error);
        toast.error('No se pudo cargar', {
            description: errorMessage(error),
        });
        emit('close');
    } finally {
        loading.value = false;
    }
};

watch(
    () => [props.open, props.incidentId] as const,
    ([open]) => {
        if (open) {
            load();
        }
    },
    { immediate: true }
);

const perform = async (
    action: () => Promise<any>,
    success: string
) => {
    try {
        busy.value = true;

        const response = await action();
        incident.value = response.data;
        assignTo.value = response.data.assignee?.id ?? null;

        toast.success(success);
        emit('changed');
        return true;
    } catch (error: any) {
        toast.error('No se pudo completar', {
            description: errorMessage(error),
        });
        return false;
    } finally {
        busy.value = false;
    }
};

const sendReply = async () => {
    if (!incident.value || replyBody.value.trim() === '') {
        return;
    }

    const ok = await perform(
        () => incidentService.reply(incident.value!.id, replyBody.value.trim()),
        'Respuesta enviada'
    );

    if (ok) {
        replyBody.value = '';
    }
};

const saveAssign = async () => {
    if (!incident.value || !assignTo.value) {
        return;
    }

    await perform(
        () => incidentService.assign(incident.value!.id, assignTo.value!),
        'Responsable asignado'
    );
};

const markInProgress = async () => {
    if (!incident.value) {
        return;
    }

    await perform(
        () => incidentService.setStatus(incident.value!.id, 'in_progress'),
        'Incidencia en curso'
    );
};

const confirmClose = async () => {
    if (!incident.value) {
        return;
    }

    const ok = await perform(
        () => incidentService.setStatus(
            incident.value!.id,
            'closed',
            closeNote.value.trim() || null
        ),
        'Incidencia cerrada'
    );

    if (ok) {
        closing.value = false;
        closeNote.value = '';
    }
};

const handleClose = () => {
    if (busy.value) {
        return;
    }
    releasePhoto();
    emit('close');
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
                            <Inbox class="h-4 w-4 text-slate-600" />
                        </div>
                        <div>
                            <h2 class="font-mono text-base font-semibold text-slate-800">
                                {{ incident?.code ?? 'Incidencia' }}
                            </h2>
                            <p class="text-xs text-slate-400">{{ incident?.subject }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <IncidentStatusBadge v-if="incident" :status="incident.status" />

                        <DialogClose v-if="!busy"
                            class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600">
                            <X class="h-4 w-4" />
                            <span class="sr-only">Cerrar</span>
                        </DialogClose>
                    </div>
                </div>

                <!-- Contenido -->
                <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-5">

                    <p v-if="loading" class="py-10 text-center text-sm text-slate-400">
                        Cargando incidencia...
                    </p>

                    <template v-else-if="incident">

                        <!-- Datos -->
                        <div class="grid gap-4 rounded-xl border border-slate-100 bg-slate-50/60 p-4 sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-slate-400">Tipo</p>
                                <p class="text-sm text-slate-700">{{ incident.type?.name }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400">Área</p>
                                <p class="text-sm text-slate-700">{{ incident.area?.name }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400">Solicitante</p>
                                <p class="text-sm text-slate-700">
                                    {{ incident.requester?.name ?? (incident.has_account ? 'Con cuenta' : 'Anónimo') }}
                                </p>
                                <p v-if="incident.requester" class="text-xs text-slate-400">
                                    {{ incident.requester.code }} · Doc. {{ incident.requester.document }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400">Resuelta por</p>
                                <p class="text-sm text-slate-700">
                                    {{ incident.resolved_by ? resolvedLabel[incident.resolved_by] : 'Pendiente' }}
                                </p>
                                <p v-if="incident.has_photo" class="text-xs text-slate-400">Incluye foto de DNI</p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-xs text-slate-400">Mensaje del usuario</p>
                                <p class="whitespace-pre-line text-sm text-slate-700">
                                    {{ incident.message ?? 'Sin mensaje' }}
                                </p>
                            </div>
                        </div>

                                                <!-- Foto del DNI -->
                        <div v-if="incident.has_photo" class="rounded-xl border border-amber-100 bg-amber-50/40 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-slate-700">Foto del DNI</p>
                                    <p class="text-xs text-slate-500">
                                        Dato sensible. Cada consulta queda registrada en el historial.
                                    </p>
                                </div>

                                <Button v-if="!photoUrl" variant="outline" :disabled="photoLoading" class="gap-1.5"
                                    @click="showPhoto">
                                    <Eye class="h-4 w-4" />
                                    {{ photoLoading ? 'Abriendo...' : 'Ver foto del DNI' }}
                                </Button>
                                <Button v-else variant="ghost" @click="releasePhoto">
                                    Ocultar
                                </Button>
                            </div>

                            <img v-if="photoUrl" :src="photoUrl" alt="Foto del DNI"
                                class="mt-3 max-h-96 w-full rounded-lg object-contain" />
                        </div>

                        <!-- Historial -->
                        <div>
                            <h3 class="mb-3 text-sm font-semibold text-slate-700">Historial</h3>

                            <ol class="space-y-4 border-l border-slate-200 pl-5">
                                <li v-for="event in incident.events" :key="event.id" class="relative">
                                    <span class="absolute -left-[25px] top-1.5 h-2 w-2 rounded-full bg-slate-300" />

                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <p class="text-sm font-medium text-slate-700">
                                            {{ eventLabels[event.type] ?? event.type }}
                                        </p>
                                        <p class="text-xs text-slate-400">{{ formatDate(event.created_at) }}</p>
                                    </div>

                                    <p class="text-xs text-slate-400">{{ event.actor_name }}</p>

                                    <p v-if="eventDetail(event)" class="text-xs text-slate-500">
                                        {{ eventDetail(event) }}
                                    </p>

                                    <p v-if="event.body"
                                        class="mt-1 whitespace-pre-line rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
                                        {{ event.body }}
                                    </p>
                                </li>
                            </ol>
                        </div>

                        <!-- Acciones -->
                        <div v-if="!isFinal" class="space-y-5 border-t border-slate-100 pt-5">

                            <!-- Responder -->
                            <div class="space-y-2">
                                <label for="incident-reply" class="text-sm font-medium text-slate-700">
                                    Responder al usuario
                                </label>
                                <textarea id="incident-reply" v-model="replyBody" rows="3"
                                    placeholder="Escribe la respuesta que verá el solicitante en Mis solicitudes"
                                    :class="textareaClass" />
                                <div class="flex justify-end">
                                    <Button :disabled="busy || replyBody.trim() === ''"
                                        class="gap-1.5 bg-slate-900 text-white hover:bg-slate-700"
                                        @click="sendReply">
                                        <Send class="h-4 w-4" />
                                        Enviar respuesta
                                    </Button>
                                </div>
                            </div>

                            <!-- Asignar -->
                            <div class="space-y-2">
                                <label for="incident-assign" class="text-sm font-medium text-slate-700">
                                    Responsable
                                </label>
                                <div class="flex gap-2">
                                    <select id="incident-assign" v-model="assignTo" :class="selectClass"
                                        :disabled="assignees.length === 0">
                                        <option :value="null" disabled>
                                            {{ assignees.length ? 'Selecciona una persona' : 'Esta área no tiene personal asignado' }}
                                        </option>
                                        <option v-for="person in assignees" :key="person.id" :value="person.id">
                                            {{ person.name }}
                                        </option>
                                    </select>
                                    <Button variant="outline" :disabled="busy || !assignTo" @click="saveAssign">
                                        Asignar
                                    </Button>
                                </div>
                            </div>

                            <!-- Estado -->
                            <div class="space-y-3">
                                <div v-if="!closing" class="flex flex-wrap justify-end gap-2">
                                                                        <Button v-if="['open', 'awaiting_user'].includes(incident.status)" variant="outline" :disabled="busy"
                                        @click="markInProgress">
                                        Marcar en curso
                                    </Button>
                                    <Button variant="outline" :disabled="busy"
                                        class="border-red-200 text-red-600 hover:bg-red-50"
                                        @click="closing = true">
                                        Cerrar incidencia
                                    </Button>
                                </div>

                                <div v-else class="space-y-2 rounded-xl border border-red-100 bg-red-50/40 p-4">
                                    <p class="text-sm font-medium text-slate-700">
                                        ¿Cerrar esta incidencia como resuelta por el personal?
                                    </p>
                                    <textarea v-model="closeNote" rows="2"
                                        placeholder="Nota de cierre (opcional)" :class="textareaClass" />
                                    <div class="flex justify-end gap-2">
                                        <Button variant="ghost" :disabled="busy" @click="closing = false">
                                            Cancelar
                                        </Button>
                                        <Button :disabled="busy" class="bg-red-600 text-white hover:bg-red-700"
                                            @click="confirmClose">
                                            Confirmar cierre
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p v-else class="border-t border-slate-100 pt-5 text-center text-sm text-slate-400">
                            Esta incidencia está finalizada y ya no admite cambios.
                        </p>
                    </template>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
