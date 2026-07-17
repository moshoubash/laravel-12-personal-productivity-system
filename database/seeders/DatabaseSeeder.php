<?php

namespace Database\Seeders;

use App\Models\LifeArea;
use App\Models\ReadingItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        if (!$user) {
            $user = User::factory()->create([
                'name' => 'Demo User',
                'email' => 'demo@lifeos.app',
                'password' => bcrypt('password'),
            ]);
        }

        $areas = [
            ['name' => 'Work', 'slug' => 'work', 'color' => '#7c3aed', 'icon' => '💼'],
            ['name' => 'Study', 'slug' => 'study', 'color' => '#3b82f6', 'icon' => '📖'],
            ['name' => 'Health', 'slug' => 'health', 'color' => '#14b8a6', 'icon' => '🏃'],
            ['name' => 'Personal', 'slug' => 'personal', 'color' => '#f59e0b', 'icon' => '🌿'],
        ];

        foreach ($areas as $i => $a) {
            LifeArea::firstOrCreate(
                ['user_id' => $user->id, 'slug' => $a['slug']],
                array_merge($a, ['sort_order' => $i])
            );
        }

        $recs = [
            [
                'title' => 'The Science of Well-Being',
                'summary' => 'Yale’s popular course on what actually increases happiness, based on psychological research rather than intuition.',
                'author' => 'Laurie Santos',
                'type' => 'course',
                'tags' => ['happiness', 'psychology'],
                'source_url' => 'https://www.coursera.org/learn/the-science-of-well-being',
            ],
            [
                'title' => 'Thinking, Fast and Slow',
                'summary' => 'A landmark book on the two systems that drive the way we think — intuitive vs. deliberate reasoning.',
                'author' => 'Daniel Kahneman',
                'type' => 'book',
                'tags' => ['nlp', 'cognition'],
                'source_url' => 'https://en.wikipedia.org/wiki/Thinking,_Fast_and_Slow',
            ],
            [
                'title' => 'Flow: The Psychology of Optimal Experience',
                'summary' => 'Mihaly Csikszentmihalyi on the state of deep focus where challenge meets skill — core to productive work.',
                'author' => 'Mihaly Csikszentmihalyi',
                'type' => 'book',
                'tags' => ['focus', 'psychology'],
                'source_url' => 'https://en.wikipedia.org/wiki/Flow_(psychology)',
            ],
            [
                'title' => 'Atomic Habits',
                'summary' => 'A practical framework for building good habits and breaking bad ones through tiny, incremental changes.',
                'author' => 'James Clear',
                'type' => 'book',
                'tags' => ['productivity', 'habits'],
                'source_url' => 'https://jamesclear.com/atomic-habits',
            ],
            [
                'title' => 'Self-Determination Theory and Motivation',
                'summary' => 'Research paper on autonomy, competence, and relatedness as the pillars of intrinsic motivation.',
                'author' => 'Deci & Ryan',
                'type' => 'paper',
                'tags' => ['motivation', 'psychology'],
                'source_url' => 'https://selfdeterminationtheory.org/',
            ],
            [
                'title' => 'Deep Work',
                'summary' => 'Cal Newport on the superpower of focused, distraction-free work in a noisy world.',
                'author' => 'Cal Newport',
                'type' => 'book',
                'tags' => ['focus', 'productivity'],
                'source_url' => 'https://www.calnewport.com/books/deep-work/',
            ],
            [
                'title' => 'The Cognitive Benefits of Mindfulness',
                'summary' => 'A review of studies linking mindfulness meditation to attention, memory, and emotional regulation.',
                'author' => 'Norman Farb et al.',
                'type' => 'paper',
                'tags' => ['mental-health', 'nlp'],
                'source_url' => 'https://www.ncbi.nlm.nih.gov/pmc/articles/PMC3679190/',
            ],
            [
                'title' => 'Getting Things Done',
                'summary' => 'David Allen’s classic method for stress-free productivity through trusted external capture systems.',
                'author' => 'David Allen',
                'type' => 'book',
                'tags' => ['productivity'],
                'source_url' => 'https://gettingthingsdone.com/',
            ],
        ];

        foreach ($recs as $r) {
            ReadingItem::firstOrCreate(
                ['user_id' => $user->id, 'title' => $r['title']],
                array_merge($r, ['is_recommendation' => true, 'is_saved' => false, 'status' => 'to_read', 'progress' => 0])
            );
        }
    }
}
