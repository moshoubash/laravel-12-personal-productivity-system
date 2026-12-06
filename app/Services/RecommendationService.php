<?php

namespace App\Services;

use App\Models\ReadingItem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecommendationService
{
    private const TOPICS = [
        'psychology', 'productivity', 'habits', 'creativity', 'leadership',
        'philosophy', 'science', 'health', 'history', 'technology',
        'business', 'art', 'education', 'writing', 'programming',
        'design', 'career', 'culture', 'nature', 'society',
        'mindfulness', 'economics', 'politics', 'relationships',
    ];

    private const API_SOURCES = ['devto', 'openlibrary', 'wikipedia', 'hackernews'];

    public function fresh(): array
    {
        $topics = $this->pickTopics();
        $assignments = $this->assignSources(count($topics));
        $items = [];

        foreach ($topics as $i => $topic) {
            $result = match ($assignments[$i]) {
                'devto' => $this->fromDevto($topic),
                'openlibrary' => $this->fromOpenLibrary($topic),
                'wikipedia' => $this->fromWikipedia($topic),
                'hackernews' => $this->fromHackerNews($topic),
                default => $this->fromDevto($topic),
            };
            if ($result) $items[] = $result;
        }

        return $items;
    }

    public function frontPageHackerNews(int $limit = 12, bool $forceRefresh = false): array
    {
        $cacheKey = 'hn_front_page_' . $limit;
        if ($forceRefresh) {
            cache()->forget($cacheKey);
        }

        return cache()->remember($cacheKey, now()->addMinutes(30), function () use ($limit) {
            try {
                $response = Http::timeout(8)->get('https://hn.algolia.com/api/v1/search', [
                    'tags' => 'front_page',
                    'hitsPerPage' => $limit,
                ]);

                if (!$response->successful()) {
                    return [];
                }

                $hits = $response->json('hits') ?? [];

                return collect($hits)
                    ->filter(fn ($hit) => !empty($hit['title']))
                    ->map(function ($hit) {
                        $id = $hit['objectID'] ?? '';
                        $hnUrl = $id ? "https://news.ycombinator.com/item?id={$id}" : '';
                        $url = !empty($hit['url']) ? $hit['url'] : $hnUrl;

                        return [
                            'id' => $id,
                            'title' => $hit['title'],
                            'url' => $url,
                            'hn_url' => $hnUrl,
                            'author' => $hit['author'] ?? 'hn',
                            'points' => (int) ($hit['points'] ?? 0),
                            'comments' => (int) ($hit['num_comments'] ?? 0),
                        ];
                    })
                    ->values()
                    ->all();
            } catch (\Exception $e) {
                Log::warning('Hacker News front page fetch failed', ['error' => $e->getMessage()]);
                return [];
            }
        });
    }

    public function refresh(): int
    {
        $userId = auth()->id();

        ReadingItem::where('user_id', $userId)->where('is_recommendation', true)->delete();

        $items = $this->fresh();
        $batch = [];

        foreach ($items as $data) {
            $batch[] = [
                'user_id' => $userId,
                'title' => mb_substr($data['title'], 0, 255),
                'summary' => mb_substr($data['summary'], 0, 500),
                'source_url' => $data['url'],
                'author' => $data['author'],
                'type' => $data['type'],
                'tags' => json_encode(array_slice($data['tags'], 0, 5)),
                'is_recommendation' => true,
                'is_saved' => false,
                'status' => 'to_read',
                'progress' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($batch) {
            ReadingItem::insert($batch);
        }

        cache()->put('recommendations_refreshed_at_'.$userId, now(), now()->addDay());

        return count($batch);
    }

    private function pickTopics(): array
    {
        $seed = abs(crc32(auth()->user()->email ?? auth()->id()));
        $dayOffset = now()->dayOfYear * 7;
        $count = count(self::TOPICS);
        $picked = [];
        $i = 0;

        while (count($picked) < min(8, $count)) {
            $idx = abs(($dayOffset + $seed + $i * 13) % $count);
            $topic = self::TOPICS[$idx];
            if (!in_array($topic, $picked)) $picked[] = $topic;
            $i++;
        }

        return $picked;
    }

    private function assignSources(int $count): array
    {
        $seed = abs(crc32(auth()->user()->email ?? auth()->id()));
        $assignments = [];
        for ($i = 0; $i < $count; $i++) {
            $idx = abs(($i * 11 + now()->dayOfYear + $seed * 3) % count(self::API_SOURCES));
            $assignments[] = self::API_SOURCES[$idx];
        }
        return $assignments;
    }

    private function fromDevto(string $topic): ?array
    {
        try {
            $page = max(1, crc32($topic . now()->dayOfYear) % 5 + 1);
            $response = Http::timeout(8)->get('https://dev.to/api/articles', [
                'tag' => $topic,
                'per_page' => 8,
                'page' => $page,
            ]);
            if (!$response->successful()) return $this->fallbackTopic($topic, 'article');
            $articles = $response->json();
            if (empty($articles)) return $this->fallbackTopic($topic, 'article');

            $article = $articles[array_rand($articles)];
            $title = $article['title'] ?? '';
            $description = $article['description'] ?? '';
            $url = $article['url'] ?? '';

            if (!$title) return $this->fallbackTopic($topic, 'article');

            return [
                'title' => $title,
                'summary' => $description ?: "An article about {$topic}.",
                'url' => $url,
                'author' => $article['user']['name'] ?? 'Unknown',
                'type' => 'article',
                'tags' => array_filter([
                    $article['tag_list'][0] ?? $topic,
                    $article['tag_list'][1] ?? null,
                    $article['tag_list'][2] ?? null,
                ]),
            ];
        } catch (\Exception $e) {
            Log::warning('Dev.to fetch failed', ['topic' => $topic, 'error' => $e->getMessage()]);
            return $this->fallbackTopic($topic, 'article');
        }
    }

    private function fromOpenLibrary(string $topic): ?array
    {
        try {
            $subjects = ['self-help', 'psychology', 'science', 'history', 'philosophy', 'technology', 'art', 'business'];
            $subject = $subjects[crc32($topic . now()->dayOfYear) % count($subjects)];
            $page = max(1, crc32($topic) % 5 + 1);

            $response = Http::timeout(8)->get('https://openlibrary.org/search.json', [
                'q' => $topic,
                'subject' => $subject,
                'limit' => 8,
                'page' => $page,
                'fields' => 'title,author_name,first_sentence,subject,key',
                'sort' => 'rating',
            ]);
            if (!$response->successful()) return $this->fallbackTopic($topic, 'book');
            $docs = $response->json('docs') ?? [];

            if (empty($docs)) {
                $response = Http::timeout(8)->get('https://openlibrary.org/search.json', [
                    'q' => $topic,
                    'limit' => 5,
                ]);
                $docs = $response->json('docs') ?? [];
                if (empty($docs)) return $this->fallbackTopic($topic, 'book');
            }

            $doc = $docs[array_rand($docs)];
            $title = $doc['title'] ?? '';
            if (!$title) return $this->fallbackTopic($topic, 'book');

            return [
                'title' => $title,
                'summary' => $doc['first_sentence'][0] ?? "A book exploring ideas around {$topic}.",
                'url' => isset($doc['key']) ? "https://openlibrary.org{$doc['key']}" : '',
                'author' => $doc['author_name'][0] ?? 'Unknown',
                'type' => 'book',
                'tags' => array_filter(array_slice($doc['subject'] ?? [$topic], 0, 3)),
            ];
        } catch (\Exception $e) {
            Log::warning('OpenLibrary fetch failed', ['topic' => $topic, 'error' => $e->getMessage()]);
            return $this->fallbackTopic($topic, 'book');
        }
    }

    private function fromWikipedia(string $topic): ?array
    {
        try {
            $response = Http::timeout(8)->get('https://en.wikipedia.org/w/api.php', [
                'action' => 'query',
                'list' => 'search',
                'srsearch' => $topic,
                'format' => 'json',
                'srlimit' => 10,
                'srinfo' => 'totalhits',
            ]);
            if (!$response->successful()) return $this->fallbackTopic($topic, 'article');
            $results = $response->json('query.search') ?? [];
            if (empty($results)) return $this->fallbackTopic($topic, 'article');

            $page = $results[array_rand($results)];
            $pageTitle = $page['title'] ?? '';
            if (!$pageTitle) return $this->fallbackTopic($topic, 'article');

            $summary = Http::timeout(8)->get(
                "https://en.wikipedia.org/api/rest_v1/page/summary/" . urlencode($pageTitle)
            );

            if ($summary->successful()) {
                $data = $summary->json();
                return [
                    'title' => $data['title'] ?? $pageTitle,
                    'summary' => $data['extract'] ?? $data['description'] ?? "A Wikipedia article covering {$topic}.",
                    'url' => $data['content_urls']['desktop']['page']
                        ?? "https://en.wikipedia.org/wiki/" . urlencode(str_replace(' ', '_', $pageTitle)),
                    'author' => 'Wikipedia',
                    'type' => 'article',
                    'tags' => [$topic, 'encyclopedia'],
                ];
            }

            return [
                'title' => $pageTitle,
                'summary' => strip_tags($page['snippet'] ?? "A Wikipedia article covering {$topic}."),
                'url' => "https://en.wikipedia.org/wiki/" . urlencode(str_replace(' ', '_', $pageTitle)),
                'author' => 'Wikipedia',
                'type' => 'article',
                'tags' => [$topic, 'encyclopedia'],
            ];
        } catch (\Exception $e) {
            Log::warning('Wikipedia fetch failed', ['topic' => $topic, 'error' => $e->getMessage()]);
            return $this->fallbackTopic($topic, 'article');
        }
    }

    private function fromHackerNews(string $topic): ?array
    {
        try {
            $response = Http::timeout(8)->get('https://hn.algolia.com/api/v1/search', [
                'query' => $topic,
                'tags' => 'story',
                'hitsPerPage' => 10,
            ]);
            if (!$response->successful()) {
                return $this->fallbackTopic($topic, 'article');
            }

            $hits = collect($response->json('hits') ?? [])
                ->filter(fn ($h) => !empty($h['title']))
                ->values();

            if ($hits->isEmpty()) {
                return $this->fallbackTopic($topic, 'article');
            }

            $hit = $hits->random();
            $id = $hit['objectID'] ?? '';
            $hnUrl = $id ? "https://news.ycombinator.com/item?id={$id}" : '';
            $url = !empty($hit['url']) ? $hit['url'] : $hnUrl;
            $points = (int) ($hit['points'] ?? 0);
            $comments = (int) ($hit['num_comments'] ?? 0);

            return [
                'title' => $hit['title'],
                'summary' => "Hacker News story ({$points} points, {$comments} comments) on {$topic}.",
                'url' => $url,
                'author' => $hit['author'] ?? 'HN',
                'type' => 'article',
                'tags' => [$topic, 'hackernews'],
            ];
        } catch (\Exception $e) {
            Log::warning('Hacker News fetch failed', ['topic' => $topic, 'error' => $e->getMessage()]);
            return $this->fallbackTopic($topic, 'article');
        }
    }

    private function fallbackTopic(string $topic, string $type): array
    {
        $title = match ($topic) {
            'psychology' => 'The Power of Habit: Why We Do What We Do',
            'productivity' => 'Getting Things Done: The Art of Stress-Free Productivity',
            'habits' => 'Atomic Habits: An Easy & Proven Way to Build Good Habits',
            'creativity' => 'The Creative Act: A Way of Being',
            'leadership' => 'Leaders Eat Last: Why Some Teams Pull Together',
            'philosophy' => 'Meditations: A New Translation by Marcus Aurelius',
            'science' => 'A Brief History of Time by Stephen Hawking',
            'health' => 'Why We Sleep: Unlocking the Power of Sleep and Dreams',
            'history' => 'Sapiens: A Brief History of Humankind',
            'technology' => 'The Innovators: How a Group of Hackers Changed the World',
            'business' => 'Zero to One: Notes on Startups, or How to Build the Future',
            'art' => 'The Story of Art by E.H. Gombrich',
            'education' => 'The Elements of Style: Essential Writing Guide',
            'writing' => 'On Writing: A Memoir of the Craft by Stephen King',
            'programming' => 'The Pragmatic Programmer: Your Journey to Mastery',
            'design' => 'The Design of Everyday Things by Don Norman',
            'career' => 'So Good They Can\'t Ignore You by Cal Newport',
            'culture' => 'The Culture Map: Breaking Through the Invisible Boundaries',
            'nature' => 'The Hidden Life of Trees: What They Feel, How They Communicate',
            'society' => 'The Social Animal by David Brooks',
            'mindfulness' => 'Wherever You Go, There You Are by Jon Kabat-Zinn',
            'economics' => 'Freakonomics: A Rogue Economist Explores the Hidden Side of Everything',
            'politics' => 'The Road to Character by David Brooks',
            'relationships' => 'The 5 Love Languages: The Secret to Love That Lasts',
            default => "Exploring the topic of {$topic}",
        };

        $author = match ($topic) {
            'psychology' => 'Charles Duhigg',
            'productivity' => 'David Allen',
            'habits' => 'James Clear',
            'creativity' => 'Rick Rubin',
            'leadership' => 'Simon Sinek',
            'philosophy' => 'Marcus Aurelius',
            'science' => 'Stephen Hawking',
            'health' => 'Matthew Walker',
            'history' => 'Yuval Noah Harari',
            'technology' => 'Walter Isaacson',
            'business' => 'Peter Thiel',
            'art' => 'E.H. Gombrich',
            'education' => 'William Strunk Jr.',
            'writing' => 'Stephen King',
            'programming' => 'David Thomas',
            'design' => 'Don Norman',
            'career' => 'Cal Newport',
            'culture' => 'Erin Meyer',
            'nature' => 'Peter Wohlleben',
            'society' => 'David Brooks',
            'mindfulness' => 'Jon Kabat-Zinn',
            'economics' => 'Steven Levitt',
            'politics' => 'David Brooks',
            'relationships' => 'Gary Chapman',
            default => 'Various',
        };

        return [
            'title' => $title,
            'summary' => "A recommended {$type} about {$topic}. Discover key insights and perspectives.",
            'url' => '',
            'author' => $author,
            'type' => $type,
            'tags' => [$topic, 'recommended'],
        ];
    }
}
