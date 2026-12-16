export type HandlingMode = 'ai_first' | 'staff_only';
export type IncidentAudience = 'all' | 'student' | 'teacher';

export interface IncidentType {
    id: number;
    area_id: number;
    guide_id: number | null;
    name: string;
    code: string;
    description: string | null;
    handling_mode: HandlingMode;
    audience: IncidentAudience;
    requires_identity: boolean;
    requires_photo: boolean;
    trigger_phrases: string[];
    confirmation_message: string | null;
    is_active: boolean;
    area?: { id: number; name: string; code: string };
    guide?: { id: number; title: string } | null;
    created_at: string;
    updated_at: string;
}

export interface IncidentTypeFormData {
    area_id: number | null;
    guide_id: number | null;
    name: string;
    description: string;
    handling_mode: HandlingMode;
    audience: IncidentAudience;
    requires_identity: boolean;
    requires_photo: boolean;
    trigger_phrases: string[];
    confirmation_message: string;
    is_active: boolean;
}

export interface AreaOption {
    id: number;
    name: string;
    code: string;
}

export interface GuideOption {
    id: number;
    area_id: number;
    title: string;
    status: 'draft' | 'published';
}

export interface IncidentTypeOptions {
    areas: AreaOption[];
    guides: GuideOption[];
}
