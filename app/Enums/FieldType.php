<?php

namespace App\Enums;

/**
 * Kinds of question an owner can put in a form.
 */
enum FieldType: string
{
    case Text = 'text';
    case LongText = 'textarea';
    case Number = 'number';
    case Date = 'date';
    case Time = 'time';
    case Link = 'url';
    case Select = 'select';
    case Choices = 'checkboxes';
    case Confirm = 'checkbox';
    case Files = 'files';

    public function hasOptions(): bool
    {
        return $this === self::Select || $this === self::Choices;
    }
}
