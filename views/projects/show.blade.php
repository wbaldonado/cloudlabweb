@extends('layouts.app')

@section('title', $project->translated('title') . ' - CloudLab Latam')

@section('content')
<div class="cl-page">
    <section class="cl-page-hero">
        <div class="container">
            <a href="{{ route('projects.index') }}" class="cl-page-hero__back">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>{{ __('messages.projects.title') }}</span>
            </a>
            <h1>{{ $project->translated('title') }}</h1>
            @if($project->translated('description') !== '')
            <p class="cl-page-hero__lead">{{ $project->translated('description') }}</p>
            @endif
        </div>
    </section>

    <section class="cl-section">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-8 scroll-animate fade-in">
                    <div class="cl-card p-4 p-md-5">
                        @if($project->image_url)
                        <img src="{{ $project->image_url }}" class="img-fluid rounded-3 mb-4 border" alt="{{ $project->translated('title') }}" loading="lazy">
                        @endif

                        @if($project->translated('content') !== '')
                        <div class="project-content content mb-4">
                            {!! str_replace('/storage/images/', '/images/', $project->translated('content')) !!}
                        </div>
                        @endif

                        @if($project->translated('technologies') !== '')
                        <div class="mb-4 pt-3 border-top">
                            <span class="cl-badge mb-2">{{ __('messages.projects.technologies') }}</span>
                            <p class="mb-0 text-muted">{{ $project->translated('technologies') }}</p>
                        </div>
                        @endif

                        <div class="d-flex flex-wrap gap-2">
                            @if($project->url)
                            <a href="{{ $project->url }}" target="_blank" rel="noopener" class="cl-btn-solid">
                                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                <span>{{ __('messages.projects.view_live') }}</span>
                            </a>
                            @endif
                            @if($project->github_url)
                            <a href="{{ $project->github_url }}" target="_blank" rel="noopener" class="cl-btn-outline">
                                <i class="bi bi-github" aria-hidden="true"></i>
                                <span>{{ __('messages.projects.view_github') }}</span>
                            </a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 scroll-animate slide-right stagger-3">
                    <div class="cl-card p-4">
                        <h3 class="h5 fw-bold mb-3">{{ __('messages.projects.related') }}</h3>
                        @if($relatedProjects->count() > 0)
                        <div class="d-grid gap-2">
                            @foreach($relatedProjects as $index => $relatedProject)
                            <a href="{{ route('projects.show', $relatedProject->slug) }}" class="p-3 rounded-3 border text-decoration-none d-block bg-light">
                                <h6 class="fw-bold text-dark mb-1">{{ $relatedProject->translated('title') }}</h6>
                                @if($relatedProject->translated('description') !== '')
                                <small class="text-muted">{{ Str::limit($relatedProject->translated('description'), 65) }}</small>
                                @endif
                            </a>
                            @endforeach
                        </div>
                        @else
                        <p class="text-muted mb-0">{{ __('messages.projects.no_projects') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

