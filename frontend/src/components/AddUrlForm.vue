<script setup>
import { ref } from 'vue'
import { useUrlStore } from '../stores/urlStore'

const urlStore = useUrlStore()

const form = ref({
  url: '',
  name: '',
  active: true
})

const submitting = ref(false)
const successMessage = ref('')

async function handleSubmit() {
  if (!form.value.url || !form.value.name) {
    alert('Bitte URL und Name angeben!')
    return
  }

  submitting.value = true
  successMessage.value = ''

  try {
    await urlStore.addUrl(form.value)
    
    // Reset form
    form.value = { url: '', name: '', active: true }
    successMessage.value = '✅ URL erfolgreich hinzugefügt!'
    
    setTimeout(() => {
      successMessage.value = ''
    }, 3000)
  } catch (err) {
    alert(`❌ Fehler: ${urlStore.error}`)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <!-- Card Header -->
    <div class="bg-gradient-to-r from-green-50 to-emerald-50 px-6 py-4 border-b border-gray-200">
      <h2 class="text-xl font-bold text-gray-800 flex items-center">
        <svg class="w-5 h-5 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
        </svg>
        Add New URL
      </h2>
    </div>

    <!-- Form -->
    <form @submit.prevent="handleSubmit" class="p-6 space-y-5">
      <!-- URL Input -->
      <div>
        <label for="url" class="block text-sm font-semibold text-gray-700 mb-2">
          Website URL
        </label>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
            </svg>
          </div>
          <input 
            type="url" 
            id="url" 
            v-model="form.url" 
            required
            placeholder="https://example.com"
            class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-sm"
          />
        </div>
      </div>

      <!-- Name Input -->
      <div>
        <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">
          Display Name
        </label>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
            </svg>
          </div>
          <input 
            type="text" 
            id="name" 
            v-model="form.name" 
            required
            placeholder="My Website"
            class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-sm"
          />
        </div>
      </div>

      <!-- Active Checkbox -->
      <div class="flex items-center bg-gray-50 rounded-lg p-4 border border-gray-200">
        <input 
          type="checkbox" 
          id="active" 
          v-model="form.active"
          class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded cursor-pointer"
        />
        <label for="active" class="ml-3 flex-1 cursor-pointer">
          <span class="block text-sm font-semibold text-gray-700">Enable Monitoring</span>
          <span class="block text-xs text-gray-500 mt-0.5">Start monitoring this URL immediately</span>
        </label>
        <div v-if="form.active" class="ml-2">
          <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
            <span class="w-1.5 h-1.5 bg-green-500 rounded-full mr-1.5 animate-pulse"></span>
            Active
          </span>
        </div>
      </div>

      <!-- Success Message -->
      <div v-if="successMessage" class="bg-green-50 border-l-4 border-green-500 rounded-r-lg p-4">
        <div class="flex items-center">
          <svg class="w-5 h-5 text-green-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
          </svg>
          <p class="text-sm font-medium text-green-800">{{ successMessage }}</p>
        </div>
      </div>

      <!-- Error Message -->
      <div v-if="urlStore.error" class="bg-red-50 border-l-4 border-red-500 rounded-r-lg p-4">
        <div class="flex items-start">
          <svg class="w-5 h-5 text-red-500 mt-0.5 mr-3" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
          </svg>
          <p class="text-sm text-red-700">{{ urlStore.error }}</p>
        </div>
      </div>

      <!-- Submit Button -->
      <button 
        type="submit" 
        :disabled="submitting"
        class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold py-3 px-4 rounded-lg transition-all duration-150 shadow-sm hover:shadow-md disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center space-x-2"
      >
        <svg v-if="!submitting" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
        </svg>
        <div v-else class="w-5 h-5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
        <span>{{ submitting ? 'Adding URL...' : 'Add to Monitor' }}</span>
      </button>
    </form>

    <!-- Info Card -->
    <div class="px-6 py-4 bg-gradient-to-r from-blue-50 to-indigo-50 border-t border-gray-200">
      <div class="flex items-start space-x-3">
        <svg class="w-5 h-5 text-blue-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
        </svg>
        <div class="text-xs text-gray-600 space-y-1">
          <p><strong class="font-semibold text-gray-800">Quick Tips:</strong></p>
          <ul class="list-disc list-inside space-y-0.5 ml-2">
            <li>Click "Crawl Now" after adding to start the first analysis</li>
            <li>AI comparison works from the 2nd crawl onwards</li>
            <li>Ensure <code class="bg-white px-1 py-0.5 rounded text-xs">OPENAI_API_KEY</code> is set in backend/.env</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</template>
