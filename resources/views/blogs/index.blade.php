@extends('layouts.app')

@section('title', 'Blog - CloudLab Latam')

@section('content')
@php $placeholderImg = asset('images/placeholder-blog.jpg'); @endphp
<div class="cl-page">
    <section class="cl-page-hero">
        <div class="container">
            <span class="cl-page-hero__eyebrow">{{ __('messages.landing.blog_kicker') }}</span>
            <h1>{{ __('messages.blog.title') }}</h1>
            <p class="cl-page-hero__lead">{{ __('messages.home.latest_blog_subtitle') }}</p>
        </div>
    </section>

    <section class="cl-section">
        <div class="container">
            @if($blogs->count() > 0)
            <div class="row g-4">
                @foreach($blogs as $index => $blog)
                <div class="col-md-6 col-lg-4">
                    <article class="cl-card cl-glow-card cl-card--media h-100 scroll-animate slide-up stagger-{{ min(($index % 6) + 1, 6) }}">
                        <a href="{{ route('blogs.show', $blog->slug) }}" class="cl-card-media-link">
                            @if($blog->featured_image_url)
                                <img src="{{ $blog->featured_image_url }}"
                                     class="cl-card-media"
                                     alt="{{ $blog->title }}"
                                     width="400"
                                     height="200"
                                     loading="lazy"
                                     onerror="this.onerror=null; this.src='{{ $placeholderImg }}';">
                            @else
                                <div class="bg-light d-flex align-items-center justify-content-center" style="height: 196px;">
                                    <i class="bi bi-journal-text text-muted" style="font-size: 2.5rem;"></i>
                                </div>
                            @endif
                        </a>
                        <div class="cl-card-body">
                            <span class="cl-badge">{{ __('messages.home.badge_blog') }}</span>
                            <h5>{{ $blog->title }}</h5>
                            <p class="flex-grow-1">{{ Str::limit($blog->excerpt ?? '', 115) }}</p>
                            <p class="mt-2 mb-0"><small class="text-muted">{{ $blog->created_at->format('M d, Y') }}</small></p>
                            <a href="{{ route('blogs.show', $blog->slug) }}" class="cl-link-read">
                                <span>{{ __('messages.blog.read_more') }}</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                </div>
                @endforeach
            </div>

            @if($blogs->hasPages())
            <div class="d-flex justify-content-center mt-5">
                {{ $blogs->links() }}
            </div>
            @endif
            @else
            <div class="cl-empty scroll-animate fade-in">
                <i class="bi bi-info-circle me-2" aria-hidden="true"></i>
                {{ __('messages.blog.no_posts') }}
            </div>
            @endif
        </div>
    </section>
</div>
@endsection

