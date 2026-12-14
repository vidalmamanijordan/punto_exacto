import axios from 'axios';
import type { GuideFormData } from '../types/guide';

export const guideService = {

    async getAll() {
        const response = await axios.get(
            '/api/support/guides'
        );
        return response.data;
    },

    async getOne(
        id: number
    ) {
        const response = await axios.get(
            `/api/support/guides/${id}`
        );
        return response.data;
    },

    async create(
        data: GuideFormData
    ) {
        const response = await axios.post(
            '/api/support/guides',
            data
        );
        return response.data;
    },

    async update(
        id: number,
        data: GuideFormData
    ) {
        const response = await axios.put(
            `/api/support/guides/${id}`,
            data
        );
        return response.data;
    },

    async delete(
        id: number
    ) {
        const response = await axios.delete(
            `/api/support/guides/${id}`
        );
        return response.data;
    },

    async getAreas() {
        const response = await axios.get(
            '/api/support/guides/areas'
        );
        return response.data;
    },

    async testQuestion(
        question: string,
        audience: string,
        includeDrafts: boolean
    ) {
        const response = await axios.post(
            '/api/support/guides/test',
            {
                question,
                audience,
                include_drafts: includeDrafts,
            }
        );
        return response.data;
    },
};
