<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Enums\FieldType;
use App\Models\Brand;
use App\Models\Form;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

/**
 * The form builder.
 */
class FormController extends AdminController
{
    public function index(Brand $brand): Response
    {
        return $this->render('Forms', $brand, [
            'forms' => $brand->forms->map(fn (Form $form): array => [...$form->only(['id', 'name']), 'questions' => count($form->fields)]),
        ]);
    }

    public function create(Brand $brand): Response
    {
        return $this->render('FormEditor', $brand, ['form' => null]);
    }

    public function edit(Brand $brand, Form $form): Response
    {
        return $this->render('FormEditor', $brand, ['form' => $form->only(['id', 'name', 'intro', 'submit_label', 'success_message', 'fields'])]);
    }

    public function store(Request $request, Brand $brand): RedirectResponse
    {
        $form = $brand->forms()->create($this->validated($request));

        return redirect()->route('admin.forms.edit', [$brand, $form])->with('status', 'Form created. Choose it in a service or page to show it.');
    }

    public function update(Request $request, Brand $brand, Form $form): RedirectResponse
    {
        $form->update($this->validated($request));

        return back()->with('status', 'Form saved.');
    }

    public function destroy(Brand $brand, Form $form): RedirectResponse
    {
        $form->delete();

        return redirect()->route('admin.forms.index', $brand)->with('status', 'Form deleted. Requests sent with it are kept.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'submit_label' => ['nullable', 'string', 'max:60'],
            'success_message' => ['nullable', 'string', 'max:500'],
            'fields' => ['present', 'array', 'max:40'],
            'fields.*.key' => ['nullable', 'string', 'regex:/^f_[a-z0-9]{8}$/', 'distinct'],
            'fields.*.label' => ['required', 'string', 'max:255'],
            'fields.*.type' => ['required', Rule::enum(FieldType::class)],
            'fields.*.help' => ['nullable', 'string', 'max:500'],
            'fields.*.required' => ['boolean'],
            'fields.*.options' => ['nullable', 'array', 'max:50'],
            'fields.*.options.*' => ['nullable', 'string', 'max:255'],
        ], attributes: ['fields.*.label' => 'question']);

        $fields = array_map(function (array $field): array {
            $options = FieldType::from($field['type'])->hasOptions() ? array_values(array_unique(array_filter(array_map(trim(...), $field['options'] ?? []), filled(...)))) : [];

            if ($options === [] && FieldType::from($field['type'])->hasOptions()) {
                throw ValidationException::withMessages(['fields' => "Add at least one choice to “{$field['label']}”."]);
            }

            return [
                // The key ties an answer to its question, also after the label changes.
                'key' => $field['key'] ?? 'f_'.Str::lower(Str::random(8)),
                'type' => $field['type'],
                'label' => $field['label'],
                'help' => $field['help'] ?? null,
                'required' => (bool) ($field['required'] ?? false),
                'options' => $options,
            ];
        }, array_values($data['fields']));

        return [...$data, 'submit_label' => $data['submit_label'] ?? 'Send request', 'fields' => $fields];
    }
}
