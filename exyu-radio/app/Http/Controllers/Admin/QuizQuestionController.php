<?php

namespace App\Http\Controllers\Admin;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class QuizQuestionController extends CrudController
{
    protected string $model = QuizQuestion::class;

    protected string $route = 'quiz-questions';

    protected string $title = 'Pitanja za kvizove';

    protected string $singular = 'pitanje';

    protected ?string $orderBy = 'quiz_id';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'quiz_id', 'label' => 'Kviz', 'type' => 'select', 'required' => true, 'options' => Quiz::all()->mapWithKeys(fn ($q) => [$q->id => $q->t('title')])->all(), 'rules' => 'required|exists:quizzes,id', 'span' => '', 'default' => request('quiz')],
            ['name' => 'sort_order', 'label' => 'Redosled', 'type' => 'number', 'rules' => 'nullable|integer|min:0|max:999', 'default' => 0, 'span' => ''],
            ['name' => 'question', 'label' => 'Pitanje', 'translatable' => true, 'required' => true, 'max' => 500],
            ['name' => 'options', 'label' => 'Ponuđeni odgovori – jedan po redu (2 do 6), isti redosled u svim jezicima', 'type' => 'textarea', 'rows' => 5, 'translatable' => true, 'required' => true, 'max' => 2000],
            ['name' => 'correct', 'label' => 'Redni broj tačnog odgovora (1 = prvi red)', 'type' => 'number', 'required' => true, 'rules' => 'required|integer|min:1|max:6', 'span' => ''],
            ['name' => 'explanation', 'label' => 'Objašnjenje posle odgovora (sa izvorom)', 'type' => 'textarea', 'rows' => 3, 'translatable' => true, 'max' => 3000],
        ];
    }

    protected function rules(?Model $item): array
    {
        $r = parent::rules($item);
        $r['options'] = ['required', 'array', function ($attr, $value, $fail) {
            $correct = (int) request('correct');
            foreach ((array) $value as $loc => $text) {
                if (blank($text)) {
                    continue;
                }
                $n = count(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
                if ($n < 2 || $n > 6) {
                    $fail(__('Potrebno je od 2 do 6 odgovora (:loc).', ['loc' => strtoupper($loc)]));
                } elseif ($correct > $n) {
                    $fail(__('Tačan odgovor broj :correct ne postoji (:loc ima :n odgovora).', ['correct' => $correct, 'loc' => strtoupper($loc), 'n' => $n]));
                }
            }
        }];

        return $r;
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $item->sort_order = (int) ($data['sort_order'] ?? 0);
    }

    public function store(Request $request)
    {
        parent::store($request);

        return redirect()->route('admin.quizzes.edit', $request->integer('quiz_id'))->with('success', __('Pitanje je dodato.'));
    }

    public function destroy(string $id)
    {
        $q = QuizQuestion::findOrFail($id);
        $quiz = $q->quiz_id;
        $q->delete();

        return redirect()->route('admin.quizzes.edit', $quiz)->with('success', __('Pitanje je obrisano.'));
    }

    protected function columns(): array
    {
        return ['quiz' => 'Kviz', 'question' => 'Pitanje', 'correct' => 'Tačan'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('quiz')->when($request->query('quiz'), fn ($q, $id) => $q->where('quiz_id', $id));
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'quiz' => e($item->quiz?->t('title')),
            'correct' => e($item->answers()[$item->correct - 1] ?? '?'),
            default => parent::column($item, $key),
        };
    }
}
