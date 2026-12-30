<?php

namespace App\Http\Controllers\Brand;

use App\Actions\SubmitForm;
use App\Models\Form;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FormController extends BrandController
{
    public function __invoke(Request $request, int $form, SubmitForm $submit): RedirectResponse
    {
        $brand = $this->brand();
        /** @var Form $form */
        $form = $brand->forms()->findOrFail($form);
        // A form is open to the public only where the owner has put it.
        $service = $request->filled('service_id') ? $brand->services()->published()->where('form_id', $form->id)->findOrFail($request->integer('service_id')) : null;
        abort_if($service === null && $brand->pages()->published()->where('form_id', $form->id)->doesntExist(), 404);

        $success = back()->with('status', $form->success_message ?? 'Thank you! We have received your request and will contact you soon.');

        // People do not see this field, so only a robot fills it in.
        if ($request->filled('website')) {
            return $success;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'min:4', 'max:100'],
            ...$form->answerRules(),
        ], ['required_without' => 'Give us an email address or a phone number, so we can answer you.'],
            collect($form->fields)->mapWithKeys(fn (array $field): array => [
                "answers.{$field['key']}" => "“{$field['label']}”",
                "answers.{$field['key']}.*" => "“{$field['label']}”",
            ])->all());

        $submit->handle($form, $service, ['name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null], $data['answers'] ?? []);

        return $success;
    }
}
