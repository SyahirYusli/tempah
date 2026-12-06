<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Facility;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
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
            'facility' => ['required', 'string', 'exists:facilities,uuid'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'purpose' => ['required', 'string', 'max:255'],
            'attendees' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $facility = $this->facility();
                $start = CarbonImmutable::parse($this->input('starts_at'));
                $end = CarbonImmutable::parse($this->input('ends_at'));

                if (! $facility->isOpenBetween($start, $end)) {
                    $validator->errors()->add('starts_at', 'The facility is closed at that time.');

                    return;
                }

                if ((int) $this->input('attendees') > $facility->capacity) {
                    $validator->errors()->add('attendees', "The facility only fits {$facility->capacity} people.");

                    return;
                }

                $taken = Booking::overlapping($facility->id, $start->toDateTimeString(), $end->toDateTimeString())->exists();

                if ($taken) {
                    $validator->errors()->add('starts_at', 'That time slot is already booked.');
                }
            },
        ];
    }

    public function facility(): Facility
    {
        return Facility::where('uuid', $this->input('facility'))->firstOrFail();
    }
}
