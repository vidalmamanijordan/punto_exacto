export interface DirectoryPerson {
    id: number;
    type: 'student' | 'teacher';
    code: string;
    full_name: string;
    username: string | null;
    institutional_email: string | null;
    sex: 'M' | 'F' | null;
    country: string | null;
    contract_mode: string | null;
    study_mode: string | null;
    campus: string | null;
    faculty: string | null;
    program: string | null;
    cycle: string | null;
    group_name: string | null;
    enrolled_at: string | null;
    is_active: boolean;
    document_masked: string | null;
}

export interface DirectoryImportError {
    row: number | null;
    message: string;
}

export interface DirectoryImport {
    id: number;
    type: string;
    file_name: string;
    status: 'processing' | 'completed' | 'failed';
    total_rows: number;
    created_count: number;
    updated_count: number;
    skipped_count: number;
    error_count: number;
    errors: DirectoryImportError[] | null;
    importer_name?: string | null;
    started_at: string | null;
    finished_at: string | null;
}

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}
