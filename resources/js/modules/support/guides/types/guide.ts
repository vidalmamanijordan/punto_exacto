export type GuideAudience = 'all' | 'student' | 'teacher';
export type GuideStatus = 'draft' | 'published';

export interface GuideStep {
    id?: number;
    position?: number;
    title: string | null;
    content: string;
}

export interface GuideArea {
    id: number;
    name: string;
    code: string;
}

export interface Guide {
    id: number;
    area_id: number;
    title: string;
    summary: string | null;
    audience: GuideAudience;
    status: GuideStatus;
    trigger_phrases: string[];
    steps_count?: number;
    area?: GuideArea;
    steps?: GuideStep[];
    created_at: string;
    updated_at: string;
}

export interface GuideStepForm {
    title: string;
    content: string;
}

export interface GuideFormData {
    area_id: number | null;
    title: string;
    summary: string;
    audience: GuideAudience;
    status: GuideStatus;
    trigger_phrases: string[];
    steps: GuideStepForm[];
}

export interface AreaOption {
    id: number;
    name: string;
    code: string;
}

export interface GuideTestMatch {
    id: number;
    title: string;
    area: string | null;
    audience: GuideAudience;
    status: GuideStatus;
    steps_count: number;
    score: number;
    matched_by: 'phrase' | 'words' | 'title';
    matched_phrase: string | null;
}

export interface GuideTestResult {
    question: string;
    keywords: string[];
    matches: GuideTestMatch[];
}
