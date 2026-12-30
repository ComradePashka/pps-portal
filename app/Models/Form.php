<?php

namespace App\Models;

use App\Enums\FieldType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Questions an owner put together. Name and contact details are always asked.
 *
 * @property list<array{key: string, type: string, label: string, help: string|null, required: bool, options: list<string>}> $fields
 */
#[Fillable(['name', 'intro', 'submit_label', 'success_message', 'fields'])]
class Form extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['fields' => 'array'];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Validation rules for the answers, by field key.
     *
     * @return array<string, list<mixed>>
     */
    public function answerRules(): array
    {
        $rules = [];

        foreach ($this->fields as $field) {
            $type = FieldType::from($field['type']);
            $key = "answers.{$field['key']}";
            $presence = $field['required'] ? ($type === FieldType::Confirm ? 'accepted' : 'required') : 'nullable';
            $options = 'in:'.implode(',', array_map(fn (string $option): string => '"'.str_replace('"', '""', $option).'"', $field['options']));

            $rules[$key] = [$presence, ...match ($type) {
                FieldType::Text => ['string', 'max:500'],
                FieldType::LongText => ['string', 'max:5000'],
                FieldType::Number => ['numeric'],
                FieldType::Date => ['date_format:Y-m-d'],
                FieldType::Time => ['date_format:H:i'],
                FieldType::Link => ['url:http,https', 'max:500'],
                FieldType::Select => ['string', $options],
                FieldType::Choices, FieldType::Files => ['array', 'max:'.($type === FieldType::Files ? 5 : 50)],
                FieldType::Confirm => [],
            }];

            if ($type === FieldType::Choices) {
                $rules["{$key}.*"] = ['string', $options];
            } elseif ($type === FieldType::Files) {
                $rules["{$key}.*"] = ['file', 'mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif,application/pdf', 'max:10240'];
            }
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function toPublicArray(): array
    {
        return [
            ...$this->only(['id', 'intro', 'submit_label', 'fields']),
        ];
    }
}
