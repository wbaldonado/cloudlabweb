<?php

use App\Models\Blog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('blog_slug_redirects')) {
            Schema::create('blog_slug_redirects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
                $table->string('old_slug')->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('blogs')) {
            return;
        }

        foreach (Blog::query()->orderBy('id')->get() as $blog) {
            $oldSlug = trim((string) $blog->slug);
            $newSlug = Blog::uniqueSlugFromTitle((string) $blog->title, (int) $blog->id);
            if ($newSlug === '' || $newSlug === $oldSlug) {
                continue;
            }

            $blog->forceFill(['slug' => $newSlug])->save();

            if ($oldSlug !== '') {
                DB::table('blog_slug_redirects')->updateOrInsert(
                    ['old_slug' => $oldSlug],
                    [
                        'blog_id' => $blog->id,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('blog_slug_redirects') && Schema::hasTable('blogs')) {
            foreach (DB::table('blog_slug_redirects')->get() as $row) {
                DB::table('blogs')->where('id', $row->blog_id)->update(['slug' => $row->old_slug]);
            }
        }

        Schema::dropIfExists('blog_slug_redirects');
    }
};
