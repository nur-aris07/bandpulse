<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuestionSetRequest;
use App\Models\QuestionSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuestionBankController extends Controller
{
    public function index(Request $request): View
    {
        $skill = $request->query('skill');

        $sets = QuestionSet::query()
            ->with(['items', 'assignments.cycle'])
            ->when($skill, fn ($q) => $q->where('skill', $skill))
            ->orderBy('skill')
            ->orderBy('set_code')
            ->get();

        return view('question-bank.index', [
            'sets' => $sets,
            'selectedSkill' => $skill,
            'skills' => ['listening', 'reading', 'writing', 'speaking', 'academic'],
        ]);
    }

    public function store(StoreQuestionSetRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $set = QuestionSet::query()->create([
                ...$data,
                'is_active' => true,
            ]);

            foreach ($items as $item) {
                if (! empty($item['part_or_task']) && ! empty($item['prompt_text'])) {
                    $set->items()->create($item);
                }
            }
        });

        return back()->with('status', 'Set soal baru berhasil ditambahkan ke bank soal.');
    }

    public function update(StoreQuestionSetRequest $request, QuestionSet $questionSet): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($questionSet, $data): void {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $questionSet->update($data);

            if ($items !== []) {
                $questionSet->items()->delete();
                foreach ($items as $item) {
                    if (! empty($item['part_or_task']) && ! empty($item['prompt_text'])) {
                        $questionSet->items()->create($item);
                    }
                }
            }
        });

        return back()->with('status', "Set soal {$questionSet->set_code} berhasil diperbarui.");
    }

    public function toggle(QuestionSet $questionSet): RedirectResponse
    {
        $questionSet->update(['is_active' => ! $questionSet->is_active]);

        return back()->with('status', "Status aktif {$questionSet->set_code} berhasil diubah.");
    }
}
