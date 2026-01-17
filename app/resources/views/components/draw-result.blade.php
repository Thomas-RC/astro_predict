@props(['numbers', 'date', 'slot'])

<div class="bg-gradient-to-r from-blue-50 to-purple-50 rounded-lg shadow-md p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <h2 class="text-lg font-bold text-gray-900">Wynik Losowania</h2>
        <span class="text-sm text-gray-600">
            {{ \Carbon\Carbon::parse($date)->format('d.m.Y') }} &bull; {{ $slot === 'afternoon' ? '14:00' : '22:00' }}
        </span>
    </div>

    <div class="flex flex-wrap gap-3 justify-center sm:justify-start">
        @foreach($numbers as $number)
            <x-number-ball :number="$number" status="neutral" size="lg" />
        @endforeach
    </div>
</div>
