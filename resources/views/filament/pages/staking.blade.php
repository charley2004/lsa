@php
    use App\Services\Staking;
    $rate = fn (array $t) => $t['settled']
        ? sprintf('%d of %d (%.0f%%), needs %.0f%%', $t['won'], $t['settled'], $t['rate'], $t['break_even'])
        : 'No results yet';
    $rows = [
        'Bank' => fn ($r) => Staking::naira($r['bank']),
        'Profit or loss' => fn ($r) => ($r['profit'] > 0 ? '+' : '') . Staking::naira($r['profit']),
        'Staked so far' => fn ($r) => Staking::naira($r['staked']),
        'Waiting for results' => fn ($r) => Staking::naira($r['at_risk']),
        'Banker 2 won' => fn ($r) => $rate($r['types']['banker_2']),
        '5 odds won' => fn ($r) => $rate($r['types']['odds_5']),
        'Longest losing run' => fn ($r) => $r['losing_run'],
    ];
    $cell = 'padding: 0.625rem 0.75rem; text-align: left; vertical-align: top;';
@endphp
<x-filament-panels::page>
    @if ($blocked)
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="danger">
            <x-slot name="heading">Don't place any bets right now</x-slot>
            {{ $blocked }}
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">Money record</x-slot>
        <x-slot name="description">Test counts every slip on paper. Real counts only the slips you marked as placed. "Needs" is the win rate that breaks even at those odds.</x-slot>
        <div style="overflow-x: auto;">
            <table class="text-sm" style="width: 100%;">
                <thead>
                    <tr>
                        <td style="{{ $cell }}"></td>
                        @foreach ($records as $name => $r)<th scope="col" style="{{ $cell }}">{{ $name }}</th>@endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                    @foreach ($rows as $label => $value)
                        <tr>
                            <th scope="row" class="text-gray-500 dark:text-gray-400" style="{{ $cell }} font-weight: 400;">{{ $label }}</th>
                            @foreach ($records as $r)<td style="{{ $cell }} font-weight: 600;">{{ $value($r) }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Review after {{ Staking::REVIEW_AFTER }} Bankers</x-slot>
        {{ $checkpoint }}
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>
