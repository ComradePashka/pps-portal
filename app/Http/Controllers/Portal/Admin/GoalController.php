<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Models\Brand;
use App\Models\FundingGoal;
use App\Services\RichText;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

/**
 * What the Brand collects money for.
 */
class GoalController extends AdminController
{
    public function __construct(private readonly RichText $text) {}

    public function index(Brand $brand): Response
    {
        return $this->render('Goals', $brand, [
            'goals' => $brand->goals()->withCollected()->get()->map(fn (FundingGoal $goal): array => [
                ...$goal->only(['id', 'title', 'target_cents', 'is_published']),
                'collected_cents' => (int) $goal->collected_cents,
                'completed' => $goal->completed_at !== null,
            ]),
        ]);
    }

    public function create(Brand $brand): Response
    {
        return $this->render('GoalEditor', $brand, ['goal' => null]);
    }

    public function edit(Brand $brand, FundingGoal $goal): Response
    {
        return $this->render('GoalEditor', $brand, [
            'goal' => [
                ...$goal->only(['id', 'title', 'slug', 'summary', 'body', 'position', 'is_published']),
                'target' => Money::decimal($goal->target_cents),
                'completed' => $goal->completed_at !== null,
                'path' => $goal->path(),
                'cover' => $this->picked($goal->cover),
            ],
        ]);
    }

    public function store(Request $request, Brand $brand): RedirectResponse
    {
        $goal = $brand->goals()->create($this->validated($request, $brand, null));

        return redirect()->route('admin.goals.edit', [$brand, $goal])->with('status', 'Goal created.');
    }

    public function update(Request $request, Brand $brand, FundingGoal $goal): RedirectResponse
    {
        $goal->update($this->validated($request, $brand, $goal));

        return back()->with('status', 'Goal saved.');
    }

    public function destroy(Brand $brand, FundingGoal $goal): RedirectResponse
    {
        if ($goal->donations()->exists()) {
            throw ValidationException::withMessages(['page' => 'This goal has donations. Mark it as done or hide it instead.']);
        }

        $goal->delete();

        return redirect()->route('admin.goals.index', $brand)->with('status', 'Goal deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Brand $brand, ?FundingGoal $goal): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRule(),
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:400000'],
            'target' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'cover_id' => ['nullable', $this->ownImage($brand)],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], ['target.regex' => 'Write the amount like 45 or 45.50.', 'target.not_regex' => 'The goal needs an amount.']);

        return [
            'title' => $data['title'],
            'slug' => FundingGoal::freeSlug($brand, $data['slug'] ?? $goal->slug ?? $data['title'], 'goal', $goal?->id),
            'summary' => $data['summary'] ?? null,
            'body' => $this->text->clean($data['body'] ?? null),
            'target_cents' => Money::cents($data['target']),
            'cover_id' => $data['cover_id'] ?? null,
            'position' => $request->integer('position'),
            'is_published' => $request->boolean('is_published'),
            'completed_at' => $request->boolean('completed') ? ($goal->completed_at ?? now()) : null,
        ];
    }
}
