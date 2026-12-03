<?php

namespace App\Http\Controllers\Admin;

use App\Models\Quiz;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class QuizController extends CrudController
{
    protected string $model = Quiz::class;

    protected string $route = 'quizzes';

    protected string $title = 'Kvizovi';

    protected string $singular = 'kviz';

    protected array $searchable = ['title'];

    protected ?array $slug = ['field' => 'slug', 'from' => 'title'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Naziv kviza', 'translatable' => true, 'required' => true, 'max' => 200],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'rules' => 'nullable|string|max:170', 'span' => ''],
            ['name' => 'decade', 'label' => 'Decenija (opciono)', 'type' => 'select', 'options' => collect(range(1950, 2020, 10))->mapWithKeys(fn ($d) => [$d => $d.'-e'])->all(), 'rules' => 'nullable|integer|in:'.implode(',', range(1950, 2020, 10)), 'span' => ''],
            ['name' => 'description', 'label' => 'Kratak opis', 'type' => 'textarea', 'rows' => 3, 'translatable' => true, 'max' => 2000],
            ['name' => 'is_published', 'label' => 'Objavljen (vidljiv na sajtu kada ima bar jedno pitanje)', 'type' => 'checkbox'],
            ['type' => 'view', 'view' => 'admin.encyclopedia.quiz-questions'],
        ];
    }

    protected function columns(): array
    {
        return ['title' => 'Kviz', 'questions_count' => 'Pitanja', 'attempts_count' => 'Igranja', 'is_published' => 'Objavljen'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->withCount('questions', 'attempts');
    }
}
