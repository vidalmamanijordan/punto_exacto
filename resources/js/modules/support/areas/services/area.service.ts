import axios from 'axios';
import type { AreaFormData } from '../types/area';

export const areaService = {

    async getAll() {
        const response = await axios.get(
            '/api/support/areas'
        );
        return response.data;
    },

    async getOne(
        id: number
    ) {
        const response = await axios.get(
            `/api/support/areas/${id}`
        );
        return response.data;
    },

    async create(
        data: AreaFormData
    ) {
        const response = await axios.post(
            '/api/support/areas',
            data
        );
        return response.data;
    },

    async update(
        id: number,
        data: AreaFormData
    ) {
        const response = await axios.put(
            `/api/support/areas/${id}`,
            data
        );
        return response.data;
    },

    async delete(
        id: number
    ) {
        const response = await axios.delete(
            `/api/support/areas/${id}`
        );
        return response.data;
    },

    async getStaff() {
        const response = await axios.get(
            '/api/support/staff'
        );
        return response.data;
    },

    async syncUsers(
        id: number,
        userIds: number[]
    ) {
        const response = await axios.put(
            `/api/support/areas/${id}/users`,
            { user_ids: userIds }
        );
        return response.data;
    },
};
