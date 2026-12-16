import axios from 'axios';
import type { IncidentTypeFormData } from '../types/incident-type';

export const incidentTypeService = {

    async getAll() {
        const response = await axios.get(
            '/api/support/incident-types'
        );
        return response.data;
    },

    async getOptions() {
        const response = await axios.get(
            '/api/support/incident-types/options'
        );
        return response.data;
    },

    async create(
        data: IncidentTypeFormData
    ) {
        const response = await axios.post(
            '/api/support/incident-types',
            data
        );
        return response.data;
    },

    async update(
        id: number,
        data: IncidentTypeFormData
    ) {
        const response = await axios.put(
            `/api/support/incident-types/${id}`,
            data
        );
        return response.data;
    },

    async delete(
        id: number
    ) {
        const response = await axios.delete(
            `/api/support/incident-types/${id}`
        );
        return response.data;
    },
};
