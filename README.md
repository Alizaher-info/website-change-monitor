# 🔍 Website Change Monitor - AI-Powered Proof of Concept

Ein automatischer Website-Überwachungsdienst mit KI-gestützter Änderungserkennung durch OpenAI GPT-4.

## 🚀 Schnellstart (< 2 Minuten)

```bash
# 1. Repository klonen
git clone <your-repo-url>
cd i-gelb

# 2. OpenAI API Key in backend/.env eintragen
# Öffne backend/.env und setze:
OPENAI_API_KEY=sk-your-api-key-here

# 3. Alles starten
docker-compose up -d

# 4. Warte ~30 Sekunden, dann öffne:
# http://localhost
```

**Das war's!** 🎉 Die Anwendung läuft jetzt auf **http://localhost**

## 📋 Voraussetzungen

- **Docker Desktop** (Windows/Mac) oder Docker + Docker Compose (Linux)
- **OpenAI API Key** - Kostenlos registrieren: https://platform.openai.com/signup
  - Nach Registration: https://platform.openai.com/api-keys
  - Credits erforderlich (~$0.01 pro Crawl mit GPT-4o-mini)

## 🎯 Funktionsweise

1. **URL hinzufügen**: Im Frontend eine Website-URL mit Namen eintragen
2. **Ersten Crawl triggern**: "Crawl Now" Button klicken → Website-Content wird gespeichert
3. **Zweiten Crawl**: Nach Website-Änderung erneut crawlen
4. **KI-Analyse**: OpenAI GPT-4 vergleicht alte/neue Version und beschreibt Änderungen
5. **History ansehen**: "History" Button zeigt alle Crawls und AI-Analysen

## 🏗️ Detailliertes Setup

### Erste Verwendung

Nach `docker-compose up -d` sind die Container bereits **vollständig konfiguriert**:

✅ Backend Dependencies installiert (Composer)  
✅ Frontend Dependencies installiert (NPM)  
✅ Datenbank-Schema erstellt (Doctrine Migrations)  
✅ Nginx konfiguriert  

**Kein manuelles Setup erforderlich!**

### Manuelle Datenbank-Migration (nur bei Schema-Änderungen)

```bash
# Neue Migration erstellen
docker-compose exec backend php bin/console doctrine:migrations:diff

# Migration ausführen
docker-compose exec backend php bin/console doctrine:migrations:migrate
```

## 🧪 Tests ausführen

Das Projekt enthält **13 PHPUnit Tests** mit **25 Assertions**:

```bash
# Alle Tests ausführen
docker-compose exec backend vendor/bin/phpunit

# Nur Service Tests
docker-compose exec backend vendor/bin/phpunit tests/Service/

# Einzelner Test
docker-compose exec backend vendor/bin/phpunit tests/Service/CrawlerServiceTest.php
```

**Test Coverage:**
- ✅ `CrawlerServiceTest` - HTTP Failures, Network Errors, HTML Parsing
- ✅ `LlmServiceTest` - Fallback Mechanismus bei API-Fehlern

## 📚 API-Dokumentation

### REST Endpoints:

| Method | Endpoint | Beschreibung |
|--------|----------|--------------|
| `GET` | `/api/urls` | Alle überwachten URLs abrufen |
| `POST` | `/api/urls` | Neue URL hinzufügen |
| `DELETE` | `/api/urls/{id}` | URL löschen (inkl. Crawl-History) |
| `POST` | `/api/urls/{id}/crawl` | Crawl manuell triggern + KI-Vergleich |
| `GET` | `/api/urls/{id}/history` | Crawl-Historie mit AI-Analysen |

### Beispiel: URL crawlen

```bash
curl -X POST http://localhost/api/urls/1/crawl
```

**Response:**
```json
{
  "crawl": {
    "id": 2,
    "status": "success",
    "contentLength": 1543,
    "crawledAt": "2025-11-28T10:30:00+00:00"
  },
  "changeDetection": {
    "id": 1,
    "description": "Die Website wurde um einen neuen Blog-Artikel erweitert...",
    "detectedAt": "2025-11-28T10:30:01+00:00"
  }
}
```

## 🛠️ Technologie-Stack

### Backend
- **PHP 8.2** mit **Symfony 6.4** Framework
- **Doctrine ORM 2.20** mit SQLite (file-based database)
- **Symfony HTTP Client** + **DomCrawler** für Website-Crawling
- **OpenAI PHP SDK** für GPT-4o-mini Integration
- **PHPUnit 10.5** für Testing

### Frontend
- **Vue 3.4** mit Composition API
- **Vite 5.4** (ultraschneller Build)
- **Pinia 2.1** für State Management
- **TailwindCSS 3.4** für Professional UI
- **Axios 1.6** für HTTP Requests

### Infrastructure
- **Docker Compose** Multi-Container Setup
- **Nginx Alpine** als Reverse Proxy (Port 80)
- **PHP 8.2-FPM** für Backend Processing
- **Node 20 Alpine** für Frontend Dev Server


### Error Handling Strategie

Das Projekt behandelt Fehler auf mehreren Ebenen, damit nichts unbemerkt schiefgeht:

#### 1. HTTP Crawling Fehler

**Wo im Code:** `backend/src/Service/CrawlerService.php`

Beim Crawlen können verschiedene Dinge schiefgehen:

**Problem 1: Website antwortet mit Fehler (404, 500, etc.)**
```php
if ($statusCode !== 200) {
    throw CrawlException::httpError($url, $statusCode);
}
```
→ Fehlermeldung: *"Failed to crawl URL 'https://example.com': HTTP 404"*

**Problem 2: Netzwerk-Probleme (Timeout, Server nicht erreichbar)**
```php
catch (\Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface $e) {
    throw CrawlException::networkError($url, $e->getMessage());
}
```
→ Fehlermeldung: *"Network error while crawling: Connection timeout"*

**Problem 3: Website liefert kaputtes HTML**
```php
catch (\Exception $e) {
    throw CrawlException::parsingError($url);
}
```
→ Fehlermeldung: *"Failed to parse content from URL"*

**Zusätzliche Absicherungen:**
```php
$response = $this->httpClient->request('GET', $url, [
    'timeout' => 30,              // Wartet max. 30 Sekunden
    'max_redirects' => 5,         // Folgt bis zu 5 Weiterleitungen
    'headers' => [
        'User-Agent' => 'Mozilla/5.0',  // Gibt sich als Browser aus
    ],
]);
```

#### 2. LLM API Fehler

**Wo im Code:** `backend/src/Service/LlmService.php`

OpenAI ist manchmal überlastet oder hat Probleme. Deshalb:

**3 Versuche mit Pausen dazwischen:**
```php
for ($attempt = 1; $attempt <= 3; $attempt++) {
    try {
        return $this->openAiClient->chat()->create(...);
    } catch (\Exception $e) {
        if ($attempt === 3) {
            // Beim 3. Fehlschlag: Fallback nutzen
            return $this->generateSimpleDiff($oldContent, $newContent);
        }
        sleep($attempt * 2); // Warte 2s, 4s, 6s
    }
}
```

**Fallback-Plan wenn OpenAI komplett ausfällt:**
- Statt KI-Analyse → Einfacher Textvergleich
- User bekommt trotzdem eine Info: *"Inhalt wurde erweitert (1200 → 1543 Zeichen)"*
- Crawl-Ergebnis wird trotzdem gespeichert!

#### 3. Controller Error Handling

**Wo im Code:** `backend/src/Controller/CrawlController.php`

Der Controller fängt alle Fehler ab und gibt verständliche JSON-Antworten:

```php
try {
    $crawlResult = $this->comparisonService->crawlAndCompare($url);
    return $this->json(['success' => true, ...], 200);
    
} catch (\App\Exception\CrawlException $e) {
    // Crawling hat nicht geklappt → HTTP 400
    return $this->json([
        'error' => 'Crawl failed',
        'message' => $e->getMessage()
    ], 400);
    
} catch (\App\Exception\LlmApiException $e) {
    // OpenAI down, aber Crawl war OK → HTTP 503
    return $this->json([
        'error' => 'LLM analysis failed',
        'fallback' => 'Simple diff was used instead'
    ], 503);
}
```

**Was passiert im Frontend:**
- Bei HTTP-Fehler: User sieht rote Error-Meldung
- Bei LLM-Fehler: User sieht Warnung, aber Crawl-Ergebnis wird trotzdem angezeigt

#### 4. Logging & Datenbank

**Wo im Code:** `backend/src/Service/CrawlerService.php`

Alle Fehler werden geloggt:
```php
$this->logger->error('HTTP error', [
    'url' => $url, 
    'status' => $statusCode
]);
```

**Und in der Datenbank gespeichert:**
- `status` = "failed"
- `errorMessage` = "HTTP 404: Not Found"
- `httpStatusCode` = 404

→ Im Frontend sieht der User in der History welche Crawls fehlgeschlagen sind und warum!

#### 5. Custom Exceptions

**Wo im Code:** `backend/src/Exception/`

Zwei eigene Exception-Klassen für klare Fehlermeldungen:
- `CrawlException.php` - Für HTTP/Network Probleme
- `LlmApiException.php` - Für OpenAI Probleme

```php
// Statt generischem "Exception" gibt's sprechende Methoden:
CrawlException::httpError($url, 404);
CrawlException::networkError($url, "Connection timeout");
CrawlException::parsingError($url);
```

**Zusammenfassung:**
- ✅ Jeder Fehlertyp wird anders behandelt (HTTP ≠ Network ≠ Parsing)
- ✅ Unterschiedliche HTTP Status Codes (400, 503, 500)
- ✅ Alle Fehler werden geloggt und gespeichert
- ✅ User sieht in der History was schiefgelaufen ist
- ✅ Bei LLM-Ausfall läuft das System trotzdem weiter (Fallback!)
- ✅ Verständliche Fehlermeldungen statt kryptischer Error-Codes

## 📦 Projekt-Struktur

```
i-gelb/
├── backend/                          # Symfony 6.4 Backend
│   ├── config/
│   │   ├── packages/                 # Bundle-Konfiguration
│   │   │   ├── doctrine.yaml         # ORM + SQLite Config
│   │   │   ├── framework.yaml        # Symfony Framework
│   │   │   └── nelmio_cors.yaml      # CORS für Frontend
│   │   ├── routes.yaml               # Route-Definitionen
│   │   └── services.yaml             # Dependency Injection
│   ├── migrations/                   # Doctrine Migrations
│   │   └── Version20251128105111.php # Initial Schema
│   ├── src/
│   │   ├── Controller/
│   │   │   ├── UrlController.php     # CRUD für URLs
│   │   │   ├── CrawlController.php   # Crawl + History Endpoints
│   │   │   └── HealthController.php  # Health Check
│   │   ├── Entity/
│   │   │   ├── Url.php               # Monitored URLs
│   │   │   ├── CrawlResult.php       # Crawl-Ergebnisse
│   │   │   └── ChangeDetection.php   # AI-Analysen
│   │   ├── Repository/               # Doctrine Repositories
│   │   ├── Service/
│   │   │   ├── CrawlerService.php    # HTTP Crawling + HTML Parsing
│   │   │   ├── LlmService.php        # OpenAI Integration + Retry
│   │   │   └── ComparisonService.php # Orchestration
│   │   └── Exception/
│   │       ├── CrawlException.php    # HTTP Crawling Errors
│   │       └── LlmApiException.php   # LLM API Errors
│   ├── tests/
│   │   └── Service/
│   │       ├── CrawlerServiceTest.php # 6 Tests (HTTP Failures)
│   │       └── LlmServiceTest.php     # 7 Tests (Fallback Logic)
│   ├── var/
│   │   └── database.sqlite           # SQLite Database (gitignored)
│   ├── composer.json                 # PHP Dependencies
│   ├── phpunit.xml.dist              # PHPUnit Config
│   └── Dockerfile                    # PHP 8.2-FPM Image
├── frontend/                         # Vue 3 Frontend
│   ├── src/
│   │   ├── components/
│   │   │   ├── UrlList.vue           # URL-Liste + History Modal
│   │   │   └── AddUrlForm.vue        # URL hinzufügen
│   │   ├── stores/
│   │   │   └── urlStore.js           # Pinia State Management
│   │   ├── assets/
│   │   │   └── style.css             # TailwindCSS Animations
│   │   ├── App.vue                   # Root Component
│   │   └── main.js                   # Vue App Initialisierung
│   ├── package.json                  # NPM Dependencies
│   ├── vite.config.js                # Vite Build Config
│   ├── tailwind.config.js            # TailwindCSS Config
│   └── Dockerfile                    # Node 20 Alpine Image
├── nginx/
│   └── nginx.conf                    # Reverse Proxy Config
├── docker-compose.yml                # Multi-Container Orchestrierung
├── .env.example                      # Environment Template
└── README.md                         # Diese Datei
```

## 🤖 KI-Nutzung

Dieses Projekt wurde mit **GitHub Copilot** und **Claude Sonnet 4.5** entwickelt. Die KI unterstützte in drei Hauptbereichen:

**1. Code-Beschleunigung:**
- Boilerplate-Generierung (Docker Setup, Symfony Entities, Vue Components)
- Implementierung von Best Practices (Retry-Logic mit exponential backoff, Error Handling)
- PHPUnit Tests mit MockHttpClient-Setup

**2. Debugging:**
- API Platform 404-Fehler: KI debuggte Nginx-Konfiguration über 7 Iterationen
- PHPUnit Test-Failures: Korrektur von Exception-Expectations

**3. UI-Verbesserung:**
- Transformation von simplem HTML zu professionellem TailwindCSS Design
- Hinzufügen von Gradients, Icons, Animations und Full-Screen History Modal


## 📄 Lizenz

Proprietary - Proof of Concept für Bewerbungsprozess
