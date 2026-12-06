<p>Hi {{ $booking->user->name }},</p>
<p>A reminder that you have <strong>{{ $booking->facility->name }}</strong> booked on
{{ $booking->starts_at->format('l j F Y') }}, {{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}.</p>
<p>If you no longer need it, please cancel it so someone else can use the slot.</p>
<p>Tempah</p>
