# LifeOS

A personal operating system for your life — track tasks, habits, goals, focus sessions, reading, and AI-powered discovery. Built with Laravel, Livewire Volt, Alpine.js, and Tailwind CSS.

[![1784709124495](public/images/lifeos.png)]()

## Features

- **Today** — Daily task management with drag-and-drop reordering, habit tracking, and weekly goal progress
- **Life** — Long-term goals with milestones, habit builder with emoji icon picker, view by area
- **Focus** — Pomodoro timer with customizable sessions, session sequences, ambient sounds (33+), dynamic backgrounds (Unsplash/gradients), fullscreen distraction-free mode
- **Discovery & Growth** — Daily AI-curated recommendations (articles & books from Dev.to, Open Library, Wikipedia), search/filter, reading list with progress tracking and status management
- **AI Chat** — Chat interface powered by OpenRouter (supports GPT-4o, Claude, Gemini, Llama, and more), streaming responses, shareable conversations
- **Settings** — Encrypted API key management, model selection

## Tech Stack

| Layer    | Technology                                  |
| -------- | ------------------------------------------- |
| Backend  | Laravel 12, Livewire v3, Volt               |
| Frontend | Alpine.js, Tailwind CSS v4                  |
| Database | MySQL / MariaDB                             |
| Assets   | Vite                                        |
| Audio    | HTML5 Audio API (global Alpine store)       |
| APIs     | OpenRouter, Dev.to, Open Library, Wikipedia |

## Setup

```bash
git clone <repo>
cd the-learners
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan storage:link
npm run build
```

### Scheduling

Daily recommendation refresh runs at 6 AM:

```bash
php artisan schedule:run
```

For production, add this to your crontab:

```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## Commands

```bash
# Fetch fresh recommendations for all users
php artisan discovery:refresh

# Fetch for a specific user
php artisan discovery:refresh --user=1

# Seed sample data
php artisan db:seed
```

## Design System

- **Violet** (`#7c3aed`) — primary action color
- **Teal** (`#14b8a6`) — success / secondary
- **Amber** (`#f59e0b`) — warning / to-read
- **Midnight** (`#0a0a1a`–`#353a6e`) — dark surface scale
- **Cream** (`#faf9f6`) — light background
- Dark mode by default, togglable via Alpine + `localStorage`

UI components: `card`, `btn-primary`, `btn-ghost`, `btn-soft`, `input`, `chip`, `nav-pill` — all defined as Tailwind v4 utilities in `resources/css/app.css`.

## Project Structure

```
app/
├── Console/Commands/     # Artisan commands
├── Models/               # Eloquent models
├── Services/             # OpenRouterService, RecommendationService
└── ...

resources/
├── css/app.css           # Tailwind v4 theme & utilities
├── js/app.js             # Alpine directives, SortableJS
└── views/
    ├── layouts/          # app.blade.php, guest.blade.php
    ├── components/       # app-shell, modal, buttons, etc.
    └── livewire/         # Volt components (home, life, focus, chat, discovery, settings, profile)
```

## License

MIT
