import axios from 'axios'

const BASE = '/api/builder'

// CSRF token from meta tag
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
}

function headers() {
    return { 'X-CSRF-TOKEN': getCsrf() }
}

// Pages
export const api = {
    pages: {
        list:    ()       => axios.get(`${BASE}/pages`),
        get:     (id)     => axios.get(`${BASE}/pages/${id}`),
        create:  (data)   => axios.post(`${BASE}/pages`, data, { headers: headers() }),
        update:  (id, d)  => axios.put(`${BASE}/pages/${id}`, d, { headers: headers() }),
        delete:  (id)     => axios.delete(`${BASE}/pages/${id}`, { headers: headers() }),
        publish: (id)     => axios.post(`${BASE}/pages/${id}/publish`, {}, { headers: headers() }),
    },
    sections: {
        create:  (pageId, data) => axios.post(`${BASE}/pages/${pageId}/sections`, data, { headers: headers() }),
        update:  (id, data)     => axios.put(`${BASE}/sections/${id}`, data, { headers: headers() }),
        delete:  (id)           => axios.delete(`${BASE}/sections/${id}`, { headers: headers() }),
        reorder: (items)        => axios.put(`${BASE}/sections/reorder`, { items }, { headers: headers() }),
    },
    elements: {
        create:      (sectionId, data) => axios.post(`${BASE}/sections/${sectionId}/elements`, data, { headers: headers() }),
        update:      (id, data)        => axios.put(`${BASE}/elements/${id}`, data, { headers: headers() }),
        delete:      (id)              => axios.delete(`${BASE}/elements/${id}`, { headers: headers() }),
        reorder:     (items)           => axios.put(`${BASE}/elements/reorder`, { items }, { headers: headers() }),
        uploadImage: (file)            => {
            const form = new FormData()
            form.append('image', file)
            return axios.post(`${BASE}/elements/upload-image`, form, {
                headers: { ...headers(), 'Content-Type': 'multipart/form-data' },
            })
        },
    },
}
