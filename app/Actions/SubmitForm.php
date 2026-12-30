<?php

namespace App\Actions;

use App\Enums\FieldType;
use App\Enums\InquiryStatus;
use App\Models\Contact;
use App\Models\Form;
use App\Models\Inquiry;
use App\Models\Service;
use App\Notifications\NewInquiryNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves a visitor's request, attaches it to a contact and tells the owner.
 */
class SubmitForm
{
    public const DISK = 'local';

    /**
     * @param  array{name: string, email: string|null, phone: string|null}  $sender
     * @param  array<string, mixed>  $answers  validated, by field key
     */
    public function handle(Form $form, ?Service $service, array $sender, array $answers): Inquiry
    {
        $folder = "inquiries/{$form->brand_id}/".Str::uuid7();

        $inquiry = DB::transaction(function () use ($form, $service, $sender, $answers, $folder): Inquiry {
            $contact = Contact::match($form->brand, $sender['name'], $sender['email'], $sender['phone']);

            return $form->brand->inquiries()->create([
                'contact_id' => $contact->id,
                'form_id' => $form->id,
                'service_id' => $service?->id,
                'subject' => $service->name ?? $form->name,
                'sender' => $sender,
                'answers' => array_map(fn (array $field): array => [
                    'label' => $field['label'],
                    'type' => $field['type'],
                    'value' => $this->value($field, $answers[$field['key']] ?? null, $folder),
                ], $form->fields),
                'status' => InquiryStatus::New,
            ]);
        });

        Notification::route('mail', $form->brand->notificationEmails())->notify(new NewInquiryNotification($inquiry));

        return $inquiry;
    }

    /**
     * @param  array{type: string}  $field
     */
    private function value(array $field, mixed $value, string $folder): mixed
    {
        return match (FieldType::from($field['type'])) {
            FieldType::Confirm => filter_var($value, FILTER_VALIDATE_BOOL) || $value === 'on',
            FieldType::Files => array_values(array_map(fn (UploadedFile $file): array => [
                'name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'path' => $file->store($folder, self::DISK),
            ], Arr::wrap($value))),
            default => $value,
        };
    }

    public static function deleteFiles(Inquiry $inquiry): void
    {
        foreach ($inquiry->answers as $answer) {
            if ($answer['type'] === FieldType::Files->value) {
                Storage::disk(self::DISK)->delete(array_column($answer['value'], 'path'));
            }
        }
    }
}
