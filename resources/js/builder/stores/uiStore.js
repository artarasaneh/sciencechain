import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useUiStore = defineStore('ui', () => {
    const selectedElementId = ref(null)
    const selectedSectionId = ref(null)
    const previewMode = ref('desktop') // desktop | tablet | mobile
    const isSaving = ref(false)
    const lastSaved = ref(null)

    function selectElement(id) {
        selectedElementId.value = id
        selectedSectionId.value = null
    }

    function selectSection(id) {
        selectedSectionId.value = id
        selectedElementId.value = null
    }

    function clearSelection() {
        selectedElementId.value = null
        selectedSectionId.value = null
    }

    function setPreviewMode(mode) {
        previewMode.value = mode
    }

    function setSaving(val) {
        isSaving.value = val
        if (!val) lastSaved.value = new Date()
    }

    return {
        selectedElementId,
        selectedSectionId,
        previewMode,
        isSaving,
        lastSaved,
        selectElement,
        selectSection,
        clearSelection,
        setPreviewMode,
        setSaving,
    }
})
