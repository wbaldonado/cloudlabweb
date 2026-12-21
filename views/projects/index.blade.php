@extends('layouts.app')

@section('title', 'Projects - CloudLab Latam')

@section('content')
<div class="cl-page">
    <section class="cl-page-hero">
        <div class="container">
            <span class="cl-page-hero__eyebrow">{{ __('messages.landing.cases_kicker') }}</span>
            <h1>{{ __('messages.projects.title') }}</h1>
            <p class="cl-page-hero__lead">{{ __('messages.home.featured_projects_subtitle') }}</p>
        </div>
    </section>

    <section class="cl-section">
        <div class="container">
            @if($projects->count() > 0)
            <div class="row g-4">
                @foreach($projects as $index => $project)
                <div class="col-md-6 col-lg-4">
                    <article class="cl-card cl-glow-card cl-card--media h-100 scroll-animate slide-up stagger-{{ min(($index % 6) + 1, 6) }}">
                        @if($project->image_url)
                        <a href="{{ route('projects.show', $project->slug) }}" class="cl-card-media-link">
                            <img src="{{ $project->image_url }}" class="cl-card-media" alt="{{ $project->translated('title') }}" loading="lazy">
                        </a>
                        @endif
                        <div class="cl-card-body">
                            <span class="cl-badge">{{ __('messages.home.badge_project') }}</span>
                            <h5>{{ $project->translated('title') }}</h5>
                            <p>{{ Str::limit($project->translated('description'), 120) }}</p>
                            @if($project->translated('technologies') !== '')
                            <p class="mt-2"><small class="text-muted"><strong>{{ __('messages.projects.technologies') }}:</strong> {{ $project->translated('technologies') }}</small></p>
                            @endif
                            <a href="{{ route('projects.show', $project->slug) }}" class="cl-link-read">
                                {{ __('messages.projects.view_details') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-center mt-5">
                {{ $projects->links() }}
            </div>
            @else
            <div class="cl-empty">
                {{ __('messages.projects.no_projects') }}
            </div>
            @endif
        </div>
    </section>
</div>
@endsection

