import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'

const el = document.getElementById('page-builder-app')
if (el) {
    const app = createApp(App, {
        pageId: parseInt(el.dataset.pageId, 10),
    })
    app.use(createPinia())
    app.mount(el)
}
