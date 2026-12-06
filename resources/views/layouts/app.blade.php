<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0a1628">

        <title>{{ config('app.name', 'Celestial') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Prevent dark-mode flash: apply stored theme before paint -->
        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('theme');
                    var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    var dark = stored ? stored === 'dark' : true;
                    document.documentElement.classList.toggle('dark', dark);
                } catch (e) {}
            })();
        </script>

        <!-- Global ambient sound store (persists across Livewire navigations) -->
        <script>
            if (!window.__ambientSoundRegistered) {
                window.__ambientSoundRegistered = true;
                document.addEventListener('alpine:init', () => {
                    Alpine.store('ambientSound', {
                        sound: null,
                        audio: null,
                        labels: {
                            rain:'Rain', coffee_shop:'Coffee shop', lofi:'Lo-fi', arcade:'Arcade',
                            convention:'Convention', crickets:'Crickets', bonfire:'Bonfire', factory:'Factory',
                            barn:'Barn', jungle_day:'Jungle', jungle_night:'Jungle night', jungle_rapids:'Rapids',
                            kids_playing:'Kids', kids_night:'Kids night', lake_wind:'Lake wind', laundromat:'Laundromat',
                            highway:'Highway', dog_barking:'Dog', farm:'Farm', farm_traffic:'Farm traffic',
                            dog_outdoor:'Dog outdoor', whirr:'Whirr', retail:'Retail', outdoor_gathering:'Gathering',
                            marketplace:'Marketplace', spring_forest:'Forest', subway:'Subway', beach_parking:'Beach',
                            swoosh:'Swoosh', truck_beeping:'Truck', warm_afternoon:'Afternoon', warm_evening:'Evening',
                            outdoor_event:'Event',
                        },
                        urls: {
                            rain:'https://actions.google.com/sounds/v1/weather/rain_on_roof.ogg',
                            coffee_shop:'https://actions.google.com/sounds/v1/ambiences/coffee_shop.ogg',
                            lofi:'https://cdn.pixabay.com/audio/2022/05/27/audio_1808fbf07a.mp3',
                            arcade:'https://actions.google.com/sounds/v1/ambiences/arcade_room.ogg',
                            convention:'https://actions.google.com/sounds/v1/ambiences/convention_hall_ambience_noise.ogg',
                            crickets:'https://actions.google.com/sounds/v1/ambiences/crickets_with_distant_traffic.ogg',
                            bonfire:'https://actions.google.com/sounds/v1/ambiences/daytime_forrest_bonfire.ogg',
                            factory:'https://actions.google.com/sounds/v1/ambiences/factory_background.ogg',
                            barn:'https://actions.google.com/sounds/v1/ambiences/inside_barn_with_chickens.ogg',
                            jungle_day:'https://actions.google.com/sounds/v1/ambiences/jungle_atmosphere_afternoon.ogg',
                            jungle_night:'https://actions.google.com/sounds/v1/ambiences/jungle_atmosphere_night.ogg',
                            jungle_rapids:'https://actions.google.com/sounds/v1/ambiences/jungle_small_rapids.ogg',
                            kids_playing:'https://actions.google.com/sounds/v1/ambiences/kids_playing.ogg',
                            kids_night:'https://actions.google.com/sounds/v1/ambiences/kids_playing_at_night.ogg',
                            lake_wind:'https://actions.google.com/sounds/v1/ambiences/lake_wind_ambience.ogg',
                            laundromat:'https://actions.google.com/sounds/v1/ambiences/laundromat_sounds.ogg',
                            highway:'https://actions.google.com/sounds/v1/ambiences/morning_highway_in_distance.ogg',
                            dog_barking:'https://actions.google.com/sounds/v1/ambiences/outdoor_ambience_dog_barking.ogg',
                            farm:'https://actions.google.com/sounds/v1/ambiences/outdoor_farm_sounds.ogg',
                            farm_traffic:'https://actions.google.com/sounds/v1/ambiences/outdoor_sounds_farm_traffic.ogg',
                            dog_outdoor:'https://actions.google.com/sounds/v1/ambiences/outdoor_sounds_with_dog.ogg',
                            whirr:'https://actions.google.com/sounds/v1/ambiences/outdoor_sounds_with_whirr.ogg',
                            retail:'https://actions.google.com/sounds/v1/ambiences/retail_background_noises.ogg',
                            outdoor_gathering:'https://actions.google.com/sounds/v1/ambiences/small_outdoor_gathering.ogg',
                            marketplace:'https://actions.google.com/sounds/v1/ambiences/small_outdoor_marketplace.ogg',
                            spring_forest:'https://actions.google.com/sounds/v1/ambiences/spring_day_forest.ogg',
                            subway:'https://actions.google.com/sounds/v1/ambiences/subway_station_nyc.ogg',
                            beach_parking:'https://actions.google.com/sounds/v1/ambiences/summer_beach_parking_lot.ogg',
                            swoosh:'https://actions.google.com/sounds/v1/ambiences/swoosh.ogg',
                            truck_beeping:'https://actions.google.com/sounds/v1/ambiences/truck_beeping.ogg',
                            warm_afternoon:'https://actions.google.com/sounds/v1/ambiences/warm_afternoon_outdoors.ogg',
                            warm_evening:'https://actions.google.com/sounds/v1/ambiences/warm_evening_outdoors.ogg',
                            outdoor_event:'https://actions.google.com/sounds/v1/ambiences/outdoor_event_background_noise.ogg',
                        },
                        toggleSound(id) {
                            if (this.sound === id) { this.stop(); return; }
                            this.stop();
                            this.sound = id;
                            this.audio = new Audio(this.urls[id]);
                            this.audio.loop = true;
                            this.audio.volume = 0.4;
                            this.audio.play().catch(() => {});
                        },
                        stop() {
                            this.sound = null;
                            if (this.audio) { this.audio.pause(); this.audio = null; }
                        },
                    });
                });
            }
        </script>
    </head>
    <body class="font-sans antialiased min-h-screen">
        <div class="min-h-screen bg-cream text-on-surface dark:bg-midnight-950 dark:text-inverse-on-surface">
            @hasSection('app-shell')
                @yield('app-shell')
            @else
                {{ $slot }}
            @endif
        </div>
    </body>
</html>
