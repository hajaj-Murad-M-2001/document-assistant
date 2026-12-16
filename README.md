# Document Assistant API

![Tests](https://github.com/hajaj-Murad-M-2001/document-assistant/actions/workflows/tests.yml/badge.svg)

REST API built with Laravel that lets users upload text documents, get an AI-generated summary in the background, and ask questions about them.

## Features
- Token authentication (Laravel Sanctum)
- File upload with type and size validation (`.txt`, `.md`, max 2 MB)
- Background processing with queued jobs (retries, failure handling)
- AI summary and document Q&A through an external API
- Processing states: pending, processing, ready, failed
- Authorization with Policies; users only access their own documents
- Feature tests with Pest (`Storage`, `Queue` and `Http` fakes, no real API calls)

## Design decisions
- **Uploads return `202 Accepted`**; processing runs in a queued job so requests never wait on the external API.
- **Failures are recorded:** after the retries are exhausted the document becomes `failed` with an error message instead of staying stuck in `processing`.
- **Files are stored privately** (not in a public disk).
- **The API key lives only in `.env`**; tests fake HTTP calls.
- Questions are refused (`409`) until the document is `ready`.

## Tech Stack
Laravel 13, PHP 8.4+, MySQL, Sanctum, Queues (database driver), Pest

## Installation
```bash
git clone https://github.com/hajaj-Murad-M-2001/document-assistant.git
cd document-assistant
composer install
cp .env.example .env
php artisan key:generate
# configure MySQL and AI_API_KEY in .env
php artisan migrate
php artisan serve
php artisan queue:work   # in another terminal
```

## API Endpoints
| Method | Endpoint | Description |
|---|---|---|
| POST | /api/register, /api/login, /api/logout | Auth |
| GET | /api/documents | List my documents |
| POST | /api/documents | Upload (`title`, `file`) |
| GET | /api/documents/{id} | Show with status, summary and questions |
| POST | /api/documents/{id}/questions | Ask a question |
| DELETE | /api/documents/{id} | Delete |

All requests need `Accept: application/json`; protected routes need `Authorization: Bearer <token>`.

## Testing
```bash
php artisan test
```