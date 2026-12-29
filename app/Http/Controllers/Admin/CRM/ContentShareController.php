<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\CRM\Contact;
use App\Models\KnowledgeBase;
use App\Models\Project;
use App\Support\ContentTracker;
use App\Support\CrmAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ContentShareController extends Controller
{
    public function library()
    {
        $blogs = Schema::hasTable('blogs')
            ? Blog::query()->where('is_published', true)->orderByDesc('id')->limit(40)->get(['id', 'title', 'slug'])
            : collect();
        $projects = Schema::hasTable('projects')
            ? Project::query()->orderByDesc('id')->limit(40)->get(['id', 'title', 'slug'])
            : collect();
        $faqs = Schema::hasTable('knowledge_base')
            ? KnowledgeBase::query()->where('is_active', true)->orderBy('display_order')->limit(40)->get(['id', 'question_es'])
            : collect();

        return response()->json([
            'success' => true,
            'items' => $blogs->map(fn ($blog) => [
                'type' => 'Blog',
                'id' => $blog->id,
                'title' => $blog->title,
            ])->concat($projects->map(fn ($project) => [
                'type' => 'Project',
                'id' => $project->id,
                'title' => $project->title,
            ]))->concat($faqs->map(fn ($faq) => [
                'type' => 'KnowledgeBase',
                'id' => $faq->id,
                'title' => $faq->question_es,
            ]))->values(),
        ]);
    }

    public function share(Request $request, Contact $contact)
    {
        if (CrmAccess::role() === 'sales' && (int) $contact->owner_id !== (int) auth()->id()) {
            return response()->json(['success' => false, 'message' => 'No puedes compartir contenido con este contacto.'], 403);
        }

        $validated = $request->validate([
            'type' => 'required|in:Blog,Project,KnowledgeBase',
            'id' => 'required|integer|min:1',
        ]);

        $url = ContentTracker::shareUrl($validated['type'], (int) $validated['id'], $contact);

        return response()->json([
            'success' => true,
            'url' => $url,
            'message' => 'Enlace rastreable listo.',
        ]);
    }
}
