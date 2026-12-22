import axios from 'axios';
import type { ReportFilters } from '../types/report';

const toParams = (filters: ReportFilters) => {
    const params: Record<string, string> = {};

    if (filters.from !== '') params.from = filters.from;
    if (filters.to !== '') params.to = filters.to;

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
};
