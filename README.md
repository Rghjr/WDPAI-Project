# AssetFix AI

System B2B dla firm serwisowych łączący panel menedżera z aplikacją mobilną technika, automatyzujący zarządzanie zgłoszeniami, planowanie tras oraz diagnostykę usterek przy wsparciu lokalnej sztucznej inteligencji.

## Funkcje

| Obszar | Co robi |
|---|---|
| Panel Menedżera (Desktop) | Zarządzanie harmonogramem, planowanie tras serwisowych oraz podgląd lokalizacji awarii na interaktywnej mapie. |
| Aplikacja Technika (Mobile) | Odbiór powiadomień, nawigacja GPS, raportowanie czasu pracy oraz bezpieczny upload protokołów PDF i zdjęć z terenu. |
| Inteligentna Diagnostyka (AI) | Analiza objawów wpisanych przez technika (model Ollama) i dopasowywanie historii z SQL w celu sugestii przyczyn i potrzebnych części. |
| Baza Wiedzy (Streaming) | Strumieniowe odtwarzanie (HTTP Range) wideo-instrukcji naprawy bezpośrednio w aplikacji dla techników. |
| Automatyzacja powiadomień | Skrypty CRON monitorujące terminy i rozsyłające automatyczne przypomnienia e-mail (obsługa przez Mailpit) o przeglądach okresowych. |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (Architektura MVC, Autorski Routing, PDO/DAO) |
| Serwer HTTP | Nginx |
| Baza danych | PostgreSQL |
| Sztuczna Inteligencja | Ollama (Local LLM) |
| Aplikacje Klienckie | C# (.NET MAUI), Leaflet JS |
| Konteneryzacja | Docker Compose |

## Szybki start
```bash
git clone https://github.com/Rghjr/WDPAI-Project.git
cd WDPAI-Project
docker compose up --build -d
```

Aplikacja: http://localhost:8080

## Struktura projektu

- `/public` — Punkt wejścia aplikacji (`index.php`), arkusze stylów (`/css`) oraz pliki interfejsu (`/views`).
- `/src` — Główny kod źródłowy backendu, logika biznesowa, autorski routing oraz modele komunikujące się z bazą danych i modelem LLM.
- `/docker/db` — Skrypty inicjalizujące bazę PostgreSQL 16 (`01-schema.sql`, `02-seed.sql`, `03-logic.sql`).
- `docker-compose.yaml` — Orkiestracja kontenerów dla aplikacji, bazy PostgreSQL, serwera Nginx oraz usług pobocznych.
- `.env.example` — Szablon niezbędnych zmiennych środowiskowych i kluczy dostępu.

## Baza danych i diagram ERD

Schemat bazy PostgreSQL 16 znajduje się w katalogu [`docker/db/`](docker/db/) i jest automatycznie ładowany przy pierwszym starcie kontenera bazy danych:
- `01-schema.sql` — typy `ENUM`, 9 tabel relacyjnych, klucze obce (`ON DELETE RESTRICT` / `SET NULL` / `CASCADE`), ograniczenia `CHECK` i indeksy.
- `02-seed.sql` — dane demonstracyjne (role `ADMIN` i `TECHNICIAN`, 8 użytkowników z hashami bcrypt, 8 klientów z GIS, 6 kategorii, 15 maszyn, 20 zgłoszeń, historia, 6 metadanych zdjęć oraz logi CRON).
- `03-logic.sql` — widoki (`v_ticket_overview`, `v_upcoming_inspections`), triggery (`trg_ticket_status_history`, `trg_ticket_sync_closed_at`, `trg_*_updated_at`) oraz funkcje (`fn_open_tickets_for_technician`, `fn_create_ticket`).

> Uwaga: przy zmianie schematu w istniejącym środowisku należy zresetować wolumen bazy danych (`docker compose down -v && docker compose up --build -d`), aby skrypty z `docker/db/` wykonały się ponownie.

```mermaid
erDiagram
    roles ||--o{ users : "has"
    users ||--o{ assets : "assigned_technician"
    users ||--o{ tickets : "reports (reported_by)"
    users ||--o{ tickets : "assigned (assigned_to)"
    users ||--o{ ticket_history : "changes"
    users ||--o{ ticket_photos : "uploads"
    clients ||--o{ assets : "owns"
    asset_categories ||--o{ assets : "classifies"
    assets ||--o{ tickets : "has"
    assets ||--o{ reminder_logs : "reminded"
    tickets ||--o{ ticket_history : "has"
    tickets ||--o{ ticket_photos : "has"

    roles {
        bigint id PK
        varchar name UK "ADMIN | TECHNICIAN"
        varchar description "nullable"
    }
    users {
        bigint id PK
        bigint role_id FK
        varchar email UK
        varchar password_hash
        varchar first_name
        varchar last_name
        varchar employee_code UK "nullable"
        varchar phone "nullable"
        varchar base_location "nullable"
        varchar avatar_path "nullable"
        boolean is_active
        timestamptz created_at
        timestamptz updated_at
    }
    clients {
        bigint id PK
        varchar name
        varchar address
        varchar city
        varchar contact_email "nullable"
        varchar contact_phone "nullable"
        numeric latitude "nullable"
        numeric longitude "nullable"
        timestamptz created_at
    }
    asset_categories {
        bigint id PK
        varchar name UK
        varchar description "nullable"
    }
    assets {
        bigint id PK
        bigint client_id FK
        bigint category_id FK
        bigint assigned_technician_id FK "nullable"
        varchar name
        varchar serial_number UK
        asset_status status "OPERATIONAL|IN_REPAIR|OUT_OF_SERVICE"
        varchar manufacturer "nullable"
        varchar model "nullable"
        smallint production_year "nullable"
        varchar udt_number "nullable"
        varchar location_details "nullable"
        date last_inspection_at "nullable"
        date next_inspection_at "nullable"
        date udt_valid_until "nullable"
        int operating_hours
        timestamptz created_at
        timestamptz updated_at
    }
    tickets {
        bigint id PK
        bigint asset_id FK
        bigint reported_by FK
        bigint assigned_to FK "nullable"
        varchar title
        text description
        ticket_priority priority "LOW|MEDIUM|HIGH|CRITICAL"
        ticket_status status "OPEN|IN_PROGRESS|RESOLVED|CLOSED"
        text ai_suggestion "nullable"
        timestamptz scheduled_for "nullable"
        timestamptz created_at
        timestamptz updated_at
        timestamptz closed_at "nullable"
    }
    ticket_history {
        bigint id PK
        bigint ticket_id FK
        bigint changed_by FK "nullable"
        ticket_status old_status "nullable"
        ticket_status new_status
        text note "nullable"
        timestamptz created_at
    }
    ticket_photos {
        bigint id PK
        bigint ticket_id FK
        bigint uploaded_by FK "nullable"
        varchar file_path
        varchar original_name
        varchar mime_type
        int size_bytes
        timestamptz created_at
    }
    reminder_logs {
        bigint id PK
        bigint asset_id FK
        date reminder_for_date
        varchar recipient_email
        reminder_status status "SENT|FAILED"
        text error_message "nullable"
        timestamptz sent_at
    }
```

## Logowanie i role

Uwierzytelnianie obsługuje `SecurityController` (`GET /login`, `POST /login`, `GET /logout`):
- Logowanie weryfikuje token CSRF oraz hasło przez `password_verify()`, a po poprawnym logowaniu wywołuje `session_regenerate_id(true)` i zapisuje w sesji `user_id`, `user_name` oraz `role`.
- Parametry ciasteczka sesyjnego ustawiane w `public/index.php`: `httponly: true`, `samesite: Lax`, `lifetime: 0`, `secure` włączane przy HTTPS.
- Wylogowanie (`/logout`) czyści `$_SESSION`, wygasza ciasteczko sesyjne, wywołuje `session_destroy()` i przekierowuje na `/login`.

Role w systemie:
- `ADMIN` — pełny dostęp do panelu, w tym rejestracja maszyn (`GET /assets/add`, `POST /assets`), lista użytkowników (`GET /admin/users`) oraz zmiana statusu dowolnego zgłoszenia (`POST /tickets/{id}`).
- `TECHNICIAN` — dostęp do tras wymagających zalogowania oraz zmiana statusu zgłoszeń przypisanych do danego technika (`POST /tickets/{id}`).

Konta demonstracyjne (zgodne z `docker/db/02-seed.sql`; wspólne hasło `AssetFix2026!`):

| Rola | Imię i nazwisko | E-mail | Hasło |
|---|---|---|---|
| `ADMIN` | Janina Wiśniewska | `admin@assetfix.ai` | `AssetFix2026!` |
| `ADMIN` | Tomasz Kaczmarek | `tomasz.kaczmarek@assetfix.ai` | `AssetFix2026!` |
| `TECHNICIAN` | Piotr Kowalski | `piotr.kowalski@assetfix.ai` | `AssetFix2026!` |
| `TECHNICIAN` | Marek Nowak | `marek.nowak@assetfix.ai` | `AssetFix2026!` |
| `TECHNICIAN` | Anna Zielińska | `anna.zielinska@assetfix.ai` | `AssetFix2026!` |
| `TECHNICIAN` | Łukasz Wójcik | `lukasz.wojcik@assetfix.ai` | `AssetFix2026!` |
| `TECHNICIAN` | Karolina Mazur | `karolina.mazur@assetfix.ai` | `AssetFix2026!` |
| `TECHNICIAN` | Dawid Lewandowski | `dawid.lewandowski@assetfix.ai` | `AssetFix2026!` |

> Konto `dawid.lewandowski@assetfix.ai` ma w seedzie `is_active = FALSE`, więc logowanie odrzuca je tym samym komunikatem co błędne hasło. Blok kont demo w widoku logowania jest ukrywany, gdy `APP_ENV=production`.

## Uwierzytelnianie i sesje

### Przepływ uwierzytelniania (Mermaid diagram)

```mermaid
flowchart TD
    subgraph Request
        A[Browser] -->|POST /login| B[public/index.php]
        B --> C[Routing]
        C --> D[SecurityController::login()]
    end
    subgraph Auth
        D --> E[Walidacja CSRF]
        E -->|fail| F[Błąd 403]
        E -->|ok| G[Walidacja danych: required, email, minLength]
        G -->|fail| H[Błędy walidacji widoku]
        G -->|ok| I[Znajdź użytkownika po e-mailu UserRepository::findAuthByEmail()]
        I -->|nieznany| J[Ten sam komunikat błędu: „E-mail lub hasło są błędne.”]
        I -->|znany| K[password_verify($hasło, $hash)]
        K -->|złe| J
        K -->|prawdziwe| L[session_regenerate_id(true)]
        L --> M[Zapisz sesję: user_id, user_name, role]
        M --> N[Ustaw ciasteczko sesyjne]
        N --> O[redirect 303 na /login?logged=1]
    end
    style D fill:#e3f2fd,stroke:#1565c0,stroke-width:2px
    style E fill:#e8f5e9,stroke:#2e7d32,stroke-width:2px
    style G fill:#e8f5e9,stroke:#2e7d32,stroke-width:2px
    style I fill:#e8f5e9,stroke:#2e7d32,stroke-width:2px
    style J fill:#ffebee,stroke:#c62828,stroke-width:2px
    style K fill:#ffebee,stroke:#c62828,stroke-width:2px
    style L fill:#e8f5e9,stroke:#2e7d32,stroke-width:2px
    style M fill:#e8f5e9,stroke:#2e7d32,stroke-width:2px
    style N fill:#e8f5e9,stroke:#2e7d32,stroke-width:2px
    style O fill:#e8f5e9,stroke:#2e7d32,stroke-width:2px
```

### Różnica między uwierzytelnianiem a autoryzacją

**Uwierzytelnianie (authentication)** to potwierdzenie tożsamości użytkownika – odpowiedź na pytanie „Kto ty jesteś?”. W kodzie realizowane jest przez:

- `SecurityController::login()` – weryfikacja CSRF i hasła przez `password_verify()`
- `UserRepository::findAuthByEmail()` – pobieranie hasha hasła z bazy po e-mailu
- `password_verify($password, $passwordHash)` – porównanie hasła z bazą

Przykład z kodu (`SecurityController.php:70-76`):
```php
$password = $_POST['password'] ?? '';
$validationErrors = $this->validationService->validate(
    ['email' => $email, 'password' => $password],
    ['email' => ['required', 'email'], 'password' => ['required', 'minLength:8']],
);
```
Jeśli walidacja przejdzie,.controller sprawdza czy użytkownik istnieje (`findCredentialsByEmail`) i czy hasło się zgadza (implizite przez `password_verify` w dalszej części akcji).

**Autoryzacja (authorization)** to przydzielenie uprawnień – odpowiedź na pytanie „Co możesz robić?”. W systemie realizowane jest przez:

- Role w bazie danych (`roles` tabela: `ADMIN`, `TECHNICIAN`)
- Sprawdzanie roli w kontrolerach (`$this->requireRole('ADMIN')` lub `$this->requireRole('TECHNICIAN')`)
- W `AppController::requireRole()` – wyrzuca 403 jeśli sesja nie ma odpowiedniej roli

Przykład z kodu (`AppController.php:81-99`):
```php
protected function requireRole(string ...$roles): void
{
    $this->requireLogin();
    $role = $_SESSION['role'] ?? null;
    if (!is_string($role) || !in_array($role, $roles, true)) {
        // 403 Forbidden
        http_response_code(403);
        // ... render forbidden view
    }
}
```

### Ciasteczko sesyjne (session.cookie)

Parametry ciasteczka ustawiane w `public/index.php` na podstawie `session_set_cookie_params()`:

| Flaga | Wartość | Opis |
|---|---|---|
| `httponly` | `true` | Ciasteczko niedostępne dla JavaScript — ochrona przed XSS |
| `samesite` | `Lax` | Ochrona przed CSRF – ciasteczko wysyłane tylko przy navigacji na tę samą stronę |
| `lifetime` | `0` (do końca sesji) | Ciasteczko sesyjne – usuwane przy zamknięciu przeglądarki |
| `secure` | `włączone przy HTTPS` | Ciasteczko transmitowane tylko przez szyfrowane połączenie |

W pliku `public/index.php` (`line 339-351`) ustawiane są:
```php
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $cookieParameters['path'],
    'domain' => $cookieParameters['domain'],
    'secure' => $cookieParameters['secure'],
    'httponly' => $cookieParameters['httponly'],
    'samesite' => $cookieParameters['samesite'] ?? 'Lax',
]);
```

### Wylogowanie (POST + CSRF)

Ścieżka `GET /logout` kończy się błędem 405 (metoda niedozwolona). Wylogowanie wymaga wpisania tokenu CSRF:

1. Użytkownik wysyła `POST /logout` z tokenem CSRF z sesji
2. `SecurityController::logout()` weryfikuje token przez `validateCsrfOrFail()`
3. Przy poprawnym tokenie:
   - `$_SESSION` czyszczy (`$_SESSION = []`)
   - Ciasteczko sesyjne wygasa (`setcookie(..., time() - 42000)`)
   - `session_destroy()` kończy sesję
   - Przekierowuje na `/login` z komunikatem o wylogowaniu

### Limit prób, timeout i audyt

**LoginThrottle** ( `src/Service/LoginThrottle.php` ):
- Maksymalnie 5 nieudanych prób w oknie 15 minut (`MAX_ATTEMPTS = 5`, `WINDOW_MINUTES = 15`)
- 5. próba zwraca odpowiedź HTTP 429 z nagłówkiem `Retry-After: 15`
- Po upływie okna 15 minut licznik resetuje się i kolejne próby są akceptowane
- Po成功的logowaniu blokada znika i próby policzone są znowu od zera

**Audit** – każde zdarzenie logowania/rejestracji/blokady zapisywane jest przez `AuditService` do tabeli `audit_log`:
- `login_success` – udane logowanie
- `login_failed` – nieudane logowanie (zły password, nieznany email, nieaktywne konto)
- `lockout` – blokada konta po przekroczeniu próby
- `register` – rejestracja nowego konta

### Świadomie pominięte funkcje (roadmapa)

Poniższe funkcje są celowo odkładane na później lub nie są w zakresie obecnego projektu:

- **Reset hasła mailem** – wymagałoby panelu konfiguracyjnego mailowego, tokenów bezpieczeństwa i bazy użytkowników z polem `reset_token`
- **Potwierdzenie e-maila** – wymagałoby dodatkowej tabeli weryfikacyjnych tokenów i aktywacji konta
- **Rola `USER` zastąpiona rolą `CLIENT`** – w bazie aktualnie występują role `ADMIN` i `TECHNICIAN`; nazwa `USER` (domyślna przy rejestracji) mapowana jest na `INACTIVE` w momencie rejestracji (`SecurityController.php:158`), ale nie jest jeszcze eksponowana jako osobna rola uprawnień w trasach

### Komunikacja z backendem (planowane)

- Obecnie wszystkie zmiany stanu odbywają się przez przekierowania (HTML forms)
- Planowane jest dodanie endpointów JSON obsługujących `Fetch API` z odpowiedziami `200/400/401/429`

## Trasy aplikacji (`public/index.php`)

| Metoda | Ścieżka | Kontroler i akcja | Dostęp |
|---|---|---|---|
| `GET` | `/` | `DefaultController::index` | Zalogowany |
| `GET` | `/tickets` | `TicketController::index` | Publiczny |
| `GET` | `/tickets/add` | `TicketController::add` | Zalogowany |
| `POST` | `/tickets/add` | `TicketController::store` | Zalogowany |
| `GET` | `/tickets/{id}` | `TicketController::show` | Publiczny |
| `POST` | `/tickets/{id}` | `TicketController::updateStatus` | `ADMIN` lub przypisany `TECHNICIAN` |
| `GET` | `/assets` | `AssetController::index` | Zalogowany |
| `GET` | `/assets/add` | `AssetController::add` | `ADMIN` |
| `POST` | `/assets` | `AssetController::store` | `ADMIN` |
| `GET` | `/assets/{id}` | `AssetController::show` | Zalogowany |
| `GET` | `/map` | `DispatchController::map` | Zalogowany |
| `GET` | `/schedule` | `DispatchController::schedule` | Zalogowany |
| `GET` | `/maintenance` | `DispatchController::schedule` | Zalogowany |
| `GET` | `/diagnostics` | `DiagnosticController::index` | Zalogowany |
| `GET` | `/admin/users` | `UserController::index` | `ADMIN` |
| `GET` | `/profile` | `UserController::profile` | Zalogowany |
| `GET` | `/login` | `SecurityController::login` | Publiczny |
| `POST` | `/login` | `SecurityController::login` | Publiczny |
| `GET` | `/logout` | `SecurityController::logout` | Publiczny |

## Czego jeszcze nie ma

- **Testy jednostkowe** — brak skonfigurowanych testów (np. PHPUnit).
- **PHPMailer** — brak integracji wysyłki wiadomości e-mail przez SMTP.
- **Upload plików** — brak obsługi przesyłania zdjęć/załączników z formularzy.
- **CRON** — brak cyklicznych skryptów przypomnień i zadań w tle.
- **Fetch API** — brak asynchronicznej komunikacji JS z backendem (JSON).

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Strzępek Krystian — Architektura backendu w oparciu o PHP MVC, konteneryzacja środowiska (Docker), integracja modelu językowego Ollama, budowa widoków responsywnych oraz konfiguracja bazy danych i routingu.
