import axios from 'axios';
import type { IncidentFilters } from '../types/incident';

export const incidentService = {

    async getAll(
        filters: IncidentFilters,
        page: number
    ) {
        const params: Record<string, string | number> = { page };

        if (filters.q.trim() !== '') params.q = filters.q.trim();
        if (filters.status !== '') params.status = filters.status;
        if (filters.resolved_by !== '') params.resolved_by = filters.resolved_by;
        if (filters.mine) params.mine = 1;

        const response = await axios.get(
            '/api/support/incidents',
            { params }
        );
        return response.data;
    },

    async get(id: number) {
        const response = await axios.get(
            `/api/support/incidents/${id}`
        );
        return response.data;
    },

    async assignees(id: number) {
        const response = await axios.get(
            `/api/support/incidents/${id}/assignees`
        );
        return response.data;
    },

    async reply(
        id: number,
        body: string
    ) {
        const response = await axios.post(
            `/api/support/incidents/${id}/reply`,
            { body }
        );
        return response.data;
    },

    async assign(
        id: number,
        assignedTo: number
    ) {
        const response = await axios.put(
            `/api/support/incidents/${id}/assign`,
            { assigned_to: assignedTo }
        );
        return response.data;
    },

    async setStatus(
        id: number,
        status: 'in_progress' | 'closed',
        note: string | null = null
    ) {
        const response = await axios.put(
            `/api/support/incidents/${id}/status`,
            { status, note }
        );
        return response.data;
    },

    async photo(id: number): Promise<Blob> {
        const response = await axios.get(
            `/api/support/incidents/${id}/photo`,
            { responseType: 'blob' }
        );
        return response.data;
    },
};
