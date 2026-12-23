<?php

namespace App\Console\Commands;

use App\Models\Prediction;
use App\Models\StakeSetting;
use App\Models\StakeSlip;
use App\Services\Staking;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Telegram messages to the owner: the day's slips from 09:00 Lagos, then a summary once
 * the day's last slip has its result. Run every few minutes by deploy.sh; each message
 * is marked once sent, so a failed one is retried on the next run.
 */
class StakingMessages extends Command
{
    private const MORNING_HOUR = 9;

    protected $signature = 'lsa:staking-messages';

    protected $description = "Send the owner today's slips and the daily summary on Telegram";

    public function handle(Staking $staking): int
    {
        if (! config('lsa.staking_bot_token') || ! config('lsa.staking_chat_id')) {
            return self::SUCCESS;
        }
        $settings = StakeSetting::current();
        if ($settings->enabled && now(Prediction::displayTimezone())->hour >= self::MORNING_HOUR) {
            $this->slips($staking, $settings);
        }
        $this->summaries($staking);

        return self::SUCCESS;
    }

    private function slips(Staking $staking, StakeSetting $settings): void
    {
        $today = now(Prediction::displayTimezone())->toDateString();
        $first = $settings->morning_sent_for?->toDateString() !== $today;
        $slips = StakeSlip::with('legs')->whereDate('date', $today)->whereNull('messaged_at')->whereNull('locked_at')
            ->orderBy('type')->orderBy('slip_number')->get()->reject(fn (StakeSlip $s) => $s->hasStarted());
        if ($slips->isEmpty() && ! $first) {
            return;
        }

        $text = $slips->isEmpty()
            ? "No slips to play today: there aren't enough Confident picks."
            : ($first ? "<b>Today's slips</b>" : '<b>New or changed slips</b>' . "\nUse these instead of any earlier slip with the same name that you haven't placed.")
                . "\n\n" . $slips->map($this->slipText(...))->implode("\n\n")
                . "\n\n" . (($why = $staking->blocked($settings))
                    ? "⚠️ <b>Don't place these.</b> " . e($why)
                    : "1. Add the picks on SportyBet: https://www.sportybet.com/ng/\n2. Check them and press Place Bet.\n3. Tap Placed here: " . url('/admin/staking'));

        if ($this->send($text)) {
            StakeSlip::whereKey($slips->modelKeys())->update(['messaged_at' => now()]);
            $settings->update(['morning_sent_for' => $today]);
        }
    }

    private function slipText(StakeSlip $s): string
    {
        $legs = $s->legs->values()->map(fn (Prediction $p, int $i) => sprintf('%d. %s %s v %s: <b>%s</b> @ %.2f',
            $i + 1, $p->kickoffTime(), e($p->home), e($p->away), e($p->market), $p->pivot->odds));

        return sprintf("<b>%s</b> | odds %.2f | stake %s\n", $s->label(), $s->combined_odds, Staking::naira($s->stake))
            . $legs->implode("\n") . (($w = $s->oddsWarning()) ? "\n⚠️ {$w}" : '');
    }

    private function summaries(Staking $staking): void
    {
        StakeSlip::whereNotNull('locked_at')->whereNull('summarised_at')->orderBy('date')->get()
            ->groupBy(fn (StakeSlip $s) => $s->date->toDateString())
            // Every slip of that day has its result, or needs the owner to look at it.
            ->reject(fn ($_, string $date) => StakeSlip::whereDate('date', $date)->where('status', 'pending')->exists())
            ->each(function (Collection $slips) use ($staking) {
                $lines = $slips->map(fn (StakeSlip $s) => sprintf('%s %s @ %.2f: %s%s',
                    ['won' => '✅', 'lost' => '❌', 'void' => '➖'][$s->status] ?? '⚠️', $s->label(), $s->combined_odds,
                    $s->status === 'review' ? 'needs your review' : $s->status, $s->placed_at ? ' (placed)' : ''));
                $row = function (string $name, bool $real) use ($slips, $staking) {
                    $mine = $slips->whereNotNull('settled_at')->when($real, fn ($c) => $c->whereNotNull('placed_at'));
                    $day = $mine->sum($real ? 'actual_payout' : 'payout') - $mine->sum($real ? 'actual_stake' : 'stake');

                    return sprintf('%s: %s today, bank %s', $name, ($day > 0 ? '+' : '') . Staking::naira($day), Staking::naira($staking->record($real)['bank']));
                };
                $text = '<b>Slips for ' . $slips->first()->date->format('D j M') . "</b>\n" . $lines->implode("\n")
                    . "\n\n" . $row('Test record', false) . "\n" . $row('Real record', true) . "\n" . url('/admin/staking');
                if ($this->send($text)) {
                    StakeSlip::whereKey($slips->modelKeys())->update(['summarised_at' => now()]);
                }
            });
    }

    private function send(string $text): bool
    {
        try {
            $ok = Http::timeout(15)->post('https://api.telegram.org/bot' . config('lsa.staking_bot_token') . '/sendMessage', [
                'chat_id' => config('lsa.staking_chat_id'), 'text' => $text, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
            ])->successful();
        } catch (Throwable) {
            $ok = false; // the exception text holds the bot token, so it must not reach the log
        }
        if (! $ok) {
            $this->error('Staking message not sent; it will be tried again.');
        }

        return $ok;
    }
}
