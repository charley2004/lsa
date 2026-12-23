<?php

namespace App\Filament\Pages;

use App\Models\Prediction;
use App\Models\StakeSetting;
use App\Models\StakeSlip;
use App\Services\Staking as StakingService;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** The owner's private staking dashboard. Rules and money live in App\Services\Staking. */
class Staking extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static string $view = 'filament.pages.staking';

    protected ?string $maxContentWidth = 'full';

    protected function getHeaderActions(): array
    {
        $money = fn (string $name, string $label) => Forms\Components\TextInput::make($name)->label($label)
            ->prefix('₦')->integer()->minValue(0)->maxValue(100_000_000)->required();

        return [
            Action::make('settings')->color('gray')->modalWidth('md')
                ->fillForm(fn () => StakeSetting::current()->only(['starting_bank', 'banker_stake', 'odds5_stake', 'daily_limit', 'pause_level']))
                ->form([
                    $money('starting_bank', 'Starting bank'),
                    $money('banker_stake', 'Banker 2 stake')->minValue(1),
                    $money('odds5_stake', '5 odds stake, per slip')->minValue(1),
                    $money('daily_limit', 'Most staked in one day'),
                    $money('pause_level', 'Pause real stakes when the bank falls to'),
                ])
                ->action(function (array $data) {
                    StakeSetting::current()->update($data);
                    app(StakingService::class)->run();
                    Notification::make()->success()->title('Settings saved')->send();
                }),
            Action::make('stop')->label('Stop everything')->color('danger')->requiresConfirmation()
                ->visible(fn () => StakeSetting::current()->enabled)
                ->modalDescription("No new slips, stakes or 09:00 messages until you start again. Slips you haven't placed and that haven't started are removed. The rest still get their results.")
                ->action(fn () => $this->switch(false)),
            Action::make('start')->label('Start again')->color('success')->requiresConfirmation()
                ->visible(fn () => ! StakeSetting::current()->enabled)
                ->action(fn () => $this->switch(true)),
        ];
    }

    private function switch(bool $on): void
    {
        StakeSetting::current()->update(['enabled' => $on]);
        app(StakingService::class)->run();
        Notification::make()->success()->title($on ? 'Started again' : 'Everything is stopped')->send();
    }

    protected function getViewData(): array
    {
        $staking = app(StakingService::class);

        return [
            'records' => ['Test record' => $staking->record(false), 'Real record' => $staking->record(true)],
            'blocked' => $staking->blocked(StakeSetting::current()),
            'checkpoint' => $staking->checkpoint(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(StakeSlip::query()->with('legs'))
            ->defaultSort(fn ($query) => $query->orderByDesc('date')->orderBy('type')->orderBy('slip_number'))
            ->emptyStateHeading('No slips yet')
            ->emptyStateDescription("Slips are built after each scan, from the day's Confident picks.")
            ->columns([
                Tables\Columns\TextColumn::make('date')->date('D j M'),
                Tables\Columns\TextColumn::make('type')->label('Slip')->formatStateUsing(fn (StakeSlip $record) => $record->label()),
                Tables\Columns\TextColumn::make('games')->html()->wrap()->extraCellAttributes(['style' => 'min-width: 24rem'])
                    ->state(fn (StakeSlip $record) => new HtmlString($record->legs->map(fn (Prediction $p) => sprintf('%s %s %s v %s: <b>%s</b> @ %.2f',
                        $p->settled_at ? ($p->hit === null ? '➖' : ($p->hit ? '✅' : '❌')) : '•',
                        $p->localKickoff()?->format('H:i'), e($p->home), e($p->away), e($p->market), $p->pivot->odds))->implode('<br>'))),
                Tables\Columns\TextColumn::make('combined_odds')->label('Odds')->numeric(2),
                Tables\Columns\TextColumn::make('stake')->formatStateUsing(fn (int $state) => StakingService::naira($state)),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (StakeSlip $record) => $record->status === 'pending' ? ($record->hasStarted() ? 'In play' : 'Upcoming') : ucfirst($record->status))
                    ->color(fn (string $state) => ['won' => 'success', 'lost' => 'danger', 'review' => 'warning'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('test')->label('Test result')->placeholder('–')
                    ->state(fn (StakeSlip $record) => $record->settled_at ? StakingService::naira($record->payout - $record->stake) : null),
                Tables\Columns\TextColumn::make('real')->label('Real')->placeholder('Not placed')
                    ->state(fn (StakeSlip $record) => match (true) {
                        ! $record->placed_at => null,
                        $record->settled_at !== null => StakingService::naira($record->actual_payout - $record->actual_stake),
                        default => 'Placed',
                    })
                    ->description(fn (StakeSlip $record) => $record->placed_at ? sprintf('%s @ %.2f', StakingService::naira($record->actual_stake), $record->actual_odds) : null),
            ])
            ->actions([
                Tables\Actions\Action::make('placed')->label('Placed')->button()->modalWidth('md')
                    ->visible(fn (StakeSlip $record) => $record->status === 'pending' && ! $record->placed_at && ! $record->hasStarted())
                    ->modalHeading('Did you place this slip on SportyBet?')
                    ->modalDescription(fn (StakeSlip $record) => $record->oddsWarning() ?? 'Enter what your SportyBet ticket shows. After this the slip is locked.')
                    ->modalSubmitActionLabel('Yes, placed')
                    ->fillForm(fn (StakeSlip $record) => ['actual_odds' => $record->combined_odds, 'actual_stake' => $record->stake])
                    ->form([
                        Forms\Components\TextInput::make('actual_odds')->label('Total odds on the ticket')->numeric()->step('0.01')->minValue(1.01)->maxValue(1000)->required()
                            ->live(onBlur: true)
                            ->helperText(fn (?string $state, StakeSlip $record) => is_numeric($state) ? $record->oddsWarning((float) $state) : null),
                        Forms\Components\TextInput::make('actual_stake')->label('Stake')->prefix('₦')->integer()->minValue(1)->required(),
                    ])
                    ->action(fn (StakeSlip $record, array $data) => $this->attempt('Marked as placed',
                        fn (StakingService $s) => $s->markPlaced($record->id, (float) $data['actual_odds'], (int) $data['actual_stake']))),
                Tables\Actions\Action::make('review')->label('Settle')->button()->color('warning')->modalWidth('md')
                    ->visible(fn (StakeSlip $record) => $record->status === 'review')
                    ->modalDescription('A game was void, postponed or never got a result. Enter what SportyBet decided.')
                    ->form([
                        Forms\Components\Select::make('status')->label('Result on SportyBet')->required()->live()
                            ->options(['won' => 'Won', 'lost' => 'Lost', 'void' => 'Void, stake returned']),
                        Forms\Components\TextInput::make('odds')->label('Odds SportyBet paid at')->numeric()->step('0.01')->minValue(1)->maxValue(1000)->required()
                            ->default(fn (StakeSlip $record) => round($record->legs->filter(fn (Prediction $p) => $p->hit)->reduce(fn ($c, $p) => $c * $p->pivot->odds, 1.0), 2))
                            ->visible(fn (Forms\Get $get) => $get('status') === 'won'),
                    ])
                    ->action(fn (StakeSlip $record, array $data) => $this->attempt('Slip settled',
                        fn (StakingService $s) => $s->resolve($record->id, $data['status'], isset($data['odds']) ? (float) $data['odds'] : null))),
            ], position: Tables\Enums\ActionsPosition::BeforeColumns); // in view on a phone without scrolling
    }

    private function attempt(string $done, callable $do): void
    {
        try {
            $do(app(StakingService::class));
            Notification::make()->success()->title($done)->send();
        } catch (DomainException $e) {
            Notification::make()->danger()->title('Not saved')->body($e->getMessage())->persistent()->send();
        }
    }
}
