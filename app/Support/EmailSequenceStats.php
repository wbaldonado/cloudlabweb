<?php

namespace App\Support;

use App\Models\CRM\EmailSequence;
use App\Models\CRM\EmailSequenceDispatch;
use Illuminate\Support\Collection;

class EmailSequenceStats
{
    /**
     * @return array{steps: array<int, array<string, int|float>>, totals: array<string, int|float>}
     */
    public static function forSequence(EmailSequence $sequence): array
    {
        $sequence->loadMissing(['steps', 'enrollments']);

        $steps = [];
        $totals = self::empty();

        foreach ($sequence->steps as $step) {
            $dispatches = EmailSequenceDispatch::query()
                ->with('emailMessage')
                ->where('step_id', $step->id)
                ->get();

            $row = self::fromDispatches($sequence, $step->cta_url, $dispatches);
            $row['pending'] = max(0, $sequence->enrollments->where('status', 'active')->count() - $dispatches->count());
            $steps[$step->step_number] = $row;

            foreach (['sent', 'opened', 'clicked', 'cta_clicked', 'skipped', 'failed'] as $key) {
                $totals[$key] += $row[$key];
            }
        }

        return [
            'steps' => $steps,
            'totals' => self::withRates($totals),
        ];
    }

    /**
     * @param  Collection<int, EmailSequence>|iterable<int, EmailSequence>  $sequences
     * @return array<string, int|float>
     */
    public static function totalsFor(iterable $sequences): array
    {
        $totals = self::empty();
        foreach ($sequences as $sequence) {
            $row = self::forSequence($sequence)['totals'];
            foreach (['sent', 'opened', 'clicked', 'cta_clicked', 'skipped', 'failed'] as $key) {
                $totals[$key] += $row[$key];
            }
        }

        return self::withRates($totals);
    }

    /**
     * @return array<string, int>
     */
    public static function empty(): array
    {
        return [
            'sent' => 0,
            'opened' => 0,
            'clicked' => 0,
            'cta_clicked' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];
    }

    /**
     * @param  Collection<int, EmailSequenceDispatch>  $dispatches
     * @return array<string, int|float>
     */
    protected static function fromDispatches(EmailSequence $sequence, ?string $ctaUrl, Collection $dispatches): array
    {
        $ctaUrl = $ctaUrl ?: CampaignMailer::defaultCtaUrl();
        $sent = $dispatches->where('status', 'sent');

        $row = [
            'pending' => 0,
            'sent' => $sent->count(),
            'opened' => $sent->filter(fn ($item) => $item->emailMessage?->opened_at)->count(),
            'clicked' => $sent->filter(fn ($item) => $item->emailMessage?->clicked_at)->count(),
            'cta_clicked' => $sent->filter(fn ($item) => self::clickedCta($item->emailMessage?->last_clicked_url, $ctaUrl))->count(),
            'skipped' => $dispatches->where('status', 'skipped')->count(),
            'failed' => $dispatches->where('status', 'failed')->count(),
        ];

        return self::withRates($row);
    }

    public static function clickedCta(?string $clickedUrl, ?string $ctaUrl): bool
    {
        if (! $clickedUrl || ! $ctaUrl) {
            return false;
        }

        return self::normalizeUrl($clickedUrl) === self::normalizeUrl($ctaUrl);
    }

    /**
     * @param  array<string, int>  $row
     * @return array<string, int|float>
     */
    protected static function withRates(array $row): array
    {
        $sent = max(0, (int) ($row['sent'] ?? 0));
        $row['open_rate'] = $sent > 0 ? round(((int) $row['opened'] / $sent) * 100, 1) : 0.0;
        $row['click_rate'] = $sent > 0 ? round(((int) $row['clicked'] / $sent) * 100, 1) : 0.0;
        $row['cta_rate'] = $sent > 0 ? round(((int) $row['cta_clicked'] / $sent) * 100, 1) : 0.0;

        return $row;
    }

    protected static function normalizeUrl(string $url): string
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = rtrim((string) ($parts['path'] ?? ''), '/') ?: '/';
        $fragment = (string) ($parts['fragment'] ?? '');

        return $host.$path.($fragment !== '' ? '#'.$fragment : '');
    }
}
