<?php

namespace Database\Seeders;

use App\Models\SetupTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The ready-made school setups offered during setup.
 *
 * Shipped rather than typed by every school: a Philippine school's grade
 * levels are the same list every time, and checking a list that is already
 * right is a very different job from typing out Kinder to Grade 12 by hand.
 *
 * Safe to run again. A template whose name is already there is left exactly
 * as it is, because the Super Admin is meant to be able to edit these and a
 * seeder that overwrote their edits would undo that on every deploy.
 */
class SetupTemplateSeeder extends Seeder
{
    /**
     * The setups to ship, as nested arrays rather than a stack of models:
     * the whole point is that this reads like the thing it describes.
     *
     * @var array<int, array{name: string, termSets: array<string, list<string>>, categories: list<array{name: string, termSet: string, levels: list<string>}>}>
     */
    private const TEMPLATES = [
        [
            'name' => 'PH K-12',
            'termSets' => [
                'Quarters' => ['Q1', 'Q2', 'Q3', 'Q4'],
                'Semesters' => ['1st Semester', '2nd Semester'],
            ],
            'categories' => [
                [
                    'name' => 'Kindergarten',
                    'termSet' => 'Quarters',
                    'levels' => ['Kinder'],
                ],
                [
                    'name' => 'Elementary',
                    'termSet' => 'Quarters',
                    'levels' => ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'],
                ],
                [
                    'name' => 'Junior High School',
                    'termSet' => 'Quarters',
                    'levels' => ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'],
                ],
                /*
                 * Senior High is its own group precisely because it runs on
                 * semesters while everything below it runs on quarters. That
                 * is the worked example the decisions document gives for why
                 * terms are set per group rather than per school.
                 */
                [
                    'name' => 'Senior High School',
                    'termSet' => 'Semesters',
                    'levels' => ['Grade 11', 'Grade 12'],
                ],
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::TEMPLATES as $position => $definition) {
            if (SetupTemplate::where('name', $definition['name'])->exists()) {
                $this->command?->info("The setup template \"{$definition['name']}\" already exists, so it was left untouched.");

                continue;
            }

            DB::transaction(fn () => $this->create($definition, $position));

            $this->command?->info("Created the setup template \"{$definition['name']}\".");
        }
    }

    /**
     * @param  array{name: string, termSets: array<string, list<string>>, categories: list<array{name: string, termSet: string, levels: list<string>}>}  $definition
     */
    private function create(array $definition, int $position): void
    {
        $template = SetupTemplate::create([
            'name' => $definition['name'],
            'position' => $position,
        ]);

        $termSets = [];

        foreach (array_values($definition['termSets']) as $index => $terms) {
            $name = array_keys($definition['termSets'])[$index];

            $termSets[$name] = $template->termSets()->create([
                'name' => $name,
                'position' => $index,
            ]);

            foreach ($terms as $termPosition => $term) {
                $termSets[$name]->terms()->create([
                    'name' => $term,
                    'position' => $termPosition,
                ]);
            }
        }

        foreach ($definition['categories'] as $index => $category) {
            $created = $template->levelCategories()->create([
                'template_term_set_id' => $termSets[$category['termSet']]->id,
                'name' => $category['name'],
                'position' => $index,
            ]);

            foreach ($category['levels'] as $levelPosition => $level) {
                $created->gradeLevels()->create([
                    'name' => $level,
                    'position' => $levelPosition,
                ]);
            }
        }
    }
}
