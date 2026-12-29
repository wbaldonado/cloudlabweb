<?php

namespace App\Support;

use App\Models\CRM\EmailMessage;
use App\Services\TimelineLogger;
use Illuminate\Support\Str;

class CrmEmailTracker
{
    public static function newToken(): string
    {
        return 'm'.Str::lower(Str::random(39));
    }

    public static function wrap(string $html, EmailMessage $message): string
    {
        $token = (string) $message->token;
        if ($token === '') {
            return $html;
        }

        $html = preg_replace_callback(
            '/href=(["\'])(https?:\/\/.+?)\1/i',
            function (array $match) use ($token) {
                $url = html_entity_decode($match[2], ENT_QUOTES);
                if (str_contains($url, '/t/')) {
                    return $match[0];
                }

                $tracked = route('crm.track.click', [
                    'token' => $token,
                    'u' => CampaignMailer::encodeUrl($url),
                ]);

                return 'href='.$match[1].$tracked.$match[1];
            },
            $html
        ) ?? $html;

        $pixel = route('crm.track.open', $token);

        return $html.'<img src="'.e($pixel).'" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0">';
    }

    public static function recordOpen(EmailMessage $message, ?string $ua): void
    {
        if (CampaignMailer::looksLikeBot($ua) || $message->direction !== 'outbound') {
            return;
        }

        $message->open_count = (int) $message->open_count + 1;
        if ($message->opened_at === null) {
            $message->opened_at = now();
        }
        $message->save();

        if ((int) $message->open_count === 1) {
            $message->loadMissing('contact');
            app(TimelineLogger::class)->forContact(
                $message->contact,
                'email_opened',
                'Abrió el correo: '.$message->subject,
                ['email_message_id' => $message->id]
            );
        }
    }

    public static function recordClick(EmailMessage $message, string $url, ?string $ua): void
    {
        if (CampaignMailer::looksLikeBot($ua) || $message->direction !== 'outbound') {
            return;
        }

        $message->click_count = (int) $message->click_count + 1;
        if ($message->clicked_at === null) {
            $message->clicked_at = now();
        }
        if ($message->opened_at === null) {
            $message->opened_at = now();
            $message->open_count = max(1, (int) $message->open_count);
        }
        $message->last_clicked_url = Str::limit($url, 2000, '');
        $message->save();

        if ((int) $message->click_count === 1) {
            $message->loadMissing('contact');
            app(TimelineLogger::class)->forContact(
                $message->contact,
                'email_clicked',
                'Hizo clic en el correo',
                ['email_message_id' => $message->id, 'url' => $url]
            );
        }

        $message->loadMissing('contact');
        if ($message->contact) {
            $scoring = app(\App\Services\LeadScoringService::class);
            $event = $scoring->classifyClick($url);
            if ($event) {
                $scoring->apply($message->contact, $event, [
                    'email_message_id' => $message->id,
                    'url' => $url,
                ]);
            }
            \App\Services\SequenceProcessor::exitForContact($message->contact->id, 'click');
            \App\Services\EmailSequenceProcessor::stopForContact($message->contact->id, 'click');
            $detected = \App\Support\ContentTracker::detectFromUrl($url);
            if ($detected) {
                \App\Support\ContentTracker::record($detected[0], (int) $detected[1], $message->contact->id, null);
            }
        }
    }

    public static function allowedClickUrl(?string $url, EmailMessage $message): ?string
    {
        if (! $url) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '' || ! in_array($host, self::allowedHosts($message), true)) {
            return null;
        }

        return $url;
    }

    /**
     * @return array<int, string>
     */
    protected static function allowedHosts(EmailMessage $message): array
    {
        $hosts = ['cloudlablatam.tech', 'www.cloudlablatam.tech', 'cloudlablatam.com', 'www.cloudlablatam.com', 'localhost', '127.0.0.1'];
        foreach ([config('app.url'), url('/')] as $base) {
            $host = strtolower((string) parse_url((string) $base, PHP_URL_HOST));
            if ($host !== '') {
                $hosts[] = $host;
            }
        }

        $blob = (string) $message->body;
        if ($blob !== '' && preg_match_all('#https?://([^/\s"\'<>]+)#i', $blob, $matches)) {
            foreach ($matches[1] as $host) {
                $hosts[] = strtolower($host);
            }
        }

        return array_values(array_unique($hosts));
    }
}
