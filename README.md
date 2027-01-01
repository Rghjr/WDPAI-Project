# AssetFix AI

Aplikacja webowa B2B w PHP 8.3 dla firm serwisowych do zarządzania zgłoszeniami awarii maszyn, parkiem maszynowym, lokalizacją klientów na mapie oraz harmonogramem przeglądów.

## Funkcje

| Obszar | Co działa obecnie |
|---|---|
| Logowanie i role | Uwierzytelnianie sesyjne (`GET /login`, `POST /login`, `POST /logout`) z weryfikacją CSRF, `password_verify()`, limitem 5 nieudanych prób na parę e-mail + IP w 15 minut (`429`) oraz kontrolą ról `ADMIN`, `TECHNICIAN` i `REPORTER`. Link „Zapomniałeś hasła?” prowadzi do formularza `GET`/`POST /forgot-password`, który zawsze zwraca ten sam komunikat i dla aktywnego konta wysyła e-mailem jednorazowy link ważny godzinę (`GET`/`POST /reset-password`, nowe hasło min. 8 znaków). |
| Rejestracja | Formularz `GET`/`POST /register` z prośbą o rolę `TECHNICIAN`/`REPORTER` na górze (następnie imię, nazwisko, e-mail, hasło z potwierdzeniem; pole nazwy firmy pojawia się i jest wymagane tylko dla `REPORTERA`) z walidacją `ValidationService` i CSRF. Konto powstaje jako `PENDING` z rolą techniczną `REPORTER` i zapisaną prośbą w `requested_role` (`company_name` jest zapisywane dla `REPORTERA`, a dla `TECHNICIANA` pozostaje `NULL`); po przyjęciu (także dla istniejącego e-maila) następuje przekierowanie na `/login` z informacją o oczekiwaniu na zatwierdzenie. |
| Aktywacja kont | `ADMIN` (dyspozytor) widzi konta `PENDING` na liście `/admin/users` w osobnej sekcji oraz w kolumnie statusu konta. Karta konta (`GET /admin/users/{id}`) pokazuje dane i prośbę o rolę, a dla konta `PENDING` formularz aktywacji (`POST /admin/users/{id}/activate`, CSRF): dyspozytor wybiera prawdziwą rolę `ADMIN`, `TECHNICIAN` albo `REPORTER`. Dla `REPORTERA` wskazuje firmę z listy albo zakłada nową (pełne dane klienta z walidacją i współrzędnymi GPS), a dla `ADMIN`/`TECHNICIAN` pole firmy jest ignorowane i `client_id = NULL`. Aktywacja ustawia `account_status = 'ACTIVE'` i `is_active = TRUE` oraz wysyła e-mailem informację o możliwości logowania (z rolą i firmą dla `REPORTERA`). Na tej samej karcie dyspozytor może odrzucić konto (`POST /admin/users/{id}/reject`) z wymaganym powodem (maks. 500 znaków, CSRF): odrzucone konto dostaje `account_status = 'REJECTED'` i zapisany `rejection_reason`, nie może się zalogować (wspólny komunikat „Nieprawidłowy e-mail lub hasło.”), a powód trafia e-mailem. Gdy wysyłka e-maila zawiedzie, decyzja zostaje zapisana, a karta pokazuje błąd poczty. |
| API użytkowników | `GET /api/users` zwraca dla roli `ADMIN` tablicę kont w JSON z polami `id`, `name`, `email`, `role`, `isBlocked` (bez hasła i hasha). `PATCH /api/users/{id}/block` (tylko `ADMIN`, nagłówek `X-CSRF-Token`, body JSON `{"blocked": true|false}`) blokuje konto (`account_status = 'BLOCKED'`, `is_active = FALSE`) albo je odblokowuje (`account_status = 'ACTIVE'`, `is_active = TRUE`) i zwraca zaktualizowany obiekt użytkownika. Własnego konta nie można zablokować (`400`). `PATCH /api/users/{id}/status` (tylko `ADMIN`, `X-CSRF-Token`, body JSON `{"status": "ACTIVE|PENDING|REJECTED|BLOCKED"}`, a dla `REJECTED` wymagany niepusty `reason` do 500 znaków) zmienia stan dowolnego konta; `is_active` jest prawdziwe tylko dla `ACTIVE`, a `rejection_reason` jest czyszczone przy każdym stanie poza `REJECTED`. Własnego konta nie można obniżyć do `PENDING`/`REJECTED`/`BLOCKED` (`400`), ustawienie sobie `ACTIVE` jest idempotentne (`200`). Gość otrzymuje `401`, a inna rola `403`. `isBlocked` jest prawdziwe dla kont ze statusem `PENDING`, `REJECTED` lub `BLOCKED`; konto `BLOCKED` nie może się zalogować. `DELETE /api/users/{id}` (tylko `ADMIN`, `X-CSRF-Token`) usuwa konto (także zablokowane) i zwraca `204`; własnego konta nie można usunąć (`400`). Jeśli konto ma zgłoszenia (`reported_by`), należy wskazać konto docelowe w body JSON `{"reassignToUserId": 5}` — wtedy zgłoszenia są przepinane na nie w tej samej transakcji co usunięcie; bez konta docelowego endpoint zwraca `409`, a niepoprawne lub nieistniejące konto docelowe `400`. Tabela na `/admin/users` jest budowana przez `public/js/users.js` (`defer`) na podstawie `GET /api/users` (wiersze tworzone przez DOM: imię i nazwisko, e-mail, rola, status oraz link do karty konta) z komunikatami ładowania, pustej listy i błędu. Blokada i usunięcie konta są dostępne dopiero na karcie `GET /admin/users/{id}`: `public/js/user-card.js` wywołuje `PATCH /api/users/{id}/block` i `DELETE /api/users/{id}` z `X-CSRF-Token`. Gdy konto ma zgłoszenia (`409`), otwiera się modal `<dialog>` z listą pozostałych kont do przepięcia zgłoszeń i przyciskiem „Przepnij i usuń”. Na tej samej karcie `ADMIN` przypisuje certyfikat z katalogu (`POST /admin/users/{id}/certificates`) albo usuwa przypisanie (`POST /admin/users/{id}/certificates/{certificateId}/delete`). |
| Powiadomienia e-mail | `MailService` (`src/Service/MailService.php`) wysyła przez PHPMailer i SMTP z `.env` (lokalnie Mailpit: `http://localhost:8025`) e-mail powitalny po udanej rejestracji, e-mail z powodem odrzucenia konta `PENDING`, e-mail o aktywacji konta z rolą i przypisaną firmą (dla `REPORTERA`) oraz e-mail z jednorazowym linkiem do zmiany hasła (ważny godzinę, `APP_URL` + `/reset-password?token=...`). Przy każdej rzeczywistej zmianie statusu zgłoszenia (`old_status` różny od `new_status`) wysyła też e-mail do zgłaszającego, który utworzył zgłoszenie, z numerem i tytułem zgłoszenia, starym i nowym statusem, autorem zmiany, notatką serwisową (jeśli podana) i linkiem do zgłoszenia; gdy wysyłka zawiedzie, zmiana statusu pozostaje zapisana, a karta zgłoszenia pokazuje ostrzeżenie. Temat i treść są kodowane w UTF-8, więc polskie znaki są czytelne w Mailpit. Treść maili, etykiety w mailu o zmianie statusu oraz etykiety pozycji przypomnienia o przeglądzie pochodzą z katalogów `lang/pl.php` i `lang/en.php` w języku bieżącej sesji (logi błędów SMTP pozostają po polsku). Gdy SMTP jest niedostępny przy rejestracji, konto pozostaje utworzone (`PENDING`), a ekran rejestracji pokazuje błąd wysyłki e-maila. |
| Przypomnienia o przeglądach (CRON) | Usługa `scheduler` w `docker-compose.yaml` uruchamia skrypt `bin/send-inspection-reminders.php` codziennie o 07:00 czasu `Europe/Warsaw` (`0 7 * * *` w `docker/scheduler/crontab`). Skrypt sprawdza maszyny, dla których `next_inspection_at` albo `udt_valid_until` wypada dokładnie za 14 dni. Wysyła e-mail przez `MailService` do przypisanego technika (`TECHNICIAN`, konto `ACTIVE`, z adresem e-mail), a gdy technika nie ma lub nie da się na niego wysłać, do każdego konta `ADMIN` ze statusem `ACTIVE`. Każda wysyłka jest logowana w `reminder_logs` (`SENT`/`FAILED`, para `asset_id` + `reminder_for_date` + `recipient_email` jest unikalna), więc ta sama maszyna i data nie zostaną wysłane ponownie; podsumowanie trafia na standardowe wyjście (widoczne w `docker compose logs scheduler`) i do `var/log/cron.log`. Ręczne uruchomienie: `docker compose exec php php bin/send-inspection-reminders.php`. Podgląd wysłanych wiadomości: Mailpit `http://localhost:8025` (`http://localhost:${MAILPIT_PORT:-8025}`). |
| Konta demonstracyjne | Panel szybkiego logowania na `/login` wczytuje wszystkie konta z tabeli `users` (także `PENDING`, `BLOCKED` i `REJECTED`) wraz ze statusem; wspólne hasło seeda to `AssetFix2026!`. Panel jest widoczny, gdy `APP_ENV` nie jest ustawione na `production`. |
| Zgłoszenia awarii | Lista zgłoszeń z filtrowaniem i wyszukiwaniem (`/tickets`), dodawanie nowego zgłoszenia (`/tickets/add`), podgląd szczegółów i historii (`/tickets/{id}`) oraz zmiana statusu (`POST /tickets/{id}`). Zgłaszający (`REPORTER`) widzi wyłącznie zgłoszenia maszyn swojej firmy. Technik (`TECHNICIAN`) widzi wyłącznie zgłoszenia przypisane do siebie oraz aktywne nieprzypisane (`OPEN`/`IN_PROGRESS`); cudze przypisane zgłoszenia zwracają `403`. Na karcie wolnego (nieprzypisanego, aktywnego) zgłoszenia technik może przełącznikiem „Chcę to wziąć” (`POST /tickets/{id}/interest`, CSRF) zgłosić chęć jego podjęcia albo ją wycofać; widzi tylko własny stan i nie widzi nazwisk innych techników. Zapis tworzy lub usuwa wpis w `ticket_interests`, nie ustawia `assigned_to` i nie blokuje terminu. `ADMIN` widzi na karcie zgłoszenia listę chętnych i może przypisać technika z listy albo spoza niej (aktywnego `TECHNICIANA`), zmienić go lub zdjąć i oddać zgłoszenie do puli (`POST /tickets/{id}/assign`, CSRF); operacja dotyczy tylko aktywnych zgłoszeń (`OPEN`/`IN_PROGRESS`), nie zmienia statusu ani wpisów `ticket_interests`. Przy przypisaniu dyspozytor może podać opcjonalny początek wizyty (czas polski `Europe/Warsaw`) i czas w minutach (domyślnie 120, bez górnego limitu, wymagane > 0); zdjęcie technika czyści początek i przywraca 120 minut. `ADMIN` oraz przypisany `TECHNICIAN` mogą zmienić początek i czas wizyty na aktywnym zgłoszeniu (`POST /tickets/{id}/visit`, CSRF). Wizyty tego samego technika w statusach `OPEN`/`IN_PROGRESS` nie mogą się nakładać ani stykać (dotyczy przypisania, edycji i ponownego otwarcia); zgłoszenia bez `assigned_to` lub bez `scheduled_for` nie blokują, a `RESOLVED`/`CLOSED` zwalniają przedział. Naruszenie zwraca `422`, a spójność wymusza także constraint `tickets_technician_visit_no_overlap` (`EXCLUDE USING gist`). Przejście na `RESOLVED`/`CLOSED` wymaga niepustej notatki serwisowej (`422`); zmianę statusu może wykonać `ADMIN` albo przypisany `TECHNICIAN` (inny technik dostaje `403`). `REPORTER` z tej samej firmy widzi status, technika, termin i ostatnią notatkę serwisową, a nie widzi sugestii AI na karcie zgłoszenia, liście zgłoszeń ani pulpicie. Rzeczywista zmiana statusu wysyła e-mail do zgłaszającego, który utworzył zgłoszenie; błąd poczty nie cofa zmiany statusu i pokazuje ostrzeżenie na karcie zgłoszenia. Priorytet na aktywnym zgłoszeniu (`OPEN`/`IN_PROGRESS`) może zmienić wyłącznie dyspozytor (`ADMIN`) przez `POST /tickets/{id}/priority` (CSRF), podając krótką notatkę z powodem (wymaganą, maks. 200 znaków, `422` przy pustej lub zbyt długiej); wybór tego samego priorytetu jest odrzucany (`422`), a zmiana zapisuje się atomowo razem z wpisem w `ticket_priority_history` widocznym na karcie zgłoszenia. Przypisany `TECHNICIAN` na aktywnym zgłoszeniu widzi przycisk „Jestem na miejscu” (`POST /tickets/{id}/arrive`, CSRF): ustawia jego `users.last_latitude`/`last_longitude` na współrzędne lokalizacji klienta i `last_seen_at` na teraz, nie zmieniając statusu; inne role i nieprzypisany technik dostają `403`, a nieaktywne zgłoszenie lub brak współrzędnych klienta `400`. |
| Zdjęcia zgłoszeń | Zgłaszający może opcjonalnie dodać do 3 zdjęć JPG/PNG (każde do 5 MB) przy tworzeniu zgłoszenia (`POST /tickets/add`, multipart `photos[]`), a `ADMIN` i przypisany `TECHNICIAN` na karcie zgłoszenia (`POST /tickets/{id}/photos`, CSRF). Limit 3 zdjęć obowiązuje łącznie na zgłoszenie. Serwer wykrywa MIME z zawartości pliku (`finfo`, wyłącznie `image/jpeg` i `image/png`), zapisuje pliki pod losową nazwą w `storage/uploads/tickets/{id}/`, a w bazie przechowuje tylko ścieżkę i metadane. Podgląd działa przez chronioną trasę `GET /tickets/{id}/photos/{photoId}`, która sprawdza logowanie i widoczność zgłoszenia (`REPORTER` tylko własna firma, `TECHNICIAN` tylko widoczne zgłoszenia, `ADMIN` wszystkie). |
| Park maszynowy (EAM) | Rejestr maszyn z filtrowaniem i wyszukiwaniem (`/assets`), paszport techniczny maszyny (`/assets/{id}`) oraz rejestracja nowej maszyny dla ról `ADMIN`, `TECHNICIAN` i `REPORTER` (`/assets/add`, `POST /assets`). Nowa maszyna zapisuje się ze statusem `PENDING` i czeka na akceptację dyspozytora (`/assets/{id}/review`). Zgłaszający (`REPORTER`) widzi wszystkie maszyny swojej firmy (także oczekujące) i może dodać maszynę wyłącznie do swojej firmy. |
| Firmy klientów | Lista firm z adresami i współrzędnymi GPS (`/clients`), formularz nowej firmy (`GET`/`POST /clients/add`) oraz edycja istniejącej firmy (`GET`/`POST /clients/{id}/edit`) dostępne tylko dla roli `ADMIN` z weryfikacją CSRF. |
| Kategorie maszyn | Lista kategorii maszyn (`/categories`) wraz z kategoriami z seeda oraz formularz nowej kategorii (`GET`/`POST /categories/add`) dostępne tylko dla roli `ADMIN` z weryfikacją CSRF. |
| Certyfikaty | Katalog typów w `certificate_types` i przypisania w `user_certificates`. Profil (`/profile`) pokazuje wyłącznie certyfikaty zalogowanego użytkownika z bazy. `ADMIN` dodaje i usuwa przypisania na karcie konta. |
| Mapa operacyjna | Interaktywna mapa Leaflet (`/map`) z pinezkami aktywnych zleceń (`OPEN`/`IN_PROGRESS`) na współrzędnych klienta: kolor wypełnienia oznacza priorytet (`LOW`/`MEDIUM`/`HIGH`/`CRITICAL`), a obwódka status; bez filtra pokazuje też pinezki obecności wszystkich aktywnych techników ze współrzędnymi GPS (`users.last_latitude`, `last_longitude`, `last_seen_at`). Po kliknięciu pinezki szczegóły pojawiają się w popupie Leaflet i w panelu pod mapą; oba korzystają z kolorów motywu jasnego i ciemnego. Filtr `GET /map?technician={id}` zawęża zlecenia i pinezki techników do wybranego technika (niepoprawne ID → `400`, nieistniejący technik → `404`); ten sam filtr w widoku działa bez przeładowania strony przez `GET /api/map/markers?technician={id}` (puste `technician` = wszyscy, niepoprawne lub nieistniejące ID → `400`, gość `401`, rola `REPORTER` `403`), a odpowiedź JSON ma kształt `{tickets: [...], technicians: [...]}`. Widoczność zleceń dla technika pozostaje ograniczona do jego zgłoszeń i wolnych aktywnych. Niedostępna dla roli `REPORTER` (`403`). Technik (`TECHNICIAN`) może w karcie profilu (`/profile`) podać i zapisać współrzędne bazy macierzystej (`POST /profile/base-coordinates`, CSRF): oba pola są wymagane, walidowane w zakresach -90..90 / -180..180 z obsługą kropki i przecinka (`422` z błędem przy polu), a zapis aktualizuje `users.base_latitude`/`base_longitude` oraz od razu `last_latitude`/`last_longitude` i `last_seen_at`, więc pinezka technika na mapie przenosi się do bazy; formularz widzą i mogą wysłać tylko technicy (inni `403`). |
| Harmonogram | Widok dyspozycji i nadchodzących przeglądów UDT (`/schedule`, `/maintenance`), niedostępny dla roli `REPORTER` (`403`). Zakładka „Zaplanowane zlecenia” domyślnie pokazuje wszystkie aktywne zlecenia (`OPEN`/`IN_PROGRESS`) widoczne dla użytkownika i ma serwerowe filtry `GET` (formularz + URL): typ zadania/priorytet (`priority=LOW/MEDIUM/HIGH/CRITICAL`) oraz technika (`technician={id}`, tylko zlecenia przypisane do wybranego technika, bez nieprzypisanych). Filtr technika dla `ADMIN` obejmuje wszystkich aktywnych techników, a `TECHNICIAN` widzi w nim tylko siebie i nie może filtrować cudzych zleceń (`403`). Błędny priorytet lub format technika → `400`, nieistniejący aktywny technik → `404`; filtry dotyczą wyłącznie zakładki zleceń. |
| Konteneryzacja | Środowisko uruchomieniowe oparte o Docker Compose (Nginx, PHP-FPM, PostgreSQL 16). |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (MVC, autorski routing, PDO) |
| E-mail | PHPMailer 7 (SMTP) + Mailpit (środowisko dev) |
| Serwer HTTP | Nginx |
| Baza danych | PostgreSQL 16 |
| Frontend | HTML, CSS, JavaScript (Leaflet JS) |
| Konteneryzacja | Docker Compose |

## Szybki start

```bash
git clone https://github.com/Rghjr/WDPAI-Project.git
cd WDPAI-Project
docker compose up --build -d
```

Aplikacja: `http://localhost:8080`

> Uwaga: przy pierwszym uruchomieniu usługa `ollama-pull` pobiera model wskazany w `OLLAMA_MODEL` (domyślnie `llama3`) do kontenera Ollamy. Pierwsze pobranie modelu trwa kilka minut i wymaga połączenia z internetem; PHP łączy się z Ollamą pod `http://ollama:11434`, a kolejne starty korzystają z wolumenu `ollama_data`. Na komputerze z kartą NVIDIA GPU można uruchomić stos z akceleracją GPU: `docker compose -f docker-compose.yaml -f docker-compose.gpu.yaml up -d`.

## Struktura projektu

- `/public` — punkt wejścia aplikacji (`index.php`), arkusze stylów (`/css`), skrypty (`/js`) oraz szablony widoków (`/views`).
- `/src` — kod źródłowy backendu: routing (`Routing.php`), połączenie z bazą (`Database.php`), kontrolery (`controllers/`), repozytoria (`Repository/`), modele (`Model/`) oraz serwisy (`Service/`).
- `/docker/db` — skrypty inicjalizujące bazę PostgreSQL 16 (`01-schema.sql`, `02-seed.sql`, `03-logic.sql`).
- `/storage/uploads` — pliki zdjęć zgłoszeń poza `/public` (katalog ignorowany w Git, tworzony automatycznie przy pierwszym uploadzie; dostęp wyłącznie przez chronioną trasę PHP).
- `docker-compose.yaml` — konfiguracja kontenerów (`server`, `php`, `db` oraz usługi pomocnicze).
- `.env.example` — szablon zmiennych środowiskowych.

## Baza danych i diagram ERD

Schemat bazy PostgreSQL 16 znajduje się w katalogu [`docker/db/`](docker/db/) i jest automatycznie ładowany przy pierwszym starcie kontenera bazy danych:
- `01-schema.sql` — typy `ENUM`, 16 tabel relacyjnych, klucze obce (`ON DELETE RESTRICT` / `SET NULL` / `CASCADE`), ograniczenia `CHECK` i indeksy.
- `02-seed.sql` — dane demonstracyjne (3 role: `ADMIN`, `TECHNICIAN`, `REPORTER`, 11 kont użytkowników, w tym konta `PENDING` i `BLOCKED`, z hashami bcrypt, 13 klientów z GIS w województwie małopolskim — większość w Krakowie, 6 kategorii, 22 maszyny, 30 zgłoszeń, historia, metadane zdjęć oraz katalog i przypisania certyfikatów).
- `03-logic.sql` — widoki (`v_ticket_overview`, `v_upcoming_inspections`), triggery (`trg_ticket_status_history`, `trg_ticket_sync_closed_at`, `trg_*_updated_at`) oraz funkcje (`fn_open_tickets_for_technician`, `fn_create_ticket`).

> Uwaga: przy zmianie schematu w istniejącym środowisku należy zresetować wolumen bazy danych (`docker compose down -v && docker compose up --build -d`), aby skrypty z `docker/db/` wykonały się ponownie.

```mermaid
erDiagram
    roles ||--o{ users : "has"
    clients |o--o{ users : "employs"
    users |o--o{ assets : "assigned_technician"
    users ||--o{ tickets : "reports (reported_by)"
    users |o--o{ tickets : "assigned (assigned_to)"
    users |o--o{ ticket_history : "changes"
    users |o--o{ ticket_priority_history : "changes priority"
    users |o--o{ ticket_photos : "uploads"
    users ||--o{ ticket_interests : "volunteers"
    users |o--o{ ai_suggestions : "asks"
    users ||--o{ password_reset_tokens : "requests"
    users ||--o{ user_certificates : "holds"
    certificate_types ||--o{ user_certificates : "classifies"
    clients ||--o{ assets : "owns"
    asset_categories ||--o{ assets : "classifies"
    assets ||--o{ tickets : "has"
    assets ||--o{ reminder_logs : "reminded"
    tickets ||--o{ ticket_history : "has"
    tickets ||--o{ ticket_priority_history : "has"
    tickets ||--o{ ticket_photos : "has"
    tickets ||--o{ ticket_interests : "has"
    tickets ||--o{ ai_suggestions : "has"

    roles {
        bigint id PK
        varchar name UK "ADMIN | TECHNICIAN | REPORTER"
        varchar description "nullable"
    }
    users {
        bigint id PK
        bigint role_id FK
        bigint client_id FK "nullable"
        varchar email UK
        varchar password_hash
        varchar first_name
        varchar last_name
        varchar employee_code UK "nullable"
        varchar phone "nullable"
        varchar base_location "nullable"
        numeric base_latitude "nullable"
        numeric base_longitude "nullable"
        numeric last_latitude "nullable"
        numeric last_longitude "nullable"
        timestamptz last_seen_at "nullable"
        varchar company_name "nullable"
        varchar avatar_path "nullable"
        boolean is_active
        account_status account_status "PENDING|ACTIVE|REJECTED|BLOCKED"
        text rejection_reason "nullable"
        varchar requested_role "nullable"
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
        asset_approval_status approval_status "PENDING|APPROVED|REJECTED"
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
        int visit_duration_minutes "default 120, > 0"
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
    ticket_interests {
        bigint ticket_id PK, FK
        bigint user_id PK, FK
        timestamptz created_at
    }
    ticket_priority_history {
        bigint id PK
        bigint ticket_id FK
        bigint changed_by FK "nullable"
        ticket_priority old_priority
        ticket_priority new_priority
        varchar note "max 200, non-blank"
        timestamptz created_at
    }
    ai_suggestions {
        bigint id PK
        bigint ticket_id FK
        bigint asked_by FK "nullable"
        text cause
        text checks
        text parts
        bigint similar_ticket_ids "array"
        timestamptz created_at
    }
    reminder_logs {
        bigint id PK
        bigint asset_id FK
        date reminder_for_date UK "unique with asset_id, recipient_email"
        varchar recipient_email
        reminder_status status "SENT|FAILED"
        text error_message "nullable"
        timestamptz sent_at
    }
    login_attempts {
        bigint id PK
        varchar email
        varchar ip
        timestamptz attempted_at
        boolean success
    }
    password_reset_tokens {
        bigint id PK
        bigint user_id FK
        varchar token_hash UK
        timestamptz expires_at
        timestamptz used_at "nullable"
        timestamptz created_at
    }
    certificate_types {
        bigint id PK
        varchar name UK
        varchar issuer
        text description "nullable"
    }
    user_certificates {
        bigint id PK
        bigint user_id FK
        bigint certificate_type_id FK
        varchar certificate_number
        date issued_on "nullable"
        date valid_until "nullable"
        timestamptz created_at
    }
```

## Logowanie, sesje i role

Uwierzytelnianie obsługuje `SecurityController` (`GET`/`POST /login`, `GET`/`POST /register`, `POST /logout`):
- Logowanie weryfikuje token CSRF oraz hasło przez `password_verify()`, sprawdza `account_status = ACTIVE`, wywołuje `session_regenerate_id(true)` i zapisuje w sesji `user_id`, `user_name` oraz `role`, po czym przekierowuje na `/`. Nieudane logowanie zawsze pokazuje wspólny komunikat „Nieprawidłowy e-mail lub hasło.”, a hasło nie jest zapisywane w logach.
- `LoginThrottle` wraz z `LoginAttemptRepository` zapisuje próby w tabeli `login_attempts` i po 5 nieudanych próbach dla tej samej pary e-mail + IP w ciągu 15 minut zwraca `429` z `Retry-After` (900 s) i ogólnym komunikatem o zbyt wielu próbach. Udane logowanie czyści licznik nieudanych prób dla tej pary.
- Reset hasła: link „Zapomniałeś hasła?” na `/login` prowadzi do `GET /forgot-password`. `POST /forgot-password` waliduje e-mail i zawsze pokazuje ten sam komunikat (nie ujawnia, czy konto istnieje). Dla konta `ACTIVE` `PasswordResetService` tworzy losowy token (w bazie tylko hash SHA-256 w `password_reset_tokens`, ważność 1 godzina) i wysyła przez `MailService` link z `APP_URL` do `GET /reset-password?token=...`. Formularz `POST /reset-password` wymaga nowego hasła min. 8 znaków i potwierdzenia; token jest zużywany atomowo w transakcji (`used_at`), więc po użyciu, po upływie godziny lub po nowszym żądaniu przestaje działać. Po sukcesie następuje przekierowanie na `/login?reset=1` z komunikatem o zmianie hasła.
- Rejestracja waliduje pola przez `ValidationService` (wymagane, e-mail, długości, zgodność haseł, rola z listy `TECHNICIAN`/`REPORTER`; nazwa firmy jest wymagana tylko dla roli `REPORTER`), sprawdza CSRF, zapisuje `account_status = 'PENDING'`, `is_active = FALSE`, `requested_role` oraz `company_name` (dla `REPORTERA`; dla `TECHNICIANA` pozostaje `NULL`), a jako `role_id` ustawia `REPORTER` (prawdziwa rola nigdy nie pochodzi z formularza). Po sukcesie lub dla już istniejącego e-maila (także przy konflikcie `23505`) przekierowuje na `/login?registered=1`. Jeśli ponownie wysłano formularz dla istniejącego konta `PENDING`, e-mail powitalny jest wysyłany ponownie na zapisany adres (np. gdy pierwsza próba wysyłki się nie powiodła).
- Odrzucenie konta: `UserController::reject()` wymaga roli `ADMIN` i CSRF, przyjmuje wyłącznie konto `PENDING`, waliduje niepusty powód (maks. 500 znaków) i atomowo aktualizuje konto (`account_status = 'REJECTED'`, `rejection_reason`, `is_active = FALSE`) tylko wtedy, gdy nadal jest `PENDING`. Następnie `MailService::sendAccountRejectedEmail()` wysyła powód na adres konta. Błąd SMTP jest logowany, ale odrzucenie zostaje w bazie, a karta konta pokazuje ostrzeżenie (`?mail_failed=1`). Konto `REJECTED` jest odrzucane przy logowaniu tym samym ogólnym komunikatem co błędne hasło.
- Aktywacja konta: `UserController::activate()` wymaga roli `ADMIN` i CSRF, przyjmuje wyłącznie konto `PENDING` i waliduje rolę (`ADMIN`, `TECHNICIAN` albo `REPORTER`). Dla `REPORTERA` wymaga firmy z listy (`clients.id`) albo nowej firmy z pełnymi danymi klienta walidowanymi przez `ClientValidationService` (nazwa, adres, miasto, współrzędne GPS jak w `/clients/add`). Dla `ADMIN` i `TECHNICIAN` firma jest ignorowana i `client_id` pozostaje `NULL`. `UserRepository::activatePendingAccount()` w transakcji tworzy nową firmę (jeśli wybrano), ustawia `role_id`, `client_id`, `account_status = 'ACTIVE'` i `is_active = TRUE` tylko dla konta nadal będącego `PENDING`, a następnie `MailService::sendAccountActivatedEmail()` wysyła informację o możliwości logowania wraz z rolą i firmą. Błąd SMTP jest logowany, a karta pokazuje ostrzeżenie (`?activated=1&mail_failed=1`), ale konto zostaje aktywne.
- Po utworzeniu nowego konta `SecurityController::register()` wywołuje `MailService::sendWelcomeEmail()` (PHPMailer, SMTP z `SMTP_HOST`/`SMTP_PORT`/`SMTP_FROM` w `.env`, domyślnie Mailpit na porcie 1025). Jeśli wysyłka się nie powiedzie, konto nie jest usuwane, błąd trafia do logu, a formularz rejestracji pokazuje komunikat o błędzie poczty (`500`).
- Ekrany `/login` i `/register` mają pasek z samym logo (bez linku do panelu), przełącznikiem języka PL/EN (`GET /lang/{code}`, wybór zapisany w sesji) i przełącznikiem motywu; panel szybkiego logowania wczytuje wszystkie konta z bazy (z etykietą statusu) i jest ukrywany przy `APP_ENV=production`.
- Tłumaczenia: wszystkie widoki (`public/views/*.html.php` i partiale — logowanie/rejestracja/reset hasła, pulpit, zgłoszenia i karta zgłoszenia, maszyny i paszport maszyny, dodawanie i akceptacja maszyny, mapa, harmonogram, diagnostyka, profil, panel użytkowników i karta konta, firmy, kategorie, ekrany 404/403), etykiety statusów/priorytetów/akceptacji wybierane po wartości enuma, tytuły stron, komunikaty `ValidationService` oraz walidacja zgłoszeń, maszyn, firm i wizyt (`TicketController`, `AssetController`, `ClientController`, `ClientValidationService`, `VisitScheduleService`, `PriorityChangeService`, `TicketPhotoService`, `TicketRepository`), dynamiczne komunikaty JS (`public/js/map.js`, `users.js`, `user-card.js`, `ticket-diagnosis.js` przez `data-i18n` i `jsTranslations()`), treści maili (`MailService`, etykiety w mailu o zmianie statusu) i prompt/etykiety/komunikat fallback diagnozy Ollamy (`OllamaService`, `OllamaClient`) pochodzą z katalogów `lang/pl.php` i `lang/en.php` przez `t()` (`src/helpers.php`); `<html lang>` i etykiety przełącznika motywu zmieniają się wraz z językiem. Kontrola kart w EN nie znajduje polskich napisów interfejsu — pozostałe polskie teksty to dane demonstracyjne z bazy (nazwy maszyn, firm, miast, treści zgłoszeń) oraz logi aplikacji.
- Parametry ciasteczka sesyjnego ustawiane w `public/index.php`: `httponly: true`, `samesite: Lax`, `secure` włączane przy HTTPS. Domyślnie `lifetime: 0`, więc sesja kończy się z zamknięciem przeglądarki; zaznaczenie „Zapamiętaj tę sesję na 30 dni” ustawia ciasteczko sesyjne na 30 dni (`AppController::REMEMBER_ME_LIFETIME`, odświeżane przy każdym żądaniu) i podnosi `session.gc_maxlifetime`, aby dane sesji przetrwały ten czas. Wylogowanie nadal usuwa sesję i wygasza ciasteczko.
- Wylogowanie (`POST /logout`) weryfikuje token CSRF, czyści `$_SESSION`, wygasza ciasteczko sesyjne, wywołuje `session_destroy()`, odtwarza nową sesję z samym wybranym językiem i przekierowuje na `/login`.
- Klasy `LoginThrottle` (`src/Service/LoginThrottle.php`) i `ValidationService` (`src/Service/ValidationService.php`) są w `src/Service/`.

Role w systemie:
- `ADMIN` — pełny dostęp do panelu, w tym rejestracja maszyn (`GET /assets/add`, `POST /assets`), akceptowanie i odrzucanie maszyn oczekujących (`GET`/`POST /assets/{id}/review`), lista firm, dodawanie i edycja firmy (`GET /clients`, `GET`/`POST /clients/add`, `GET`/`POST /clients/{id}/edit`), lista i dodawanie kategorii maszyn (`GET /categories`, `GET`/`POST /categories/add`), lista użytkowników (`GET /admin/users`), karta konta, aktywacja kont `PENDING` z rolą i firmą (`POST /admin/users/{id}/activate`), odrzucanie kont `PENDING` z powodem (`POST /admin/users/{id}/reject`) oraz zmiana statusu dowolnego zgłoszenia (`POST /tickets/{id}`).
- `TECHNICIAN` — dostęp do tras wymagających zalogowania, rejestracja maszyny do akceptacji (`GET /assets/add`, `POST /assets`) oraz zmiana statusu zgłoszeń przypisanych do danego technika (`POST /tickets/{id}`). Widzi tylko swoje zgłoszenia (dowolny status) i aktywne nieprzypisane zgłoszenia (tylko podgląd) — na liście, pulpicie, w diagnostyce, mapie, harmonogramie i liczniku nawigacji; cudze przypisane zgłoszenia są blokowane w kontrolerach (`403`).
- `REPORTER` — dostęp wyłącznie do danych swojej firmy: widzi wszystkie maszyny firmy (także `PENDING`), wszystkie zgłoszenia maszyn firmy oraz pulpit ograniczony do firmy (bez modułu Smart Diagnosis); może dodać maszynę do swojej firmy (`GET /assets/add`, `POST /assets`) i zgłosić awarię jej zatwierdzonej maszyny. Trasy `/diagnostics`, `/map`, `/schedule` i `/maintenance` zwracają `403`, a maszyny i zgłoszenia innych firm są blokowane w kontrolerach.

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
| `REPORTER` | Katarzyna Kowalczyk | `reporter@assetfix.ai` | `AssetFix2026!` |
| `TECHNICIAN` | Ewa Kamińska | `blocked.user@assetfix.ai` | `AssetFix2026!` |

> Konto `pending.user@assetfix.ai` ma w seedzie rolę `TECHNICIAN`, `is_active = FALSE`, `account_status = 'PENDING'` i `requested_role = 'TECHNICIAN'`, więc logowanie odrzuca je tym samym komunikatem co błędne hasło. To konto można aktywować (z wyborem roli i firmy dla `REPORTERA`) albo odrzucić z powodem z karty `/admin/users/{id}` po zalogowaniu jako `ADMIN`. Konto `blocked.user@assetfix.ai` ma `account_status = 'BLOCKED'` i również nie może się zalogować. O możliwości zalogowania decyduje wyłącznie `account_status` (`ACTIVE`), a nie `is_active`. Panel szybkiego wyboru na `/login` pokazuje wszystkie konta z bazy niezależnie od statusu i jest ukrywany, gdy `APP_ENV=production`.

### Przepływ logowania

```mermaid
flowchart TD
    A[Browser] -->|POST /login| B[public/index.php]
    B --> C[Routing]
    C --> D[SecurityController::login]
    D --> E[Walidacja CSRF]
    E -->|fail| F[403 + Nieprawidłowy e-mail lub hasło.]
    E -->|ok| G[UserRepository::findCredentialsByEmail]
    G -->|brak / status inny niż ACTIVE / złe hasło| H[Nieprawidłowy e-mail lub hasło.]
    G -->|ok + password_verify| I[UserRepository::findById]
    I --> J[session_regenerate_id + zapis sesji]
    J --> K[Redirect 303 na /]
```

### Autoryzacja i sesja

- **Uwierzytelnianie** w `SecurityController::login()` pobiera poświadczenia przez `UserRepository::findCredentialsByEmail()`, weryfikuje hasło przez `password_verify()` i status konta (`account_status = ACTIVE`), a następnie ładuje użytkownika przez `UserRepository::findById()`.
- **Autoryzacja** w `AppController::requireLogin()` przekierowuje niezalogowanych na `/login`, a `AppController::requireRole()` sprawdza `$_SESSION['role']` i zwraca `403` z widokiem `forbidden`, gdy rola nie ma uprawnień.
- **Wylogowanie** odbywa się wyłącznie przez `POST /logout` z weryfikacją tokenu CSRF w `SecurityController::logout()`.

## Trasy aplikacji (`public/index.php`)

| Metoda | Ścieżka | Kontroler i akcja | Dostęp |
|---|---|---|---|
| `GET` | `/` | `DefaultController::index` | Zalogowany |
| `GET` | `/tickets` | `TicketController::index` | Zalogowany |
| `GET` | `/tickets/add` | `TicketController::add` | Zalogowany |
| `POST` | `/tickets/add` | `TicketController::store` | Zalogowany |
| `GET` | `/tickets/{id}` | `TicketController::show` | Zalogowany |
| `POST` | `/tickets/{id}` | `TicketController::updateStatus` | `ADMIN` lub przypisany `TECHNICIAN` |
| `POST` | `/tickets/{id}/priority` | `TicketController::updatePriority` | `ADMIN` |
| `POST` | `/tickets/{id}/interest` | `TicketController::toggleInterest` | `TECHNICIAN` |
| `POST` | `/tickets/{id}/assign` | `TicketController::assignTechnician` | `ADMIN` |
| `POST` | `/tickets/{id}/visit` | `TicketController::updateVisit` | `ADMIN` lub przypisany `TECHNICIAN` |
| `POST` | `/api/tickets/{id}/diagnose` | `ApiController::diagnose` | `ADMIN` lub przypisany `TECHNICIAN` (`X-CSRF-Token`) |
| `GET` | `/assets` | `AssetController::index` | Zalogowany |
| `GET` | `/assets/add` | `AssetController::add` | `ADMIN`, `TECHNICIAN`, `REPORTER` |
| `POST` | `/assets` | `AssetController::store` | `ADMIN`, `TECHNICIAN`, `REPORTER` |
| `GET` | `/assets/{id}/review` | `AssetController::review` | `ADMIN` |
| `POST` | `/assets/{id}/review` | `AssetController::handleReview` | `ADMIN` |
| `GET` | `/assets/{id}` | `AssetController::show` | Zalogowany (dla `REPORTER` tylko własna firma) |
| `GET` | `/clients` | `ClientController::index` | `ADMIN` |
| `GET` | `/clients/add` | `ClientController::add` | `ADMIN` |
| `POST` | `/clients/add` | `ClientController::store` | `ADMIN` |
| `GET` | `/clients/{id}/edit` | `ClientController::edit` | `ADMIN` |
| `POST` | `/clients/{id}/edit` | `ClientController::update` | `ADMIN` |
| `GET` | `/categories` | `CategoryController::index` | `ADMIN` |
| `GET` | `/categories/add` | `CategoryController::add` | `ADMIN` |
| `POST` | `/categories/add` | `CategoryController::store` | `ADMIN` |
| `GET` | `/map` | `DispatchController::map` | `ADMIN`, `TECHNICIAN` |
| `GET` | `/api/map/markers` | `DispatchController::mapMarkers` | `ADMIN`, `TECHNICIAN` (gość `401`, `REPORTER` `403`, zły `technician` `400`) |
| `GET` | `/schedule` | `DispatchController::schedule` | `ADMIN`, `TECHNICIAN` (filtry `priority`, `technician`; złe wartości `400`/`404`) |
| `GET` | `/maintenance` | `DispatchController::schedule` | `ADMIN`, `TECHNICIAN` (filtry `priority`, `technician`; złe wartości `400`/`404`) |
| `GET` | `/diagnostics` | `DiagnosticController::index` | `ADMIN`, `TECHNICIAN` |
| `GET` | `/admin/users` | `UserController::index` | `ADMIN` |
| `GET` | `/admin/users/{id}` | `UserController::show` | `ADMIN` |
| `POST` | `/admin/users/{id}/activate` | `UserController::activate` | `ADMIN` |
| `POST` | `/admin/users/{id}/reject` | `UserController::reject` | `ADMIN` |
| `POST` | `/admin/users/{id}/certificates` | `UserController::assignCertificate` | `ADMIN` |
| `POST` | `/admin/users/{id}/certificates/{certificateId}/delete` | `UserController::deleteCertificate` | `ADMIN` |
| `GET` | `/api/users` | `ApiController::users` | `ADMIN` (gość `401`, inna rola `403`) |
| `PATCH` | `/api/users/{id}/block` | `ApiController::block` | `ADMIN` + `X-CSRF-Token` (gość `401`, inna rola `403`) |
| `PATCH` | `/api/users/{id}/status` | `ApiController::status` | `ADMIN` + `X-CSRF-Token` (gość `401`, inna rola `403`) |
| `DELETE` | `/api/users/{id}` | `ApiController::delete` | `ADMIN` + `X-CSRF-Token` (gość `401`, inna rola `403`) |
| `GET` | `/profile` | `UserController::profile` | Zalogowany |
| `GET` | `/login` | `SecurityController::login` | Publiczny |
| `POST` | `/login` | `SecurityController::login` | Publiczny |
| `GET` | `/register` | `SecurityController::register` | Publiczny |
| `POST` | `/register` | `SecurityController::register` | Publiczny |
| `GET` | `/forgot-password` | `SecurityController::forgotPassword` | Publiczny |
| `POST` | `/forgot-password` | `SecurityController::forgotPassword` | Publiczny |
| `GET` | `/reset-password` | `SecurityController::resetPassword` | Publiczny |
| `POST` | `/reset-password` | `SecurityController::resetPassword` | Publiczny |
| `GET` | `/lang/{code}` | `LanguageController::change` | Publiczny (`pl`/`en`, zły kod `404`) |
| `POST` | `/logout` | `SecurityController::logout` | Publiczny |

## CRON — przypomnienia o przeglądach

- Usługa `scheduler` w `docker-compose.yaml` korzysta z obrazu PHP i harmonogramu `docker/scheduler/crontab`: zadanie `0 7 * * *` uruchamia codziennie o 07:00 czasu `Europe/Warsaw` (`TZ=Europe/Warsaw`, strefa obrazu ustawiona na `Europe/Warsaw`) skrypt `bin/send-inspection-reminders.php`. Usługa startuje razem ze stosem (`docker compose up --build -d`) i czeka na zdrową bazę danych oraz Mailpit.
- Ręczne uruchomienie (bez czekania na 07:00): `docker compose exec php php bin/send-inspection-reminders.php`.
- Podgląd wiadomości e-mail w Mailpit: `http://localhost:8025` (port konfigurowany przez `MAILPIT_PORT`, domyślnie `8025`).
- Dla każdej maszyny, której `next_inspection_at` lub `udt_valid_until` równa się dacie dzisiejszej + 14 dni, wysyła e-mail z listą terminów wypadających tego dnia; jeśli oba terminy są tego samego dnia, w treści są oba.
- Odbiorca: przypisany technik, jeśli jest kontem `TECHNICIAN` ze statusem `ACTIVE` i niepustym e-mailem; w przeciwnym razie wszyscy `ADMIN` ze statusem `ACTIVE`.
- Idempotencja: wiersz w `reminder_logs` jest rezerwowany atomowo przez `INSERT ... ON CONFLICT (asset_id, reminder_for_date, recipient_email) DO NOTHING`, a po wysyłce aktualizowany do `SENT` albo `FAILED` z komunikatem błędu. Ponowne uruchomienie dla tej samej maszyny, daty i odbiorcy nic nie wyśle.
- Log: podsumowanie i wynik każdego odbiorcy trafiają na stdout (także do `docker compose logs scheduler`) oraz do `var/log/cron.log` (katalog `var/` jest ignorowany przez Git).

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w `.env`.

## Autorzy

- Strzępek Krystian — Architektura backendu w oparciu o PHP MVC, konteneryzacja środowiska (Docker), budowa widoków responsywnych oraz konfiguracja bazy danych i routingu.
