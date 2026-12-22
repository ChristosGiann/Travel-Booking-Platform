<?php

namespace App\Http\Requests;

use DateTimeImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CalendarRangeRequest extends FormRequest
{
    public function rules(): array
    {
        $date = ['required', 'date_format:Y-m-d', 'not_regex:/^0000-/'];

        return ['from' => $date, 'to' => [...$date, 'after_or_equal:from']];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $start = new DateTimeImmutable($this->input('from'));
            $end = new DateTimeImmutable($this->input('to'));
            if ($start->diff($end)->days > 365) {
                $validator->errors()->add('to', 'The date range may contain at most 366 days.');
            }
        }];
    }
}
