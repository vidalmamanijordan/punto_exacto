import axios from 'axios';
import type { ReportFilters, UnansweredStatus } from '../types/report';

const toParams = (filters: ReportFilters) => {
    const params: Record<string, string> = {};

    if (filters.from) params.from = filters.from;
    if (filters.to) params.to = filters.to;

    return params;
};

export const reportService = {

    async summary(filters: ReportFilters) {
        const response = await axios.get(
            '/api/support/reports/summary',
            { params: toParams(filters) }
        );
        return response.data;
    },

    async breakdown(filters: ReportFilters) {
        const response = await axios.get(
            '/api/support/reports/breakdown',
            { params: toParams(filters) }
        );
        return response.data;
    },

    async unanswered(filters: ReportFilters, status: UnansweredStatus) {
        const response = await axios.get(
            '/api/support/reports/unanswered',
            { params: { ...toParams(filters), status } }
        );
        return response.data;
    },

    async setUnansweredStatus(
        normalized: string,
        status: UnansweredStatus,
        guideId: number | null = null
    ) {
        const response = await axios.patch(
            '/api/support/reports/unanswered',
            { normalized, status, guide_id: guideId }
        );
        return response.data;
    },
};
