# Web-Based Library Management System

A Dockerized library management application for administrators, librarians, and members. It includes catalog and inventory management, member accounts, borrowing, returns, reservations, fines and payments, reports, notifications, audit history, library settings, and a non-functional chatbot placeholder.

## Architecture

| Service | Location | Responsibility |
| --- | --- | --- |
| Frontend | `frontend/` | Vue 3, TypeScript, Vite, Pinia, Vue Router, Axios, Tailwind CSS, shadcn-vue, and Lucide icons |
| Backend | `backend/` | Laravel REST API, PostgreSQL access, Sanctum session authentication, and library rules |
| Database | PostgreSQL container | Persistent relational data |
| Web entry point | `docker/nginx/` | Serves the Vue dev server and forwards API and Sanctum requests to Laravel PHP-FPM |

The browser uses one origin at `http://localhost:8080`. Nginx sends `/api/*` and `/sanctum/*` requests to Laravel and sends other paths to the Vue development server. The API health endpoint runs a simple PostgreSQL query so the UI can report both service and database connectivity.

## Requirements

- WSL 2 with an Ubuntu distribution
- Docker Desktop with WSL integration enabled
- Docker Compose v2
- Git

Node.js, PHP, and Composer run in containers; they do not need to be installed in the WSL distribution.

## Start the development environment

Run these commands from the repository root in WSL Ubuntu:

```bash
cp .env.example .env
cp backend/.env.example backend/.env
docker compose build
docker compose run --rm --no-deps backend php artisan key:generate
docker compose up -d --wait
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan db:seed --force
```

Open the app at <http://localhost:8080>. The API health check is available at <http://localhost:8080/api/health>. The local PostgreSQL port is `5432` by default; change `POSTGRES_PORT` in `.env` if that port is already in use.

## Android and iOS app

The Vue frontend can also be packaged as a native Android or iOS app with Capacitor. Install Android Studio and an Android SDK (API 24 or newer) for Android builds. iOS builds require macOS and Xcode. Capacitor 8 needs Node.js 24; the frontend container uses Node 24.

Configure the native app's API URL, then generate and sync a platform project:

```bash
cp frontend/.env.mobile.example frontend/.env.mobile
# Edit VITE_MOBILE_API_BASE_URL in frontend/.env.mobile for a reachable API.
docker compose up -d --build
docker compose exec frontend npm run mobile:android:sync
```

For the Android emulator, `http://10.0.2.2:8080/api` reaches the host machine's port 8080. The debug Android manifest permits local HTTP for development; use an HTTPS API URL for release builds. iOS and production builds require HTTPS. For a physical Android device, use a reachable server address and configure `CORS_ALLOWED_ORIGINS` in `backend/.env` for the native WebView origins. Open `frontend/android` in Android Studio to run on an emulator/device or build an APK. Open `frontend/ios` in Xcode on a Mac, then run `npm run mobile:ios:sync` before building.

Native login uses expiring, revocable Laravel Sanctum device tokens. The 30-day token is stored using iOS Keychain or Android Keystore and is revoked on logout. The browser continues to use session cookies. The chatbot remains a non-functional placeholder.

### Free Render demo backend

`render.yaml` defines a Render Blueprint with a free Laravel API service and a free PostgreSQL database in Singapore. The API's `SANCTUM_STATEFUL_DOMAINS` is limited to the API host, and mobile token login and registration are exempt from browser CSRF validation because they do not use session cookies. This lets an installed Android app reach the API over the internet when your computer and local Docker services are off. It is for a temporary presentation demo, not long-term library data: Render sleeps the API after 15 minutes of inactivity, and its free PostgreSQL database expires after 30 days without backups. The demo seeder uses the repository's public sample accounts, so keep the database synthetic and do not enter real patron information. Keep both plans set to `free` and do not add a payment method; if free usage limits are reached without a payment method, Render suspends the service instead of billing for overages.

1. Push the project to a Git repository that your Render account can access, then create a Blueprint from that repository and review `render.yaml`. Both services explicitly use the free plan.
2. Render generates a private `APP_KEY_BASE64` value from the Blueprint. The container startup script converts it to Laravel's `APP_KEY` format before caching configuration; do not publish or share that generated value.
3. Wait for the API health check to pass at `https://lnu-smartlib-api.onrender.com/api/health` (use the actual hostname Render assigns if it differs, and update `APP_URL` in Render to match).
4. Copy `frontend/.env.mobile.render.example` to `frontend/.env.mobile` and set `VITE_MOBILE_API_BASE_URL` to the deployed API URL ending in `/api`.
5. Build and sync the Android app with `docker compose run --rm --no-deps frontend npm run mobile:android:sync`, then open `frontend/android` in Android Studio and install it on your phone.

Before presenting, open the API health URL once to wake a sleeping service; the first request after idle can take about a minute. The phone needs internet access at school. If the school network blocks Render, use mobile data. Free service limits and expiry are described in [Render's free-tier documentation](https://render.com/docs/free).

### Build and share an Android APK

Deploy the API first and set `frontend/.env.mobile` to its HTTPS API URL ending in `/api`. Then run `docker compose run --rm --no-deps frontend npm run mobile:android:sync` from the repository root to build the mobile web app and copy it into the Android project.

Open `frontend/android` in Android Studio. Set **Gradle JDK** to JDK 21 under **Settings > Build, Execution, Deployment > Build Tools > Gradle**, then choose **Build > Build Bundle(s) / APK(s) > Build APK(s)**. The debug APK is written to `frontend/android/app/build/outputs/apk/debug/app-debug.apk`. Android users can install that file after allowing installs from the app they used to open it (such as Files or their browser). Share the APK through a school-approved file-sharing service.

This debug APK is for demos and direct Android installation; it is not a Google Play release. The hosted API must be deployed and reachable for login and library data to work. Do not put real patron data in the free demo backend.

## Common commands

```bash
# View service and health-check status
docker compose ps

# Follow logs
docker compose logs -f

# Run the frontend production build and TypeScript check
docker compose exec frontend npm run build

# Run backend tests
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test

# Stop containers; keep PostgreSQL data
docker compose down
```

To reset the local database volume, run `docker compose down -v`; this permanently deletes the development database contents.

## Environment files

- Root `.env` supplies Docker Compose settings. Start with `.env.example`.
- `backend/.env` supplies Laravel's local application key and configuration. Start with `backend/.env.example`, then generate the key with the command above.
- Both actual `.env` files are ignored by Git. The example database password is for local development and should be changed before sharing a development environment.

## Documentation

- [Database schema](docs/database.md)
- [API endpoints](docs/api.md)
- [Architecture and agent instructions](AGENTS.md)

## Demo accounts

The local seeder creates these development accounts. All use the password password.

| Role | Email |
| --- | --- |
| Administrator | admin@library.test |
| Librarian | librarian@library.test |
| Member | member@library.test |

Change these credentials before using a shared environment.

## Chatbot

The navigation includes a chatbot placeholder to reserve space for a future assistant. It does not send messages, call an AI service, or require credentials.
