export interface ReportFilters {
    from: string;
    to: string;
}

export interface ReportSummary {
    total: number;
    by_status: {
        open: number;
        awaiting_user: number;
        in_progress: number;
        resolved: number;
        closed: number;
        unconfirmed: number;
    };
    resolution: {
        by_ai: number;
        by_staff: number;
        unconfirmed: number;
        pending: number;
        escalated: number;
    };
    rates: {
        ai: number;
        staff: number;
        unconfirmed: number;
    };
    times: {
        first_response_minutes: number | null;
        first_response_count: number;
        resolution_ai_minutes: number | null;
        resolution_staff_minutes: number | null;
    };
}

export interface BreakdownRow {
    id: number;
    name: string;
    total: number;
    by_ai: number;
    by_staff: number;
    unconfirmed: number;
    pending: number;
    ai_rate: number;
}

export interface ReportBreakdown {
    by_area: BreakdownRow[];
    by_type: BreakdownRow[];
}

export type UnansweredStatus = 'pending' | 'handled' | 'ignored';

export interface UnansweredGroup {
    normalized: string;
    sample: string;
    total: number;
    people: number;
    last_at: string;
}
