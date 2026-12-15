import axios from 'axios';

export const directoryService = {

    async getAll(
        params: { q?: string; page?: number; per_page?: number }
    ) {
        const response = await axios.get(
            '/api/support/directory',
            { params }
        );
        return response.data;
    },

    async getImports() {
        const response = await axios.get(
            '/api/support/directory/imports'
        );
        return response.data;
    },

    async importFile(
        file: File
    ) {
        const formData = new FormData();
        formData.append('file', file);

        const response = await axios.post(
            '/api/support/directory/import',
            formData,
            { headers: { 'Content-Type': 'multipart/form-data' } }
        );
        return response.data;
    },
};
