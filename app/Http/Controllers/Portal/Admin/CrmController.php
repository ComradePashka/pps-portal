<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Actions\SubmitForm;
use App\Enums\ContactStage;
use App\Enums\FieldType;
use App\Enums\InquiryStatus;
use App\Models\Brand;
use App\Models\Contact;
use App\Models\Inquiry;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Requests from forms, and the people behind them.
 */
class CrmController extends AdminController
{
    public function inquiries(Request $request, Brand $brand): Response
    {
        $status = InquiryStatus::tryFrom((string) $request->string('status'));
        $inquiries = $brand->inquiries()
            ->when($status, fn (Builder $query) => $query->where('status', $status), fn (Builder $query) => $query->where('status', '!=', InquiryStatus::Spam))
            ->latest()->orderByDesc('id')->paginate(30)->withQueryString();

        return $this->render('Inquiries', $brand, [
            'inquiries' => $inquiries->map(fn (Inquiry $inquiry): array => $this->summary($inquiry))->values(),
            'pages' => $this->pages($inquiries),
            'status' => $status->value ?? '',
            'statuses' => array_column(InquiryStatus::cases(), 'value'),
        ]);
    }

    public function inquiry(Brand $brand, Inquiry $inquiry): Response
    {
        return $this->render('Inquiry', $brand, [
            'inquiry' => [
                ...$this->summary($inquiry),
                'notes' => $inquiry->notes,
                'sender' => $inquiry->sender,
                'contact_id' => $inquiry->contact_id,
                // Storage paths stay on the server; files are fetched by position.
                'answers' => array_map(fn (array $answer): array => $answer['type'] === FieldType::Files->value
                    ? [...$answer, 'value' => array_column($answer['value'], 'name')]
                    : $answer, $inquiry->answers),
            ],
            'statuses' => array_column(InquiryStatus::cases(), 'value'),
        ]);
    }

    public function updateInquiry(Request $request, Brand $brand, Inquiry $inquiry): RedirectResponse
    {
        $inquiry->update($request->validate(['status' => ['required', Rule::enum(InquiryStatus::class)], 'notes' => ['nullable', 'string', 'max:10000']]));

        return back()->with('status', 'Saved.');
    }

    public function destroyInquiry(Brand $brand, Inquiry $inquiry): RedirectResponse
    {
        $inquiry->delete();
        SubmitForm::deleteFiles($inquiry);

        return redirect()->route('admin.inquiries.index', $brand)->with('status', 'Request deleted.');
    }

    public function file(Brand $brand, Inquiry $inquiry, int $answer, int $file): StreamedResponse
    {
        $found = $inquiry->answers[$answer] ?? null;
        abort_unless($found !== null && $found['type'] === FieldType::Files->value && isset($found['value'][$file]), 404);

        // Always a download: a visitor's file must never open as a page of the portal.
        return Storage::disk(SubmitForm::DISK)->download($found['value'][$file]['path'], $found['value'][$file]['name'], ['X-Content-Type-Options' => 'nosniff']);
    }

    public function contacts(Request $request, Brand $brand): Response
    {
        $stage = ContactStage::tryFrom((string) $request->string('stage'));
        $search = (string) $request->string('q');
        $contacts = $brand->contacts()->search($search)
            ->when($stage, fn (Builder $query) => $query->where('stage', $stage), fn (Builder $query) => $query->where('stage', '!=', ContactStage::Archived))
            ->withCount(['inquiries', 'orders'])->latest()->orderByDesc('id')->paginate(30)->withQueryString();

        return $this->render('Contacts', $brand, [
            'contacts' => $contacts->map(fn (Contact $contact): array => $contact->only(['id', 'name', 'email', 'phone', 'stage', 'inquiries_count', 'orders_count']))->values(),
            'pages' => $this->pages($contacts),
            'filter' => ['q' => $search, 'stage' => $stage->value ?? ''],
            'stages' => array_column(ContactStage::cases(), 'value'),
        ]);
    }

    public function contact(Brand $brand, Contact $contact): Response
    {
        return $this->render('Contact', $brand, [
            'contact' => $contact->only(['id', 'name', 'email', 'phone', 'stage', 'notes']),
            'inquiries' => $contact->inquiries->map(fn (Inquiry $inquiry): array => $this->summary($inquiry)),
            'orders' => $contact->orders->map(fn (Order $order): array => [...$order->only(['id', 'total_cents']), 'status' => $order->status->label(), 'date' => $order->created_at->toIso8601String()]),
            'stages' => array_column(ContactStage::cases(), 'value'),
        ]);
    }

    public function updateContact(Request $request, Brand $brand, Contact $contact): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email:rfc', 'lowercase', 'max:255', Rule::unique('contacts')->where('brand_id', $brand->id)->ignore($contact)],
            'phone' => ['nullable', 'string', 'max:100'],
            'stage' => ['required', Rule::enum(ContactStage::class)],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
        $contact->update([...$data, 'phone_key' => Contact::phoneKey($data['phone'] ?? null)]);

        return back()->with('status', 'Contact saved.');
    }

    /** @return array<string, mixed> */
    private function summary(Inquiry $inquiry): array
    {
        return [
            ...$inquiry->only(['id', 'subject', 'status']),
            'name' => $inquiry->sender['name'],
            'date' => $inquiry->created_at->toIso8601String(),
        ];
    }
}
