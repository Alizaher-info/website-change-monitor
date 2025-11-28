import { defineStore } from 'pinia'
import { ref } from 'vue'
import axios from 'axios'

const API_URL = 'http://localhost/api'

export const useUrlStore = defineStore('urls', () => {
  const urls = ref([])
  const loading = ref(false)
  const error = ref(null)

  async function fetchUrls() {
    loading.value = true
    error.value = null
    try {
      const response = await axios.get(`${API_URL}/urls`)
      urls.value = response.data['hydra:member'] || []
    } catch (err) {
      error.value = err.message
      console.error('Failed to fetch URLs:', err)
    } finally {
      loading.value = false
    }
  }

  async function addUrl(urlData) {
    loading.value = true
    error.value = null
    try {
      const response = await axios.post(`${API_URL}/urls`, urlData)
      urls.value.push(response.data)
      return response.data
    } catch (err) {
      error.value = err.response?.data?.error || err.message
      throw err
    } finally {
      loading.value = false
    }
  }

  async function deleteUrl(id) {
    loading.value = true
    error.value = null
    try {
      await axios.delete(`${API_URL}/urls/${id}`)
      urls.value = urls.value.filter(u => u.id !== id)
    } catch (err) {
      error.value = err.message
      throw err
    } finally {
      loading.value = false
    }
  }

  async function crawlUrl(id) {
    loading.value = true
    error.value = null
    try {
      const response = await axios.post(`${API_URL}/urls/${id}/crawl`)
      
      // Update URL in list
      const index = urls.value.findIndex(u => u.id === id)
      if (index !== -1) {
        urls.value[index].lastCrawledAt = response.data.url.lastCrawledAt
      }
      
      return response.data
    } catch (err) {
      error.value = err.response?.data?.message || err.message
      throw err
    } finally {
      loading.value = false
    }
  }

  async function getHistory(id) {
    loading.value = true
    error.value = null
    try {
      const response = await axios.get(`${API_URL}/urls/${id}/history`)
      return response.data
    } catch (err) {
      error.value = err.message
      throw err
    } finally {
      loading.value = false
    }
  }

  return {
    urls,
    loading,
    error,
    fetchUrls,
    addUrl,
    deleteUrl,
    crawlUrl,
    getHistory
  }
})
