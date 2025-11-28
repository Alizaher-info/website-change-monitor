<script setup>
import { onMounted, computed } from 'vue'
import { useUrlStore } from './stores/urlStore'
import UrlList from './components/UrlList.vue'
import AddUrlForm from './components/AddUrlForm.vue'

const urlStore = useUrlStore()

const activeUrls = computed(() => {
  return urlStore.urls.filter(u => u.active).length
})

onMounted(() => {
  urlStore.fetchUrls()
})
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <!-- Professional Header -->
    <header class="bg-white border-b border-gray-200 shadow-sm">
      <div class="container mx-auto px-4 py-6">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center">
              <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
            <div>
              <h1 class="text-2xl font-bold text-gray-900">Website Change Monitor</h1>
              <p class="text-sm text-gray-500">AI-Powered Website Surveillance</p>
            </div>
          </div>
          <div class="flex items-center space-x-4">
            <div class="hidden md:flex items-center space-x-2 text-sm text-gray-500">
              <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
              <span>System Active</span>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <UrlList />
        </div>
        <div class="space-y-6">
          <AddUrlForm />
          
          <!-- Stats Card -->
          <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-4">Quick Stats</h3>
            <div class="space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-gray-600 text-sm">Monitored URLs</span>
                <span class="font-bold text-blue-600">{{ urlStore.urls.length }}</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-gray-600 text-sm">Active Checks</span>
                <span class="font-bold text-green-600">{{ activeUrls }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-gray-200 bg-white mt-16">
      <div class="container mx-auto px-4 py-6">
        <div class="flex flex-col md:flex-row items-center justify-between text-sm text-gray-500">
          <div>© 2025 Website Change Monitor • Powered by OpenAI GPT-4</div>
          <div class="flex items-center space-x-4 mt-2 md:mt-0">
            <span class="flex items-center space-x-1">
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                <path d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z"/>
              </svg>
              <span>Real-time Monitoring</span>
            </span>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<style>
body {
  margin: 0;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
}
</style>
