<p>Hi {{ $booking->user->name }},</p>
<p>We received your request for <strong>{{ $booking->facility->name }}</strong> on
{{ $booking->starts_at->format('l j F Y') }}, {{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}.</p>
<p>An admin will confirm it shortly. Reference: {{ $booking->uuid }}</p>
<p>Tempah</p>
