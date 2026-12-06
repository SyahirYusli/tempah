@extends('layouts.app', ['title' => 'My bookings'])

@section('content')
<h1>My bookings</h1>

@if ($bookings->isEmpty())
    <p class="panel">You have no bookings yet. <a href="{{ route('facilities.index') }}">Find a facility</a>.</p>
@else
    <table>
        <thead><tr><th>When</th><th>Facility</th><th>Purpose</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($bookings as $booking)
            <tr>
                <td><a href="{{ route('bookings.show', $booking) }}">{{ $booking->starts_at->format('D j M Y, H:i') }}–{{ $booking->ends_at->format('H:i') }}</a></td>
                <td>{{ $booking->facility->name }} <span class="muted">· {{ $booking->facility->building->name }}</span></td>
                <td>{{ $booking->purpose }}</td>
                <td><span class="badge {{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td>
                <td>
                    @if ($booking->isActive() && $booking->starts_at->isFuture())
                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                            @csrf
                            <button class="btn danger" type="submit">Cancel</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $bookings->links('partials.pagination') }}
@endif
@endsection
