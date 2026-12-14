# Arquitectura Actual — Punto Exacto API (Backend Laravel)

> Revisión de solo lectura. Fecha: 2026-12-10.  
> No se modificó ningún archivo del proyecto.

---

## 1. Stack y versiones

### Backend (PHP / Laravel)

| Paquete | Versión | Rol |
|---------|---------|-----|
| PHP | ^8.3 | Lenguaje |
| laravel/framework | ^13.7 | Framework principal |
| laravel/fortify | ^1.37.2 | Autenticación (login, 2FA, passkeys, reset) |
| laravel/wayfinder | ^0.1.14 | Generación de helpers de rutas para TypeScript |
| spatie/laravel-permission | ^8.0 | RBAC (roles y permisos) |
| inertiajs/inertia-laravel | ^3.0 | Integración SPA con Vue |
| doctrine/dbal | ^4.4 | Migraciones avanzadas |
| laravel/sail | ^1.53 | Docker para desarrollo |
| pestphp/pest | ^4.7 | Testing |
| laravel/pint | ^1.27 | Formateador de código |

### Frontend (Vue / TypeScript)

| Paquete | Versión | Rol |
|---------|---------|-----|
| vue | ^3.5.13 | Framework JS |
| @inertiajs/vue3 | ^3.0.0 | SPA con SSR opcional |
| tailwindcss | ^4.1.1 | Estilos utilitarios |
| vite | ^8.0.0 | Bundler |
| typescript | ^5.2.2 | Tipado estático |
| reka-ui | ^2.9.8 | Librería de componentes UI |
| apexcharts / vue3-apexcharts | ^6.7.0 | Gráficas del dashboard |
| leaflet | ^1.9.4 | Mapas interactivos |
| vue-sonner | ^2.0.9 | Notificaciones toast |

### Base de datos

- **Driver por defecto**: SQLite (`.env` → `DB_CONNECTION=sqlite`)
- **Driver de producción**: PostgreSQL (requiere extensión `unaccent`, habilitada en la migración `2026_09_03_151233_enable_unaccent_extension.php`)
- **Caché**: Database (tabla `cache`)
- **Sesiones**: Database (tabla `sessions`)
- **Colas**: Database (tabla `jobs`)

### Variables de entorno relevantes (solo nombres, sin valores)

`APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`,  
`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`,  
`SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`,  
`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`,  
`AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`,  
`REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`,  
`VITE_APP_NAME`

---

## 2. Árbol de carpetas

```
app/
├── Actions/Fortify/
│   ├── CreateNewUser.php           # Lógica de creación de usuario vía Fortify
│   └── ResetUserPassword.php       # Lógica de restablecimiento de contraseña
├── Concerns/
│   ├── PasswordValidationRules.php # Trait con reglas de validación de contraseña
│   └── ProfileValidationRules.php  # Trait con reglas de validación de perfil
├── Http/
│   ├── Controllers/
│   │   ├── Api/                    # 16 controladores REST para la app móvil y el panel
│   │   │   ├── AiController.php
│   │   │   ├── CampusController.php
│   │   │   ├── CategoryController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── DirectionsController.php
│   │   │   ├── FaqController.php
│   │   │   ├── FavoriteController.php
│   │   │   ├── KnowledgeBaseController.php
│   │   │   ├── PathController.php
│   │   │   ├── PermissionController.php
│   │   │   ├── PlaceController.php
│   │   │   ├── RatingController.php
│   │   │   ├── RoleController.php
│   │   │   ├── SearchHistoryController.php
│   │   │   ├── UserController.php
│   │   │   └── WaypointController.php
│   │   ├── Settings/               # Perfil y seguridad del usuario del panel
│   │   │   ├── ProfileController.php
│   │   │   └── SecurityController.php
│   │   └── Controller.php          # Controlador base vacío
│   ├── Middleware/
│   │   ├── HandleAppearance.php    # Tema claro/oscuro desde cookie
│   │   └── HandleInertiaRequests.php # Shared data para Inertia (usuario, permisos)
│   ├── Requests/
│   │   ├── Ai/
│   │   │   └── AiChatRequest.php   # message (2-500), campus_id (nullable)
│   │   ├── Directions/
│   │   │   └── DirectionsRequest.php # origin_lat, origin_lng, place_id
│   │   ├── Path/
│   │   │   └── StorePathRequest.php  # from/to waypoint, distance, is_bidirectional
│   │   ├── Settings/               # ProfileUpdateRequest, PasswordUpdateRequest, 2FA
│   │   ├── Waypoint/
│   │   │   └── StoreWaypointRequest.php
│   │   └── Store*/Update* requests  # Un par por cada recurso (Place, Campus, etc.)
│   └── Resources/                  # 13 recursos JSON (uno por modelo)
│       ├── CampusResource.php
│       ├── CategoryResource.php
│       ├── FaqResource.php
│       ├── FavoriteResource.php
│       ├── KnowledgeBaseResource.php
│       ├── PathResource.php
│       ├── PermissionResource.php
│       ├── PlaceResource.php
│       ├── RatingResource.php
│       ├── RoleResource.php
│       ├── SearchHistoryResource.php
│       ├── UserResource.php
│       └── WaypointResource.php
├── Models/                         # 11 modelos Eloquent
│   ├── Campus.php
│   ├── Category.php
│   ├── Faq.php
│   ├── Favorite.php
│   ├── KnowledgeBase.php
│   ├── Path.php
│   ├── Place.php
│   ├── Rating.php
│   ├── SearchHistory.php
│   ├── User.php
│   └── Waypoint.php
├── Providers/                      # Providers estándar de Laravel + Fortify
└── Services/
    ├── Ai/                         # Motor de chat/IA
    │   ├── AiChatService.php           # Orquestador del flujo completo (274 líneas)
    │   ├── AiIntentDetectorService.php # Clasificación de intención por puntaje (110)
    │   ├── AiResponseService.php       # Construcción de respuesta final (198)
    │   └── AiSearchService.php         # Búsqueda + ranking en BD (532)
    ├── Directions/                 # Rutas a pie
    │   ├── DirectionsService.php       # Coordina waypoints y pathfinding (251)
    │   └── InstructionService.php      # Genera instrucciones giro a giro (161)
    ├── Path/
    │   └── PathService.php             # CRUD de aristas del grafo (88)
    ├── Routing/                    # Algoritmos de grafo
    │   ├── GeoService.php              # Fórmula Haversine (63)
    │   ├── PathfindingService.php      # Dijkstra (199)
    │   └── WaypointFinderService.php   # Waypoint más cercano a una coordenada (59)
    ├── Waypoint/
    │   └── WaypointService.php         # CRUD de nodos del grafo
    ├── CampusService.php
    ├── CategoryService.php
    ├── DashboardService.php            # Métricas y estadísticas (347 líneas)
    ├── FaqService.php
    ├── FavoriteService.php
    ├── KnowledgeBaseService.php        # CRUD + activar/desactivar (65)
    ├── PermissionService.php
    ├── PlaceService.php
    ├── RatingService.php
    ├── RoleService.php
    ├── SearchHistoryService.php
    └── UserService.php

routes/
├── api.php          # 65 rutas API (ninguna tiene middleware auth)
├── web.php          # 13 páginas del panel (protegidas con auth + verified + permission)
├── settings.php     # Perfil y seguridad del usuario autenticado
└── console.php      # Comandos programados (vacío)

database/
├── migrations/      # 21 migraciones (ver sección 6)
├── factories/
│   └── UserFactory.php
└── seeders/         # 14 seeders (ver sección 6)

resources/js/
├── actions/         # Funciones TypeScript generadas por Wayfinder (controladores)
├── components/      # Componentes globales del shell, nav, UI
│   ├── ui/          # Librería Reka UI adaptada
│   └── shared/      # Componentes transversales (badges, etc.)
├── composables/     # Lógica Vue reutilizable
├── layouts/
│   ├── app/         # Layout principal del panel autenticado
│   ├── auth/        # Layout de login/registro
│   └── settings/    # Layout de configuración de cuenta
├── lib/             # Utilidades y helpers
├── modules/         # 12 módulos de feature (ver sección 9)
│   ├── campus/
│   ├── categories/
│   ├── dashboard/
│   ├── faqs/
│   ├── favorites/
│   ├── knowledge-base/
│   ├── places/
│   ├── ratings/
│   ├── roles/
│   ├── search-histories/
│   ├── users/
│   └── waypoints/
├── pages/           # Páginas Vue renderizadas por Inertia
├── routes/          # Helpers de rutas auto-generados por Wayfinder
└── types/           # Interfaces TypeScript del dominio
```

---

## 3. Convenciones reales del proyecto

### Lo que se cumple de forma consistente

| Aspecto | Convención |
|---------|-----------|
| Capas | Controller → Service → Model (con Request + Resource) |
| Namespace de API | `App\Http\Controllers\Api\*` |
| Namespace de servicios | `App\Services\*` (con subcarpetas por dominio: `Ai\`, `Directions\`, `Routing\`) |
| Nombre de modelos | `PascalCase` singular (`Place`, `KnowledgeBase`) |
| Nombre de tablas | `snake_case` plural (`places`, `knowledge_bases`) |
| Nombre de servicios | `PascalCase` + `Service` (`AiChatService`) |
| Nombre de requests | `Store/Update + Recurso + Request` (`StorePlaceRequest`) |
| Nombre de resources | `Recurso + Resource` (`PlaceResource`) |
| Reglas de negocio | En Services, no en Controllers |
| Permisos (web) | `recurso.accion` en minúsculas con punto (`place.create`) |
| Rutas API | Kebab-case (`knowledge-base`, `search-histories`) |
| Rutas web | Mismas que API (`/places`, `/faqs`) |

### Inconsistencias detectadas

| Ubicación | Problema |
|-----------|---------|
| `routes/api.php` | **Ninguna ruta API tiene middleware `auth`** — todas son públicas (ver sección 7). Esto es un riesgo en un servidor Linux real si se expone la API. |
| `app/Services/KnowledgeBaseService.php` | Vive en la raíz de `Services/` mientras que servicios del mismo nivel (Ai, Directions) tienen subcarpeta. Deberían estar en `Services/KnowledgeBase/`. |
| `StorePathRequest.php` | 110 líneas — es un Form Request pero contiene lógica de validación compleja (`after` hooks). Aceptable, pero llamativo. |
| Permisos de `ratings`, `favorites`, `search-histories` | Usan plural (`ratings.view`) mientras que `campus`, `place`, `category`, `faq`, `role`, `user` usan singular. No es un error grave pero rompe la uniformidad. |
| `KnowledgeBase` vs `knowledge-base` | El modelo se llama `KnowledgeBase`, la ruta web es `/knowledge-base`, el seeder `KnowledgeBaseSeeder`. Convivencia razonable, pero la carpeta de página Vue es `Knowledge-Base/` (con mayúscula), lo que puede fallar en servidores Linux case-sensitive. |
| `Search-Histories/` en pages/ | Mismo problema: directorio con guión y mayúscula (`Search-Histories/Index.vue`). En Linux puede causar un error 404 de Inertia. |

---

## 4. Mapa por funcionalidad

### Chat / IA

| Archivo | Ruta |
|---------|------|
| **Ruta API** | `POST /api/ai/chat` |
| **Controller** | `app/Http/Controllers/Api/AiController.php` → `chat(AiChatRequest): JsonResponse` |
| **Service orquestador** | `app/Services/Ai/AiChatService.php` → `chat(message, campusId)` |
| **Service intención** | `app/Services/Ai/AiIntentDetectorService.php` → `detect(message)` |
| **Service búsqueda** | `app/Services/Ai/AiSearchService.php` → `searchPlaces()`, `searchFaqs()`, `searchKnowledgeBase()`, `extractSearchTerms()` |
| **Service respuesta** | `app/Services/Ai/AiResponseService.php` → `build(faqs, kb, places, intent)` |
| **Request** | `app/Http/Requests/Ai/AiChatRequest.php` |
| **Resources usados** | `PlaceResource`, `FaqResource`, `KnowledgeBaseResource` |
| **Modelos consultados** | `Place`, `Faq`, `KnowledgeBase` |

### Lugares (Places)

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/places`, `GET/PUT/DELETE /api/places/{place}` |
| **Controller** | `app/Http/Controllers/Api/PlaceController.php` |
| **Service** | `app/Services/PlaceService.php` |
| **Requests** | `app/Http/Requests/StorePlaceRequest.php`, `UpdatePlaceRequest.php` |
| **Resource** | `app/Http/Resources/PlaceResource.php` |
| **Model** | `app/Models/Place.php` |
| **Migration** | `database/migrations/2026_06_11_171305_create_places_table.php` |
| **Migration alter** | `2026_09_03_200351_add_waypoint_id_to_places_table.php` |
| **Seeder** | `database/seeders/PlaceSeeder.php` |
| **Página Vue** | `resources/js/pages/Places/Index.vue` |
| **Módulo JS** | `resources/js/modules/places/` |
| **Ruta web panel** | `GET /places` → `permission:place.view` |

### Campus

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/campuses`, `GET/PUT/DELETE /api/campuses/{campus}` |
| **Controller** | `app/Http/Controllers/Api/CampusController.php` |
| **Service** | `app/Services/CampusService.php` |
| **Requests** | `app/Http/Requests/StoreCampusRequest.php`, `UpdateCampusRequest.php` |
| **Resource** | `app/Http/Resources/CampusResource.php` |
| **Model** | `app/Models/Campus.php` |
| **Migration** | `database/migrations/2026_06_10_183622_create_campuses_table.php` |
| **Seeder** | `database/seeders/CampusSeeder.php` |
| **Página Vue** | `resources/js/pages/Campus/Index.vue` |
| **Módulo JS** | `resources/js/modules/campus/` |
| **Ruta web panel** | `GET /campus` → `permission:campus.view` |

### Categorías

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/categories`, `GET/PUT/DELETE /api/categories/{category}` |
| **Controller** | `app/Http/Controllers/Api/CategoryController.php` |
| **Service** | `app/Services/CategoryService.php` |
| **Requests** | `app/Http/Requests/StoreCategoryRequest.php`, `UpdateCategoryRequest.php` |
| **Resource** | `app/Http/Resources/CategoryResource.php` |
| **Model** | `app/Models/Category.php` |
| **Migration** | `database/migrations/2026_06_04_161837_create_categories_table.php` |
| **Seeder** | `database/seeders/CategorySeeder.php` |
| **Página Vue** | `resources/js/pages/Categories/Index.vue` |
| **Módulo JS** | `resources/js/modules/categories/` |
| **Ruta web panel** | `GET /categories` → `permission:category.view` |

### FAQs

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/faqs`, `GET/PUT/DELETE /api/faqs/{faq}` |
| **Controller** | `app/Http/Controllers/Api/FaqController.php` |
| **Service** | `app/Services/FaqService.php` |
| **Requests** | `app/Http/Requests/StoreFaqRequest.php`, `UpdateFaqRequest.php` |
| **Resource** | `app/Http/Resources/FaqResource.php` |
| **Model** | `app/Models/Faq.php` |
| **Migration** | `database/migrations/2026_06_15_171805_create_faqs_table.php` |
| **Seeder** | `database/seeders/FaqSeeder.php` |
| **Página Vue** | `resources/js/pages/Faqs/Index.vue` |
| **Módulo JS** | `resources/js/modules/faqs/` |
| **Ruta web panel** | `GET /faqs` → `permission:faq.view` |

### Base de conocimiento (Knowledge Base)

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/knowledge-base`, `GET/PUT/DELETE /api/knowledge-base/{kb}`, `GET /api/knowledge-base-active`, `PATCH /api/knowledge-base/{kb}/activate`, `PATCH /api/knowledge-base/{kb}/deactivate` |
| **Controller** | `app/Http/Controllers/Api/KnowledgeBaseController.php` → `index`, `store`, `show`, `update`, `destroy`, `activate`, `deactivate`, `active` |
| **Service** | `app/Services/KnowledgeBaseService.php` → `getAll`, `getActive`, `create`, `update`, `delete`, `activate`, `deactivate` |
| **Requests** | `app/Http/Requests/StoreKnowledgeBaseRequest.php`, `UpdateKnowledgeBaseRequest.php` |
| **Resource** | `app/Http/Resources/KnowledgeBaseResource.php` |
| **Model** | `app/Models/KnowledgeBase.php` |
| **Migration** | `database/migrations/2026_08_05_225552_create_knowledge_bases_table.php` |
| **Seeder** | `database/seeders/KnowledgeBaseSeeder.php` |
| **Página Vue** | `resources/js/pages/Knowledge-Base/Index.vue` ⚠️ mayúscula |
| **Módulo JS** | `resources/js/modules/knowledge-base/` |
| **Ruta web panel** | `GET /knowledge-base` → `permission:knowledge-base.view` |

### Direcciones / Rutas a pie

| Archivo | Ruta |
|---------|------|
| **Ruta API** | `POST /api/directions` |
| **Controller** | `app/Http/Controllers/Api/DirectionsController.php` → `index(DirectionsRequest)` |
| **Service principal** | `app/Services/Directions/DirectionsService.php` → `getRoute(originLat, originLng, placeId)` |
| **Service instrucciones** | `app/Services/Directions/InstructionService.php` → `generateInstructions(waypoints)` |
| **Service Dijkstra** | `app/Services/Routing/PathfindingService.php` → `findShortestPath(fromId, toId)` |
| **Service geo** | `app/Services/Routing/GeoService.php` → `haversineDistance(lat1, lng1, lat2, lng2)` |
| **Service waypoint cercano** | `app/Services/Routing/WaypointFinderService.php` → `findNearest(lat, lng, campusId)` |
| **Request** | `app/Http/Requests/Directions/DirectionsRequest.php` |

### Waypoints (nodos del grafo)

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/waypoints`, `GET/PUT/DELETE /api/waypoints/{waypoint}` |
| **Controller** | `app/Http/Controllers/Api/WaypointController.php` |
| **Service** | `app/Services/Waypoint/WaypointService.php` |
| **Request** | `app/Http/Requests/Waypoint/StoreWaypointRequest.php` |
| **Resource** | `app/Http/Resources/WaypointResource.php` |
| **Model** | `app/Models/Waypoint.php` |
| **Migration** | `database/migrations/2026_09_03_200340_create_waypoints_table.php` |
| **Seeder** | `database/seeders/WaypointPathSeeder.php` |
| **Página Vue** | `resources/js/pages/Waypoints/Editor.vue` (editor visual con Leaflet) |
| **Módulo JS** | `resources/js/modules/waypoints/` |
| **Ruta web panel** | `GET /waypoints` → `permission:waypoint.view` |

### Paths (aristas del grafo)

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/paths`, `GET/PUT/DELETE /api/paths/{path}` |
| **Controller** | `app/Http/Controllers/Api/PathController.php` |
| **Service** | `app/Services/Path/PathService.php` |
| **Request** | `app/Http/Requests/Path/StorePathRequest.php` |
| **Resource** | `app/Http/Resources/PathResource.php` |
| **Model** | `app/Models/Path.php` |
| **Migration** | `database/migrations/2026_09_03_200346_create_paths_table.php` |
| **Seeder** | `database/seeders/WaypointPathSeeder.php` (comparte seeder con Waypoint) |

### Favoritos

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/favorites`, `GET/PUT/DELETE /api/favorites/{favorite}`, `DELETE /api/favorites/by-place/{placeId}` |
| **Controller** | `app/Http/Controllers/Api/FavoriteController.php` → incluye `destroyByPlace(placeId)` |
| **Service** | `app/Services/FavoriteService.php` |
| **Requests** | `app/Http/Requests/StoreFavoriteRequest.php`, `UpdateFavoriteRequest.php` |
| **Resource** | `app/Http/Resources/FavoriteResource.php` |
| **Model** | `app/Models/Favorite.php` |
| **Migrations** | `2026_07_13_212945_create_favorites_table.php`, `2026_09_16_154634_add_device_id_to_favorites_table.php` |
| **Seeder** | `database/seeders/FavoriteSeeder.php` |
| **Página Vue** | `resources/js/pages/Favorites/Index.vue` |
| **Módulo JS** | `resources/js/modules/favorites/` |
| **Ruta web panel** | `GET /favorites` → `permission:favorites.view` |

### Historial de búsqueda

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/search-histories`, `GET/PUT/DELETE /api/search-histories/{sh}`, `DELETE /api/search-histories/clear` |
| **Controller** | `app/Http/Controllers/Api/SearchHistoryController.php` → incluye `clear()` |
| **Service** | `app/Services/SearchHistoryService.php` |
| **Requests** | `app/Http/Requests/StoreSearchHistoryRequest.php`, `UpdateSearchHistoryRequest.php` |
| **Resource** | `app/Http/Resources/SearchHistoryResource.php` |
| **Model** | `app/Models/SearchHistory.php` |
| **Migrations** | `2026_07_15_221930_create_search_histories_table.php`, `2026_09_17_201538_adjust_search_histories_for_mobile_app.php` |
| **Seeder** | `database/seeders/SearchHistorySeeder.php` |
| **Página Vue** | `resources/js/pages/Search-Histories/Index.vue` ⚠️ mayúscula |
| **Módulo JS** | `resources/js/modules/search-histories/` |
| **Ruta web panel** | `GET /search-histories` → `permission:search-histories.view` |

### Valoraciones (Ratings)

| Archivo | Ruta |
|---------|------|
| **Rutas API** | `GET/POST /api/ratings`, `GET/PUT/DELETE /api/ratings/{rating}` |
| **Controller** | `app/Http/Controllers/Api/RatingController.php` |
| **Service** | `app/Services/RatingService.php` |
| **Requests** | `app/Http/Requests/StoreRatingRequest.php`, `UpdateRatingRequest.php` |
| **Resource** | `app/Http/Resources/RatingResource.php` |
| **Model** | `app/Models/Rating.php` |
| **Migrations** | `2026_07_10_163428_create_ratings_table.php`, `2026_09_11_154138_make_user_id_nullable_in_ratings_table.php` |
| **Seeder** | `database/seeders/RatingSeeder.php` |
| **Página Vue** | `resources/js/pages/Ratings/Index.vue` |
| **Módulo JS** | `resources/js/modules/ratings/` |
| **Ruta web panel** | `GET /ratings` → `permission:ratings.view` |

### Dashboard

| Archivo | Ruta |
|---------|------|
| **Ruta API** | `GET /api/dashboard` |
| **Controller** | `app/Http/Controllers/Api/DashboardController.php` |
| **Service** | `app/Services/DashboardService.php` → `getStatistics`, `getRecentSearchHistories`, `getTopRatedPlaces`, `getTopFavorites`, `getTopSearchTerms`, `getRatingsByCategory`, `getRatingsByBuilding`, `getSearchesByCategory` |
| **Página Vue** | `resources/js/pages/Dashboard/Index.vue` (con ApexCharts) |
| **Módulo JS** | `resources/js/modules/dashboard/` |
| **Ruta web panel** | `GET /dashboard` → `permission:dashboard.view` |

---

## 5. Motor del chat — flujo detallado de `/api/ai/chat`

### Diagrama de flujo

```
POST /api/ai/chat  { message, campus_id? }
         │
         ▼
AiChatRequest::authorize() → true (PÚBLICO, sin auth)
AiChatRequest::rules() → valida message (2-500 chars), campus_id (exists:campuses)
         │
         ▼
AiController::chat($request)
  └─ llama AiChatService::chat(message, campusId)
         │
    ┌────┴─────────────────────────────────────────────────────┐
    │  PASO 1: Detectar intención                               │
    │  AiIntentDetectorService::detect(message)                 │
    │    1. normalize(): Str::lower + Str::ascii + regex        │
    │    2. countMatches() por cada grupo de patrones:          │
    │       find_place  → ['donde','ubica','queda','localiz'…]  │
    │       faq         → ['pued','requisit','horario','entra'…]│
    │       institucional → ['universidad','servici','politica']│
    │    3. arsort($scores) → elige el más alto                 │
    │    4. Si score > 0 → retorna intención; si no → 'general' │
    │    Desempate: find_place > faq > institutional_information│
    └────┬─────────────────────────────────────────────────────┘
         │
    ┌────┴─────────────────────────────────────────────────────┐
    │  PASO 2: Extraer términos de búsqueda                     │
    │  AiSearchService::extractSearchTerms(message)             │
    │    1. Str::lower + Str::ascii                             │
    │    2. preg_replace elimina no-alfanuméricos               │
    │    3. preg_split por espacios                             │
    │    4. Filtra: longitud >= 3 AND no en $stopWords (61 pals)│
    │    5. array_unique                                        │
    │  Si result vacío → retorna emptyResponse inmediatamente   │
    └────┬─────────────────────────────────────────────────────┘
         │
    ┌────┴─────────────────────────────────────────────────────┐
    │  PASO 3: Buscar según intención (match)                   │
    │  find_place         → searchPlaces(terms, campusId)       │
    │  faq                → searchFaqs(terms)                   │
    │  institutional_info → searchKnowledgeBase(terms)          │
    │  general            → searchDefault (las 3 fuentes)       │
    │                                                           │
    │  Cada búsqueda usa ILIKE en PostgreSQL:                   │
    │    searchPlaces: name, description, building, floor, room │
    │    searchFaqs: question, answer                           │
    │    searchKnowledgeBase: title, content                    │
    │  LIMIT 20 por fuente                                      │
    │                                                           │
    │  Ranking después de la búsqueda:                          │
    │    rankPlaces:  name(10) > building(5) = room(5) >        │
    │                floor(3) > description(2)                  │
    │    rankFaqs:    question(5) > answer(2)                   │
    │    rankKB:      title(5) > content(2)                     │
    │                                                           │
    │  FALLBACK EN CASCADA:                                     │
    │  Si intent != 'general' AND todos vacíos                  │
    │    → reintenta con searchDefault                          │
    └────┬─────────────────────────────────────────────────────┘
         │
    ┌────┴─────────────────────────────────────────────────────┐
    │  PASO 4: Construir respuesta                              │
    │  AiResponseService::build(faqs, kb, places, intent)       │
    │    - Si todo vacío → success:false                        │
    │    - generateMessage() según intent + fuente con datos:   │
    │       find_place + places → describe ubicación del lugar  │
    │       faq + faqs         → retorna respuesta de la FAQ    │
    │       institucional + kb → retorna contenido del artículo │
    │       fallback           → prioriza FAQ > KB > Place      │
    │    - Serializa con Resources:                             │
    │       place = PlaceResource(first place)                  │
    │       faqs  = FaqResource::collection(faqs)               │
    │       kb    = KnowledgeBaseResource::collection(kb)       │
    └────┬─────────────────────────────────────────────────────┘
         │
         ▼
Respuesta JSON:
{
  "success": true|false,
  "message": "texto natural",
  "data": {
    "place": PlaceResource | null,
    "faqs": [ FaqResource, ... ],
    "knowledge_base": [ KnowledgeBaseResource, ... ],
    "intent": "find_place|faq|institutional_information|general"
  }
}
```

### Estado actual del caché

**No existe caché en el motor de chat.** No se usa `Cache::remember()` ni Redis en ningún paso de la cadena. Cada petición genera todas las consultas de nuevo.

### Puntos de extensión para nuevos intentes

Los siguientes son los lugares exactos donde se puede agregar soporte para incidencias, procedimientos y conversación de varios pasos **sin romper lo existente**:

| Punto | Archivo | Qué agregar |
|-------|---------|------------|
| **Nuevas intenciones** | `AiIntentDetectorService::detect()` + métodos `*Patterns()` | Añadir `'report_incident'`, `'get_procedure'` como nuevas claves en `$scores` y sus métodos de patrones |
| **Nueva fuente de búsqueda** | `AiSearchService.php` | Añadir `searchProcedures(terms)`, `searchIncidentTypes(terms)` con sus propios `rank*()` |
| **Enrutamiento de intención** | `AiChatService::searchByIntent()` → bloque `match` | Añadir `'report_incident' => $this->searchForIncidentFlow(terms)` |
| **Respuesta especializada** | `AiResponseService::build()` y `generateMessage()` | Añadir caso para intent `report_incident` que retorne tarjeta de inicio de flujo |
| **Estado conversacional** | No existe hoy. Crear `ConversationStateService` | Almacenar en `Cache` o tabla `conversation_states` el `device_id/user_id`, el paso actual y los datos recolectados |
| **Nuevas tarjetas de respuesta** | `AiResponseService` + Resource nuevos | `IncidentTypeResource`, `ProcedureResource` |

---

## 6. Base de datos

### Tabla por tabla

| Tabla | Columnas principales | FKs | Notas |
|-------|---------------------|-----|-------|
| `users` | id, name, email, email_verified_at, password, is_active, two_factor_secret, two_factor_recovery_codes, two_factor_confirmed_at, remember_token | — | 2FA desde migración 2025 |
| `passkeys` | id, user_id, public_key, name, last_used_at | user_id → users | Passkeys FIDO2 |
| `cache` | key, value, expiration | — | Caché de base de datos |
| `jobs` | id, queue, payload, attempts, reserved_at, available_at, created_at | — | Colas de trabajo |
| `categories` | id, name (unique), description, is_active | — | |
| `campuses` | id, name, code (unique), address, latitude, longitude, is_active | — | |
| `places` | id, campus_id, category_id, waypoint_id (nullable), name, description, building, floor, room, image, latitude, longitude, is_active | campus_id → campuses, category_id → categories, waypoint_id → waypoints | |
| `faqs` | id, category_id, question, answer, is_active | category_id → categories | |
| `permissions` | id, name, guard_name | — | Spatie |
| `roles` | id, name, guard_name | — | Spatie |
| `role_has_permissions` | permission_id, role_id | — | Spatie pivot |
| `model_has_roles` | role_id, model_type, model_id | — | Spatie pivot |
| `model_has_permissions` | permission_id, model_type, model_id | — | Spatie pivot |
| `ratings` | id, user_id (nullable), place_id, rating (0-5), comment, timestamps | user_id → users, place_id → places | user_id nullable desde sep-2026 |
| `favorites` | id, user_id (nullable), device_id (nullable), place_id, timestamps | user_id → users, place_id → places | unique(user_id, place_id); device_id añadido sep-2026 |
| `search_histories` | id, user_id (nullable), device_id (nullable), place_id (nullable), search_text, timestamps | user_id → users, place_id → places | Ajustado para móvil sep-2026 |
| `knowledge_bases` | id, title, content (TEXT), is_active, timestamps | — | |
| `waypoints` | id, campus_id, name, latitude, longitude, is_active, timestamps | campus_id → campuses | Nodos del grafo de navegación |
| `paths` | id, from_waypoint_id, to_waypoint_id, distance (FLOAT), is_bidirectional, is_active, timestamps | from_waypoint_id → waypoints, to_waypoint_id → waypoints | Aristas del grafo |

### Diagrama de relaciones resumido

```
campuses ──< places >── categories
campuses ──< waypoints ──< paths (from/to)
waypoints ──< places (waypoint_id, opcional)

places ──< ratings >── users
places ──< favorites >── users
places ──< search_histories >── users

categories ──< faqs

users >──< roles (model_has_roles)
roles >──< permissions (role_has_permissions)
```

---

## 7. Rutas

### API (`routes/api.php`) — prefijo `api.`

> **IMPORTANTE**: El archivo `routes/api.php` NO aplica ningún middleware de autenticación. Todas las 65 rutas API son accesibles sin token ni sesión.

| Método | URI | Nombre | Controlador | ¿Pública app móvil? |
|--------|-----|--------|-------------|----------------------|
| POST | `/api/ai/chat` | `api.ai.chat` | `AiController@chat` | Sí (diseñada para móvil) |
| POST | `/api/directions` | `api.directions.index` | `DirectionsController@index` | Sí |
| GET | `/api/places` | `api.places.index` | `PlaceController@index` | Sí |
| GET | `/api/places/{place}` | `api.places.show` | `PlaceController@show` | Sí |
| GET | `/api/campuses` | `api.campuses.index` | `CampusController@index` | Sí |
| GET | `/api/campuses/{campus}` | `api.campuses.show` | `CampusController@show` | Sí |
| GET | `/api/categories` | `api.categories.index` | `CategoryController@index` | Sí |
| GET | `/api/faqs` | `api.faqs.index` | `FaqController@index` | Sí |
| GET | `/api/knowledge-base-active` | `api.knowledge-base.active` | `KnowledgeBaseController@active` | Sí |
| GET | `/api/ratings` | `api.ratings.index` | `RatingController@index` | Sí |
| POST | `/api/ratings` | `api.ratings.store` | `RatingController@store` | Sí (anónima) |
| GET | `/api/favorites` | `api.favorites.index` | `FavoriteController@index` | Sí |
| POST | `/api/favorites` | `api.favorites.store` | `FavoriteController@store` | Sí (device_id) |
| DELETE | `/api/favorites/by-place/{placeId}` | `api.favorites.destroy-by-place` | `FavoriteController@destroyByPlace` | Sí |
| GET | `/api/search-histories` | `api.search-histories.index` | `SearchHistoryController@index` | Sí |
| POST | `/api/search-histories` | `api.search-histories.store` | `SearchHistoryController@store` | Sí |
| DELETE | `/api/search-histories/clear` | `api.search-histories.clear` | `SearchHistoryController@clear` | Sí |
| GET | `/api/waypoints` | `api.waypoints.index` | `WaypointController@index` | Sí |
| GET | `/api/knowledge-base` | `api.knowledge-base.index` | `KnowledgeBaseController@index` | Sí |
| GET | `/api/dashboard` | `api.dashboard.index` | `DashboardController@index` | Solo panel (sin protect) |
| POST | `/api/campuses` | `api.campuses.store` | `CampusController@store` | Sin protección ⚠️ |
| PUT/PATCH | `/api/campuses/{campus}` | `api.campuses.update` | `CampusController@update` | Sin protección ⚠️ |
| DELETE | `/api/campuses/{campus}` | `api.campuses.destroy` | `CampusController@destroy` | Sin protección ⚠️ |
| (igual para places, categories, faqs, kb, users, roles, permissions, waypoints, paths) | | | | Sin protección ⚠️ |

### Web (`routes/web.php`) — middleware `auth` + `verified`

| URI | Nombre | Middleware adicional | Componente Vue |
|-----|--------|---------------------|----------------|
| `/` | `home` | — (pública) | `Welcome` |
| `/dashboard` | `dashboard` | `permission:dashboard.view` | `Dashboard/Index` |
| `/campus` | `campuses.index` | `permission:campus.view` | `Campus/Index` |
| `/categories` | `categories.index` | `permission:category.view` | `Categories/Index` |
| `/places` | `places.index` | `permission:place.view` | `Places/Index` |
| `/faqs` | `faqs.index` | `permission:faq.view` | `Faqs/Index` |
| `/knowledge-base` | `knowledge-base.index` | `permission:knowledge-base.view` | `Knowledge-Base/Index` |
| `/roles` | `roles.index` | `permission:role.view` | `Roles/Index` |
| `/users` | `users.index` | `permission:user.view` | `Users/Index` |
| `/ratings` | `ratings.index` | `permission:ratings.view` | `Ratings/Index` |
| `/favorites` | `favorites.index` | `permission:favorites.view` | `Favorites/Index` |
| `/search-histories` | `search-histories.index` | `permission:search-histories.view` | `Search-Histories/Index` |
| `/waypoints` | `waypoints.index` | `permission:waypoint.view` | `Waypoints/Editor` |

### Settings (`routes/settings.php`) — middleware `auth` + `verified`

| URI | Acción |
|-----|--------|
| `GET/PATCH /settings/profile` | Ver y actualizar perfil |
| `DELETE /settings/profile` | Eliminar cuenta |
| `GET /settings/security` | Ver seguridad (2FA, passkeys) |
| `PUT /settings/password` | Cambiar contraseña |

---

## 8. Autenticación y autorización

### Guards

| Guard | Driver | Provider | Uso |
|-------|--------|----------|-----|
| `web` | session | Eloquent → User | Panel de administración |

No hay guard `api` ni Sanctum configurado. Las rutas `/api/*` usan el guard `web` implícitamente, pero sin ningún middleware de autenticación aplicado.

### Fortify (config/fortify.php)

Features activas:
- `Features::registration()` — Registro de usuarios
- `Features::resetPasswords()` — Restablecimiento de contraseña
- `Features::emailVerification()` — Verificación de email
- `Features::updateProfileInformation()` — Actualizar perfil
- `Features::updatePasswords()` — Cambiar contraseña
- `Features::twoFactorAuthentication()` — 2FA con TOTP + recovery codes
- Passkeys — Acceso sin contraseña (FIDO2)

### Spatie Permission — Roles y permisos

**Roles:**

| Rol | Permisos |
|-----|---------|
| `Administrador General` | Todos los permisos (29) |
| `Administrador Campus` | `campus.view`, `category.view`, `place.view`, `place.create`, `place.edit`, `faq.view`, `faq.create`, `faq.edit`, `dashboard.view` |
| `Operador` | `place.view`, `faq.view`, `dashboard.view` |

**Permisos completos (29):**

```
campus.view / .create / .edit / .delete
category.view / .create / .edit / .delete
place.view / .create / .edit / .delete
faq.view / .create / .edit / .delete
knowledge-base.view / .create / .edit / .delete
user.view / .create / .edit / .delete
role.view / .create / .edit / .delete
ratings.view / .create / .edit / .delete
favorites.view / .create / .edit / .delete
search-histories.view / .create / .edit / .delete
waypoint.view
dashboard.view
```

Nota: `waypoint` solo tiene `.view` (sin `.create/.edit/.delete`). Los módulos `ratings`, `favorites`, `search-histories` usan plural (`ratings.view`) mientras que el resto usa singular (`campus.view`).

### Endpoints sin protección

**Todos los endpoints `/api/*`** carecen de middleware de autenticación. Las mutaciones (POST/PUT/DELETE) de campus, lugares, categorías, FAQs, base de conocimiento, usuarios, roles, waypoints y paths son accesibles sin credenciales.

---

## 9. Frontend del panel (resources/js)

### Estructura

```
resources/js/
├── pages/                   # Páginas Inertia (una por ruta web)
│   ├── auth/                # Login, Register, ForgotPassword, ResetPassword, VerifyEmail, 2FA, ConfirmPassword
│   ├── Campus/Index.vue
│   ├── Categories/Index.vue
│   ├── Dashboard/
│   │   ├── Index.vue        # Dashboard principal con gráficas ApexCharts
│   │   └── Dashboard.vue    # Componente auxiliar
│   ├── Faqs/Index.vue
│   ├── Favorites/Index.vue
│   ├── Knowledge-Base/Index.vue   ⚠️ mayúscula
│   ├── Places/Index.vue
│   ├── Ratings/Index.vue
│   ├── Roles/Index.vue
│   ├── Search-Histories/Index.vue ⚠️ mayúscula
│   ├── Users/Index.vue
│   ├── Waypoints/Editor.vue
│   └── Welcome.vue
├── modules/                 # Lógica de cada feature
│   └── [modulo]/
│       ├── components/      # Componentes del módulo (formularios, tablas, diálogos)
│       ├── services/        # Llamadas a la API (axios-like via Inertia/useHttp)
│       └── types/           # Interfaces TypeScript del módulo
├── components/
│   ├── ui/                  # Reka UI: Button, Dialog, Input, Table, Badge, etc.
│   └── shared/              # AppHeader, AppSidebar, NavMain, NavFooter, Breadcrumbs, etc.
├── layouts/
│   ├── app/AppLayout.vue    # Layout autenticado con sidebar
│   ├── auth/AuthLayout.vue  # Layout de login
│   └── settings/            # Layout de configuración
├── composables/             # Hooks Vue reutilizables
├── types/
│   └── navigation.ts        # Tipos para la navegación del sidebar
├── actions/                 # Wayfinder: funciones TS para controladores
└── routes/                  # Wayfinder: funciones TS para rutas nombradas
```

### Patrón de un módulo típico (ej. `modules/places/`)

```
modules/places/
├── components/
│   ├── PlaceTable.vue       # Tabla con paginación y acciones
│   ├── PlaceForm.vue        # Formulario create/edit en Dialog
│   └── PlaceDeleteDialog.vue
├── services/
│   └── placeService.ts      # Llama a las rutas API usando Wayfinder + useHttp/router
└── types/
    └── place.ts             # interface Place { id, name, campus_id, ... }
```

### Cómo se hacen las llamadas a la API

El panel usa **Inertia v3** para todo. Las llamadas a la API se realizan de dos formas:

1. **Visitas Inertia** (`router.get/post/put/delete`): para operaciones CRUD que redirigen o recargan la página.
2. **`useHttp`** (Inertia v3): para peticiones XHR sin recarga de página (ej. activar/desactivar un registro, limpiar historial).

Las URLs se generan con las funciones de **Wayfinder** importadas desde `@/actions/` y `@/routes/`.

---

## 10. Pruebas existentes

| Archivo | Qué cubre |
|---------|----------|
| `tests/Feature/Auth/AuthenticationTest.php` | Login correcto e incorrecto |
| `tests/Feature/Auth/RegistrationTest.php` | Registro de nuevo usuario |
| `tests/Feature/Auth/EmailVerificationTest.php` | Envío y verificación del email |
| `tests/Feature/Auth/PasswordResetTest.php` | Solicitud y uso de enlace de reset |
| `tests/Feature/Auth/PasswordConfirmationTest.php` | Confirmación de contraseña en acción sensible |
| `tests/Feature/Auth/TwoFactorChallengeTest.php` | Desafío 2FA con código TOTP |
| `tests/Feature/Auth/VerificationNotificationTest.php` | Reenvío de email de verificación |
| `tests/Feature/Settings/ProfileUpdateTest.php` | Cambio de nombre y email |
| `tests/Feature/Settings/SecurityTest.php` | Cambio de contraseña y configuración 2FA |
| `tests/Feature/DashboardTest.php` | Acceso al dashboard con y sin permiso |
| `tests/Feature/ExampleTest.php` | Plantilla de ejemplo |
| `tests/Unit/ExampleTest.php` | Plantilla de ejemplo |

**Cobertura ausente**: No existen tests para el motor de chat/IA, el servicio de direcciones, Dijkstra, los endpoints CRUD de la API, ni para los módulos de favoritos, valoraciones o historial de búsqueda.

---

## 11. Deuda técnica

### Archivos grandes (> 300 líneas)

| Archivo | Líneas | Problema |
|---------|--------|---------|
| `app/Services/Ai/AiSearchService.php` | 532 | Concentra búsqueda, tokenización, ranking y stop words. Podría separarse en `TokenizerService` + `RankerService`. Hoy es manejable pero crecerá al agregar nuevas fuentes. |
| `app/Services/DashboardService.php` | 347 | 8 métodos de consulta independientes. Considerarlo aceptable o dividir en un `DashboardQueryRepository`. |

### Archivos entre 200-300 líneas

| Archivo | Líneas |
|---------|--------|
| `app/Services/Ai/AiChatService.php` | 274 |
| `app/Services/Directions/DirectionsService.php` | 251 |

### Riesgos de despliegue en Linux (case-sensitive)

| Ruta en el código | Problema |
|-------------------|---------|
| `resources/js/pages/Knowledge-Base/Index.vue` | Directorio con mayúscula `K` y `B`. Si Vite o el servidor resuelve la ruta en minúsculas, fallará. |
| `resources/js/pages/Search-Histories/Index.vue` | Mismo problema: `S` y `H` en mayúscula. |
| `Inertia::render('Knowledge-Base/Index')` en web.php | Debe coincidir exactamente con el nombre del archivo en disco. |

### API completamente sin autenticación

El archivo `routes/api.php` no tiene **ningún** middleware de autenticación. Esto significa que:
- Cualquier persona puede crear, editar o borrar campus, lugares, FAQs, base de conocimiento, usuarios y roles.
- El endpoint `/api/dashboard` expone estadísticas de uso sin restricción.
- Hoy esto puede funcionar porque la API no está expuesta públicamente, pero es un riesgo al desplegar.

### ILIKE: dependencia exclusiva de PostgreSQL

`AiSearchService` y potencialmente otros servicios usan `ILIKE` directamente en las consultas. `ILIKE` **no existe en SQLite** (el driver por defecto en `.env`). Si se ejecutan tests o se desarrolla con SQLite, las búsquedas del chat fallarán silenciosamente o lanzarán excepción. No hay abstracción ni fallback `LIKE`.

### Stop words y patrones de intención en código

Los 61 stop words (`AiSearchService::$stopWords`) y los patrones de intención (`AiIntentDetectorService::findPlacePatterns()` etc.) están hardcodeados en PHP. Agregar nuevas palabras requiere modificar y redesplegar el código. Para el módulo de Incidencias, esto se multiplica.

### Ausencia de caché

No hay ningún `Cache::remember()` en servicios críticos. Las peticiones al chat ejecutan entre 1 y 3 consultas SQL con `ILIKE` en texto libre en cada llamada. El servicio de Dijkstra reconstruye el grafo desde BD en cada petición de direcciones.

### Dijkstra sin límites de seguridad

`PathfindingService` no tiene un límite de iteraciones ni protección contra grafos malformados (ciclos no ponderados, waypoints huérfanos). Un campus con waypoints desconectados podría causar bucle infinito o memoria excesiva.

### Nomenclatura inconsistente de permisos

Módulos de singular: `campus.view`, `place.view`, `role.view`  
Módulos de plural: `ratings.view`, `favorites.view`, `search-histories.view`  
Esto afecta el seeder, el middleware `permission:`, y los `@can` del frontend.

### Falta de paginación en el chat

`AiSearchService` hace `->limit(20)` pero retorna **un solo lugar** en la respuesta. Los otros 19 resultados se calculan pero se descartan. No hay paginación de FAQs ni de artículos de KB en la respuesta del chat.

### Tests limitados al módulo de autenticación

Los 11 tests existentes cubren solo autenticación y configuración de cuenta. No hay tests para el núcleo del negocio: chat, rutas, waypoints, ni ningún endpoint de la API.

---

## Problemas de organización que dificultan mantener el proyecto

Ordenados por impacto:

1. **Ninguna ruta API está protegida** — Es el riesgo más alto. Antes de cualquier despliegue real hay que decidir y aplicar la estrategia de autenticación para la API (Sanctum, guard `api`, o rutas separadas).

2. **ILIKE en SQLite** — Los tests locales no pueden verificar el motor de búsqueda porque `ILIKE` no existe en SQLite. Fuerza a usar PostgreSQL en desarrollo o a no tener confianza en los tests.

3. **Directorios Vue con mayúsculas y guiones** — `Knowledge-Base/` y `Search-Histories/` fallarán en Linux. Deben normalizarse a `knowledge-base/` o `KnowledgeBase/` de forma consistente.

4. **Sin tests del núcleo** — El motor de chat, Dijkstra y los endpoints CRUD no tienen cobertura. Un refactor o extensión (ej. Incidencias) no tiene red de seguridad.

5. **Stop words y patrones de intención en PHP** — Acoplados al código. Al agregar Incidencias se agregarán más patrones y el archivo crece. Considerar una tabla de BD o config file.

6. **Sin caché en rutas críticas** — El chat y Dijkstra son los puntos de mayor carga y los que menos se beneficiarían de forzar una BD sin caché.

7. **`KnowledgeBaseService` fuera de subcarpeta** — Vive en `Services/` raíz mientras que servicios del mismo nivel usan subcarpetas (`Ai/`, `Directions/`, `Routing/`). Genera ruido al navegar el directorio.

---

## Decisiones que debo tomar antes de agregar el módulo de Incidencias

> Este informe no toma estas decisiones. Solo las enumera.

1. **¿Qué estrategia de autenticación usará la app móvil?** (Sanctum tokens, guard `api` con sesión, JWT). Esto afecta cómo se protegen los endpoints actuales y cómo se crean los nuevos.

2. **¿Las cuentas de estudiantes compartirán la tabla `users` con los administradores del panel?** ¿O irán a una tabla separada (`students`)?

3. **¿El inicio de sesión con Google (OAuth) usará Socialite, Fortify custom o un paquete externo?** ¿Se necesita vincular con cuentas institucionales existentes?

4. **¿El directorio de estudiantes importado desde Excel es de solo lectura o sincronización periódica?** ¿Quién lo gestiona y con qué frecuencia?

5. **¿El estado conversacional del flujo de incidencias se guardará en BD, en caché (Redis) o en el cliente?** ¿Qué pasa si el usuario abandona a mitad del flujo?

6. **¿El módulo de Incidencias comparte el endpoint `/api/ai/chat` o tendrá su propio endpoint?** ¿Cómo se distinguen las sesiones de chat del asistente de navegación y el asistente de soporte?

7. **¿Las fotos de DNI se almacenarán en S3, en disco local o en otra solución?** ¿Con qué política de retención y acceso?

8. **¿La bitácora de auditoría usará el paquete `spatie/laravel-activitylog` o una tabla propia?**

9. **¿Las áreas/oficinas tendrán sus propios usuarios administradores en Spatie Permission o se gestionarán con una relación directa?**

10. **¿Se normalizarán los nombres de directorios Vue (`Knowledge-Base/`, `Search-Histories/`) antes de agregar el nuevo módulo**, para no replicar el patrón inconsistente?

11. **¿Se cubrirán con tests los módulos existentes antes de agregar Incidencias?** La deuda de tests actual representa un riesgo alto al refactorizar el motor de chat para soportar flujos de varios pasos.

12. **¿`ILIKE` se reemplazará por una abstracción de búsqueda** (full-text search, `pg_search`, `scout`) para soportar tanto SQLite (tests) como PostgreSQL (producción)?
