# Celestial

A calm, personal operating system for your life — track tasks, habits, goals, focus sessions, reading discovery, and context-aware AI chat. Built with Laravel 12, Livewire Volt, Alpine.js, and Tailwind CSS v4.

[![Celestial](public/images/lifeos.png)]()

## Features

- **Today** — Daily task management with drag-and-drop reordering, subtask creation, habit check-ins, and weekly goal progress
- **My Life** — Long-term goals with milestones, habit builder with emoji icon picker, organized by life area
- **Focus Studio** — Drift-free Pomodoro timer with quick duration presets, task & reading linking, real consecutive-day streaks, 7-day focus chart, tabbed Soundscape (33+ ambient sounds with volume control), Scene (animated backgrounds), auto-looping Sequence builder, and distraction-free Zen Mode
- **Discovery** — Daily curated recommendations (articles, books, and stories from Dev.to, Open Library, Wikipedia, and Hacker News), a live **Hacker News (Y Combinator)** front-page feed with points/comments/discussion links, custom reading item creation, search/filtering, and a Reading List with interactive progress sliders (`To read`, `Reading`, `Done`)
- **AI Chat** — Context-aware assistant powered by OpenRouter (supports GPT-4o, Claude, Gemini, Llama, and more) with live streaming responses, conversation search, responsive mobile drawer, markdown rendering, and quick starter prompts
- **Settings & Profile** — Encrypted OpenRouter API key management, default model selection, and light/dark theme toggle

## Tech Stack

| Layer    | Technology                                                |
| -------- | --------------------------------------------------------- |
| Backend  | Laravel 12, Livewire v3, Volt                             |
| Frontend | Alpine.js, Tailwind CSS v4, SortableJS                    |
| Database | SQLite / MySQL / MariaDB                                  |
| Assets   | Vite                                                      |
| Audio    | HTML5 Audio API (global Alpine store) & Web Audio API     |
| APIs     | OpenRouter, Hacker News (Algolia), Dev.to, Open Library, Wikipedia |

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

## Testing

```bash
php artisan test
```

## Design System

- **Violet / Accent** (`#3182ce`) — primary action color
- **Teal** (`#14b8a6`) — success / secondary
- **Amber** (`#f59e0b`) — warning / streaks / to-read
- **Midnight** (`#0a1628`–`#5b7fa3`) — dark surface scale
- **Cream** (`#edf2f7`) — light background
- Dark mode by default, togglable via Alpine + `localStorage`

UI components: `card`, `btn-primary`, `btn-ghost`, `btn-soft`, `input`, `chip`, `nav-pill` — all defined as Tailwind v4 utilities in `resources/css/app.css`.

## Project Structure

```
app/
├── Console/Commands/     # Artisan commands (discovery:refresh)
├── Models/               # Eloquent models
├── Policies/             # Authorization policies
└── Services/             # OpenRouterService, RecommendationService

resources/
├── css/app.css           # Tailwind v4 theme & utilities
├── js/app.js             # Alpine directives, SortableJS
└── views/
    ├── layouts/          # app.blade.php, guest.blade.php
    ├── components/       # app-shell, modal, buttons, etc.
    └── livewire/         # Volt components (home, life, focus, chat, discovery, settings)
```

## License

MIT
