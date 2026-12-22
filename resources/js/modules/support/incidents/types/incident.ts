export type IncidentStatus =
    | 'open'
    | 'awaiting_user'
    | 'in_progress'
    | 'resolved'
    | 'closed'
    | 'unconfirmed';

export interface IncidentEvent {
    id: number;
    type: string;
    actor_type: string;
    actor_name: string | null;
    body: string | null;
    meta: Record<string, any> | null;
    created_at: string;
}

export interface Incident {
    id: number;
    code: string;
    subject: string;
    message: string | null;
    status: IncidentStatus;
    resolved_by: 'ai' | 'staff' | null;
    user_confirmed: boolean | null;
    type?: { id: number; name: string; handling_mode: string };
    area?: { id: number; name: string };
    assignee?: { id: number; name: string } | null;
    requester?: {
        name: string | null;
        type: string | null;
        code: string | null;
        document: string | null;
    } | null;
    has_account: boolean;
    has_photo: boolean;
    events?: IncidentEvent[];
    created_at: string;
    updated_at: string;
}

export interface IncidentFilters {
    q: string;
    status: string;
    resolved_by: string;
    mine: boolean;
}

export interface PageMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface Assignee {
    id: number;
    name: string;
}

export const statusLabels: Record<string, string> = {
    open: 'Abierta',
    awaiting_user: 'Esperando confirmación',
    in_progress: 'En curso',
    resolved: 'Resuelta',
    closed: 'Cerrada',
    unconfirmed: 'Sin confirmar',
};

export const finalStatuses: string[] = ['resolved', 'closed', 'unconfirmed'];
