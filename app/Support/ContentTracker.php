<?php

namespace App\Support;

use App\Models\Blog;
use App\Models\CRM\Contact;
use App\Models\CRM\ContentClick;
use App\Models\KnowledgeBase;
use App\Models\Project;
use Illuminate\Support\Facades\Schema;

class ContentTracker
{
    public static function shareUrl(string $type, int $id, ?Contact $contact = null, ?int $campaignId = null): string
    {
        $params = [
            'type' => $type,
            'id' => $id,
            'c' => $contact?->id,
            'k' => $campaignId,
        ];
        $params['s'] = self::sign($type, $id, $contact?->id, $campaignId);

        return url('/r/'.$type.'/'.$id).'?'.http_build_query(array_filter($params, fn ($value) => $value !== null && $value !== ''));
    }

    public static function destination(string $type, int $id): ?string
    {
        return match ($type) {
            'Blog' => ($blog = Blog::query()->find($id)) ? url('/es/blogs/'.$blog->slug) : null,
            'Project' => ($project = Project::query()->find($id)) ? url('/es/projects/'.$project->slug) : null,
            'KnowledgeBase' => ($id === 0 || KnowledgeBase::query()->find($id)) ? url('/es/documentation') : null,
            default => null,
        };
    }

    public static function record(string $type, int $id, ?int $contactId, ?int $campaignId): void
    {
        if (! Schema::hasTable('content_clicks')) {
            return;
        }

        ContentClick::query()->create([
            'contact_id' => $contactId,
            'campaign_id' => $campaignId,
            'content_type' => $type,
            'content_id' => $id,
            'clicked_at' => now(),
        ]);
    }

    public static function sign(string $type, int $id, ?int $contactId, ?int $campaignId): string
    {
        return hash_hmac('sha256', $type.'|'.$id.'|'.(int) $contactId.'|'.(int) $campaignId, (string) config('app.key'));
    }

    public static function valid(string $type, int $id, ?int $contactId, ?int $campaignId, ?string $signature): bool
    {
        if (! $signature) {
            return false;
        }

        return hash_equals(self::sign($type, $id, $contactId, $campaignId), $signature);
    }

    public static function detectFromUrl(?string $url): ?array
    {
        $url = (string) $url;
        if (preg_match('~/blogs/([^/?#]+)~i', $url, $match)) {
            $blog = Blog::query()->where('slug', $match[1])->first();

            return $blog ? ['Blog', $blog->id] : null;
        }
        if (preg_match('~/projects/([^/?#]+)~i', $url, $match)) {
            $project = Project::query()->where('slug', $match[1])->first();

            return $project ? ['Project', $project->id] : null;
        }
        if (str_contains(strtolower($url), '/documentation')) {
            return ['KnowledgeBase', 0];
        }

        return null;
    }
}
