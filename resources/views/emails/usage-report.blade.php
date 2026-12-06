<p>Usage report for <strong>{{ $tenant->name }}</strong>, {{ $date->format('l j F Y') }}.</p>
<ul>
    <li>{{ $bookings }} bookings</li>
    <li>{{ $cancelled }} cancelled</li>
</ul>
@if ($busiest)
<p>Busiest facilities:</p>
<ul>
    @foreach ($busiest as $name => $count)
        <li>{{ $name }}: {{ $count }}</li>
    @endforeach
</ul>
@endif
<p>Tempah</p>
