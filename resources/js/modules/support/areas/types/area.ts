export interface AreaUser {
    id: number;
    name: string;
    email: string;
}

export interface Area {
    id: number;
    name: string;
    code: string;
    description: string | null;
    is_active: boolean;
    users_count?: number;
    users?: AreaUser[];
    created_at: string;
    updated_at: string;
}

export interface AreaFormData {
    name: string;
    code: string;
    description: string;
    is_active: boolean;
}

export interface StaffOption {
    id: number;
    name: string;
    email: string;
}
