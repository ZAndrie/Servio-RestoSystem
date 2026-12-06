<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class DailyReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_date' => ['nullable', 'date_format:Y-m-d', 'required_with:end_date'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'required_with:start_date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $startDate = $this->input('start_date');
                $endDate = $this->input('end_date');

                if (is_string($startDate) && is_string($endDate)) {
                    $timezone = (string) config('app.timezone', 'Asia/Manila');
                    $start = Carbon::createFromFormat('!Y-m-d', $startDate, $timezone);
                    $end = Carbon::createFromFormat('!Y-m-d', $endDate, $timezone);

                    if ($start && $end && $start->diffInDays($end) > 366) {
                        $validator->errors()->add(
                            'end_date',
                            'Date range cannot exceed 366 days.'
                        );
                    }
                }
            },
        ];
    }
}
