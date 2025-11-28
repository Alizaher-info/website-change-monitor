<script setup>
import { ref } from 'vue'
import { useUrlStore } from '../stores/urlStore'

const urlStore = useUrlStore()
const showHistory = ref(null)
const historyData = ref(null)
const crawling = ref({})

async function handleCrawl(url) {
  if (crawling.value[url.id]) return
  
  crawling.value[url.id] = true
  try {
    const result = await urlStore.crawlUrl(url.id)
    
    if (result.changeDetection) {
      alert(`✅ Änderungen erkannt!\n\n${result.changeDetection.description}`)
    } else if (!result.crawl.hasChanges) {
      alert('ℹ️ Kein vorheriger Crawl zum Vergleichen vorhanden.')
    } else {
      alert('✅ Crawl erfolgreich! Keine Änderungen erkannt.')
    }
  } catch (err) {
    alert(`❌ Crawl fehlgeschlagen: ${err.message}`)
  } finally {
    crawling.value[url.id] = false
  }
}

async function handleDelete(url) {
  if (!confirm(`URL "${url.name}" wirklich löschen?`)) return
  
  try {
    await urlStore.deleteUrl(url.id)
  } catch (err) {
    alert(`❌ Löschen fehlgeschlagen: ${err.message}`)
  }
}

async function showUrlHistory(url) {
  try {
    historyData.value = await urlStore.getHistory(url.id)
    showHistory.value = url.id
  } catch (err) {
    alert(`❌ Historie konnte nicht geladen werden: ${err.message}`)
  }
}

function formatDate(dateString) {
  if (!dateString) return '-'
  return new Date(dateString).toLocaleString('de-DE')
}
</script>

<template>
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <!-- Card Header -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 px-6 py-4 border-b border-gray-200">
      <h2 class="text-xl font-bold text-gray-800 flex items-center">
        <svg class="w-5 h-5 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
        </svg>
        Monitored URLs
      </h2>
    </div>

    <!-- Loading State -->
    <div v-if="urlStore.loading && urlStore.urls.length === 0" class="px-6 py-12 text-center">
      <div class="inline-flex items-center justify-center w-16 h-16 mb-4">
        <div class="w-16 h-16 border-4 border-blue-200 border-t-blue-600 rounded-full animate-spin"></div>
      </div>
      <p class="text-gray-500 font-medium">Loading monitored websites...</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="urlStore.urls.length === 0" class="px-6 py-12 text-center">
      <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gray-100 mb-4">
        <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
      </div>
      <h3 class="text-lg font-semibold text-gray-700 mb-2">No URLs Monitored</h3>
      <p class="text-gray-500 max-w-sm mx-auto">Add your first URL using the form on the right to start monitoring website changes.</p>
    </div>

    <!-- URL List -->
    <div v-else class="divide-y divide-gray-100">
      <div v-for="url in urlStore.urls" :key="url.id" 
           class="px-6 py-5 hover:bg-gray-50 transition-colors duration-150">
        <div class="flex items-start justify-between">
          <!-- URL Info -->
          <div class="flex-1 min-w-0 pr-4">
            <div class="flex items-center space-x-3 mb-2">
              <h3 class="text-lg font-semibold text-gray-900 truncate">
                {{ url.name }}
              </h3>
              <span v-if="url.active" 
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                <span class="w-1.5 h-1.5 bg-green-500 rounded-full mr-1.5"></span>
                Active
              </span>
              <span v-else 
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                Paused
              </span>
            </div>
            <a :href="url.url" target="_blank" 
               class="text-sm text-blue-600 hover:text-blue-800 hover:underline font-medium inline-flex items-center group">
              {{ url.url }}
              <svg class="w-3 h-3 ml-1 opacity-0 group-hover:opacity-100 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
              </svg>
            </a>
            <p class="text-xs text-gray-500 mt-1">
              Added {{ formatDate(url.createdAt) }}
            </p>
          </div>

          <!-- Action Buttons -->
          <div class="flex items-center space-x-2">
            <button @click="handleCrawl(url)" 
                    :disabled="crawling[url.id]"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all duration-150 shadow-sm hover:shadow disabled:opacity-50 disabled:cursor-not-allowed">
              <svg v-if="!crawling[url.id]" class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <div v-else class="w-4 h-4 mr-1.5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
              {{ crawling[url.id] ? 'Crawling...' : 'Crawl Now' }}
            </button>
            <button @click="showUrlHistory(url)" 
                    class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all duration-150">
              <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              History
            </button>
            <button @click="handleDelete(url)" 
                    class="inline-flex items-center px-3 py-2 border border-red-300 text-sm font-medium rounded-lg text-red-700 bg-white hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-all duration-150">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- History Modal -->
    <div v-if="showHistory !== null && historyData" 
         class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50"
         @click.self="showHistory = null">
      <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-5 text-white">
          <div class="flex items-center justify-between">
            <h3 class="text-2xl font-bold flex items-center">
              <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              Crawl History
            </h3>
            <button @click="showHistory = null" 
                    class="text-white hover:bg-white hover:bg-opacity-20 rounded-lg p-2 transition-colors">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Modal Content -->
        <div class="overflow-y-auto max-h-[calc(90vh-88px)]">
          <div v-if="historyData.crawlResults.length === 0" class="px-6 py-12 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">
              <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <p class="text-gray-500">No crawl history available yet.</p>
          </div>

          <div v-else class="divide-y divide-gray-200">
            <div v-for="(crawl, index) in historyData.crawlResults" :key="crawl.id" 
                 class="px-6 py-5 hover:bg-gray-50 transition-colors">
              <div class="flex items-start justify-between mb-3">
                <div class="flex items-center space-x-3">
                  <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 text-blue-700 font-bold text-sm">
                    {{ historyData.crawlResults.length - index }}
                  </div>
                  <div>
                    <p class="text-sm font-semibold text-gray-900">
                      {{ formatDate(crawl.crawledAt) }}
                    </p>
                    <p class="text-xs text-gray-500">Crawl ID: #{{ crawl.id }}</p>
                  </div>
                </div>
                <span v-if="crawl.status === 'success'" 
                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                  <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                  </svg>
                  Success
                </span>
                <span v-else 
                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                  <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                  </svg>
                  Failed
                </span>
              </div>

              <div class="grid grid-cols-2 gap-4 text-sm">
                <div class="bg-gray-50 rounded-lg p-3">
                  <p class="text-xs text-gray-500 mb-1">Content Length</p>
                  <p class="font-semibold text-gray-900">{{ crawl.contentLength }} characters</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-3">
                  <p class="text-xs text-gray-500 mb-1">HTTP Status</p>
                  <p class="font-semibold text-gray-900">{{ crawl.httpStatusCode || 'N/A' }}</p>
                </div>
              </div>

              <div v-if="crawl.errorMessage" class="mt-3 bg-red-50 rounded-lg p-4 border border-red-200">
                <p class="text-sm text-red-700">{{ crawl.errorMessage }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
