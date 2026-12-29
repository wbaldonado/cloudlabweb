@extends('layouts.app')

@section('title', 'Home - CloudLab Latam')

@section('content')
            @if(isset($homeRenderError) && $homeRenderError)
                <!-- HOME_RENDER_ERROR: {{ $homeRenderError }} -->
            @endif
<div class="cl-page">
    <section class="cl-hero-wrap">
        <div class="cl-hero-bg" aria-hidden="true"></div>
        <div class="container">
            <div class="cl-hero-grid">
                <div class="cl-hero-copy">
                    <p class="cl-hero-eyebrow">
                        <span class="cl-hero-eyebrow-dot" aria-hidden="true"></span>
                        <span>{{ __('messages.landing.eyebrow') }}</span>
                    </p>
                    <h1>{{ __('messages.home.welcome') }}</h1>
                    <p class="cl-hero-lead">{{ __('messages.home.subtitle') }}</p>
                    <div class="cl-hero-actions">
                        <a href="{{ route('home') }}#contacto" class="cl-btn-solid cl-btn-solid--accent">
                            <span>{{ __('messages.landing.schedule') }}</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a href="#servicios" class="cl-btn-outline cl-btn-outline--on-dark">{{ __('messages.landing.see_services') }}</a>
                    </div>
                    <ul class="cl-hero-facts-row" aria-label="{{ __('messages.landing.facts') }}">
                        <li><i class="bi bi-clock-history" aria-hidden="true"></i> {{ __('messages.landing.hero_fact_delivery') }}</li>
                        <li><i class="bi bi-check2-circle" aria-hidden="true"></i> {{ __('messages.landing.hero_fact_lockin') }}</li>
                        <li><i class="bi bi-cpu" aria-hidden="true"></i> {{ __('messages.landing.hero_fact_stack') }}</li>
                    </ul>
                </div>
                <div class="cl-flow-wrap">
                    @include('components.landing-flow')
                </div>
            </div>
        </div>
    </section>

    <section class="cl-trust-strip" aria-label="CloudLab Latam">
        <div class="container">
            <div class="cl-trust-grid">
                <div class="cl-trust-item">
                    <span class="cl-trust-icon cl-trust-icon--microsoft" aria-hidden="true">
                        <svg viewBox="0 0 23 23" focusable="false">
                            <rect fill="#f25022" x="1" y="1" width="10" height="10"/>
                            <rect fill="#7fba00" x="12" y="1" width="10" height="10"/>
                            <rect fill="#00a4ef" x="1" y="12" width="10" height="10"/>
                            <rect fill="#ffb900" x="12" y="12" width="10" height="10"/>
                        </svg>
                    </span>
                    <div>
                        <strong>{{ __('messages.landing.trust_stack_title') }}</strong>
                        <span>{{ __('messages.landing.trust_stack_text') }}</span>
                    </div>
                </div>
                <div class="cl-trust-item">
                    <span class="cl-trust-icon cl-trust-icon--privacy" aria-hidden="true"><i class="bi bi-shield-fill-check"></i></span>
                    <div>
                        <strong>{{ __('messages.landing.trust_privacy_title') }}</strong>
                        <span>{{ __('messages.landing.trust_privacy_text') }}</span>
                    </div>
                </div>
                <div class="cl-trust-item">
                    <span class="cl-trust-icon cl-trust-icon--delivery" aria-hidden="true"><i class="bi bi-speedometer"></i></span>
                    <div>
                        <strong>{{ __('messages.landing.trust_delivery_title') }}</strong>
                        <span>{{ __('messages.landing.trust_delivery_text') }}</span>
                    </div>
                </div>
                <div class="cl-trust-item">
                    <span class="cl-trust-icon cl-trust-icon--region" aria-hidden="true"><i class="bi bi-globe-americas"></i></span>
                    <div>
                        <strong>{{ __('messages.landing.trust_region_title') }}</strong>
                        <span>{{ __('messages.landing.trust_region_text') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="cl-section cl-section--white" id="servicios">
        <div class="container">
            <span class="cl-section-kicker">{{ __('messages.landing.services_kicker') }}</span>
            <h2 class="cl-section-title">{{ __('messages.landing.services_title') }}</h2>
            <p class="cl-section-subtitle">{{ __('messages.landing.services_intro') }}</p>
            <div class="cl-offer-grid">
                <article class="cl-offer-card cl-offer-card--primary">
                    <div class="cl-offer-card__head">
                        <span class="cl-offer-card__icon" aria-hidden="true"><i class="bi bi-stars"></i></span>
                        <span class="cl-offer-card__num">01</span>
                    </div>
                    <h3>{{ __('messages.landing.pillar_ai_title') }}</h3>
                    <p>{{ __('messages.landing.pillar_ai_text') }}</p>
                    <ul>
                        <li>{{ __('messages.landing.pillar_ai_item_1') }}</li>
                        <li>{{ __('messages.landing.pillar_ai_item_2') }}</li>
                        <li>{{ __('messages.landing.pillar_ai_item_3') }}</li>
                    </ul>
                    <a href="{{ route('services.show', ['slug' => 'agentes-de-ia']) }}" class="cl-link-read">{{ __('messages.landing.see_service') }} <i class="bi bi-arrow-right"></i></a>
                </article>
                <article class="cl-offer-card">
                    <div class="cl-offer-card__head">
                        <span class="cl-offer-card__icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></span>
                        <span class="cl-offer-card__num">02</span>
                    </div>
                    <h3>{{ __('messages.landing.pillar_automate_title') }}</h3>
                    <p>{{ __('messages.landing.pillar_automate_text') }}</p>
                    <ul>
                        <li>{{ __('messages.landing.auto_item_1') }}</li>
                        <li>{{ __('messages.landing.auto_item_2') }}</li>
                        <li>{{ __('messages.landing.auto_item_3') }}</li>
                    </ul>
                    <a href="{{ route('services.show', ['slug' => 'automatizacion-power-automate']) }}" class="cl-link-read">{{ __('messages.landing.see_service') }} <i class="bi bi-arrow-right"></i></a>
                </article>
                <article class="cl-offer-card">
                    <div class="cl-offer-card__head">
                        <span class="cl-offer-card__icon" aria-hidden="true"><i class="bi bi-database-check"></i></span>
                        <span class="cl-offer-card__num">03</span>
                    </div>
                    <h3>{{ __('messages.landing.pillar_data_title') }}</h3>
                    <p>{{ __('messages.landing.pillar_data_text') }}</p>
                    <ul>
                        <li>{{ __('messages.landing.pillar_data_item_1') }}</li>
                        <li>{{ __('messages.landing.pillar_data_item_2') }}</li>
                        <li>{{ __('messages.landing.pillar_data_item_3') }}</li>
                    </ul>
                    <a href="{{ route('services.show', ['slug' => 'microsoft-fabric-ingenieria-de-datos']) }}" class="cl-link-read">{{ __('messages.landing.see_service') }} <i class="bi bi-arrow-right"></i></a>
                </article>
            </div>
        </div>
    </section>

    <section class="cl-section" id="calculadora" data-landing data-locale="{{ app()->getLocale() }}">
        <div class="container">
            <span class="cl-section-kicker">{{ __('messages.landing.calc_kicker') }}</span>
            <h2 class="cl-section-title">{{ __('messages.landing.calc_title') }}</h2>
            <div class="cl-calc"
                data-unit-person="{{ __('messages.landing.calc_unit_person') }}"
                data-unit-people="{{ __('messages.landing.calc_unit_people') }}"
                data-unit-hours="{{ __('messages.landing.calc_unit_hours') }}"
                data-unit-rate="{{ __('messages.landing.calc_unit_rate') }}"
                data-unit-month="{{ __('messages.landing.calc_unit_month') }}"
                data-unit-year="{{ __('messages.landing.calc_unit_year') }}"
                data-estimate-prefix="{{ __('messages.landing.calc_estimate_prefix') }}"
                data-and="{{ __('messages.landing.calc_and') }}"
                data-rate-label-usd="{{ __('messages.landing.calc_rate_usd') }}"
                data-rate-label-cop="{{ __('messages.landing.calc_rate_cop') }}"
                data-year-label-usd="{{ __('messages.landing.calc_year_usd') }}"
                data-year-label-cop="{{ __('messages.landing.calc_year_cop') }}"
                data-region-name-usd="{{ __('messages.landing.calc_region_usd') }}"
                data-region-name-cop="{{ __('messages.landing.calc_region_cop') }}"
                data-equiv="{{ __('messages.landing.calc_equiv') }}">
                <div class="cl-calc-controls">
                    <div class="cl-calc-regions" role="radiogroup" aria-label="{{ __('messages.landing.calc_region_label') }}">
                        <button type="button" role="radio" data-region="usd" aria-checked="false">{{ __('messages.landing.calc_region_usd') }}</button>
                        <button type="button" role="radio" data-region="cop" aria-checked="false">{{ __('messages.landing.calc_region_cop') }}</button>
                    </div>
                    <div class="cl-calc-presets" role="group" aria-label="{{ __('messages.landing.calc_title') }}">
                        <button type="button" data-preset data-people="6" data-hours="10" data-rate-usd="32" data-rate-cop="35000" aria-pressed="false">{{ __('messages.landing.calc_preset_finance') }}</button>
                        <button type="button" data-preset data-people="8" data-hours="6" data-rate-usd="28" data-rate-cop="28000" aria-pressed="false">{{ __('messages.landing.calc_preset_sales') }}</button>
                        <button type="button" data-preset data-people="12" data-hours="8" data-rate-usd="22" data-rate-cop="18000" aria-pressed="false">{{ __('messages.landing.calc_preset_support') }}</button>
                    </div>
                    <label for="cl-people">{{ __('messages.landing.calc_people') }}</label>
                    <div class="cl-range">
                        <output class="cl-pill" id="cl-people-out" for="cl-people">8</output>
                        <input id="cl-people" type="range" min="1" max="50" value="8">
                    </div>
                    <label for="cl-hours">{{ __('messages.landing.calc_hours') }}</label>
                    <div class="cl-range">
                        <output class="cl-pill" id="cl-hours-out" for="cl-hours">8</output>
                        <input id="cl-hours" type="range" min="1" max="30" value="8">
                    </div>
                    <label id="cl-rate-label" for="cl-rate">{{ __('messages.landing.calc_rate_usd') }}</label>
                    <div class="cl-range">
                        <output class="cl-pill" id="cl-rate-out" for="cl-rate">25</output>
                        <input id="cl-rate" type="range" min="8" max="80" step="1" value="25">
                    </div>
                </div>
                <div class="cl-calc-results" aria-live="polite">
                    <p class="cl-calc-hours"><span>{{ __('messages.landing.calc_month') }}</span> <strong id="cl-month">0</strong></p>
                    <p class="cl-calc-money"><span id="cl-year-label">{{ __('messages.landing.calc_year_usd') }}</span> <strong id="cl-year">0</strong></p>
                    <p class="cl-calc-equiv" id="cl-equiv" hidden></p>
                    <a href="#contacto" class="cl-calc-cta" id="cl-calc-cta">{{ __('messages.landing.calc_cta') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
            <p class="cl-calc-note">{{ __('messages.landing.calc_note') }}</p>
        </div>
    </section>

    <section class="cl-section cl-section--white" id="casos">
        <div class="container">
            <div class="cl-section-header">
                <div>
                    <span class="cl-section-kicker">{{ __('messages.landing.cases_kicker') }}</span>
                    <h2 class="cl-section-title mb-1">{{ __('messages.home.featured_projects') }}</h2>
                    <p class="cl-section-subtitle mb-0">{{ __('messages.home.featured_projects_subtitle') }}</p>
                </div>
                <a href="{{ route('projects.index') }}" class="cl-section-link">{{ __('messages.home.view_all') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="cl-proof-grid mb-4">
                <aside class="cl-agent-sample" aria-label="{{ __('messages.landing.agent_sample_label') }}">
                    <div class="cl-agent-sample__head">
                        <p class="cl-agent-sample__label">{{ __('messages.landing.agent_sample_label') }}</p>
                        <span class="cl-agent-sample__badge"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> {{ __('messages.landing.agent_live_badge') }}</span>
                    </div>
                    <p class="cl-agent-sample__q"><span>{{ __('messages.landing.agent_sample_who') }}</span> {{ __('messages.landing.agent_sample_question') }}</p>
                    <p class="cl-agent-sample__a"><span>{{ __('messages.landing.agent_sample_bot') }}</span> {{ __('messages.landing.agent_sample_answer') }}</p>
                </aside>
                <aside class="cl-proof">
                    <span class="cl-proof__eyebrow"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> {{ __('messages.landing.proof_eyebrow') }}</span>
                    <h3>{{ __('messages.landing.proof_title') }}</h3>
                    <p class="mb-0">{{ __('messages.landing.proof_text') }}</p>
                </aside>
            </div>
            @if(isset($featuredProjects) && $featuredProjects->count() > 0)
                @php
                    $featuredCount = $featuredProjects->count();
                    $projectColClass = $featuredCount === 1 ? 'col-12' : ($featuredCount === 2 ? 'col-md-6' : 'col-md-6 col-lg-4');
                @endphp
                <div class="row g-4">
                    @foreach($featuredProjects as $project)
                        <div class="{{ $projectColClass }}">
                            <article class="cl-card cl-glow-card cl-card--media {{ $featuredCount === 1 && $project->image_url ? 'cl-card--horizontal' : '' }}">
                                @if($project->image_url)
                                    <a href="{{ route('projects.show', ['slug' => $project->slug]) }}" class="cl-card-media-link">
                                        <img src="{{ $project->image_url }}" class="cl-card-media" alt="{{ $project->translated('title') }}" width="640" height="360">
                                    </a>
                                @endif
                                <div class="cl-card-body">
                                    <span class="cl-badge">{{ __('messages.home.badge_project') }}</span>
                                    <h5>{{ $project->translated('title') }}</h5>
                                    <p>{{ \Illuminate\Support\Str::limit($project->translated('description') ?: __('messages.home.card_placeholder'), $featuredCount === 1 ? 260 : 120) }}</p>
                                    <a href="{{ route('projects.show', ['slug' => $project->slug]) }}" class="cl-link-read">
                                        {{ __('messages.blog.read_more') }} <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="cl-empty">{{ __('messages.home.no_projects') }}</div>
            @endif
        </div>
    </section>

    <section class="cl-section" id="proceso">
        <div class="container cl-work-split">
            <div>
            <span class="cl-section-kicker">{{ __('messages.landing.process_kicker') }}</span>
            <h2 class="cl-section-title">{{ __('messages.landing.process_title') }}</h2>
            <div class="cl-steps" data-steps>
                <div class="cl-step-tabs" role="tablist">
                    <button type="button" role="tab" id="cl-tab-1" aria-selected="true" aria-controls="cl-panel-1">1. {{ __('messages.landing.step_1') }}</button>
                    <button type="button" role="tab" id="cl-tab-2" aria-selected="false" aria-controls="cl-panel-2" tabindex="-1">2. {{ __('messages.landing.step_2') }}</button>
                    <button type="button" role="tab" id="cl-tab-3" aria-selected="false" aria-controls="cl-panel-3" tabindex="-1">3. {{ __('messages.landing.step_3') }}</button>
                    <button type="button" role="tab" id="cl-tab-4" aria-selected="false" aria-controls="cl-panel-4" tabindex="-1">4. {{ __('messages.landing.step_4') }}</button>
                </div>
                <div class="cl-step-panel" role="tabpanel" id="cl-panel-1" aria-labelledby="cl-tab-1">
                    <h3>{{ __('messages.landing.step_1') }}</h3>
                    <p>{{ __('messages.landing.step_1_text') }}</p>
                </div>
                <div class="cl-step-panel" role="tabpanel" id="cl-panel-2" aria-labelledby="cl-tab-2" hidden>
                    <h3>{{ __('messages.landing.step_2') }}</h3>
                    <p>{{ __('messages.landing.step_2_text') }}</p>
                </div>
                <div class="cl-step-panel" role="tabpanel" id="cl-panel-3" aria-labelledby="cl-tab-3" hidden>
                    <h3>{{ __('messages.landing.step_3') }}</h3>
                    <p>{{ __('messages.landing.step_3_text') }}</p>
                </div>
                <div class="cl-step-panel" role="tabpanel" id="cl-panel-4" aria-labelledby="cl-tab-4" hidden>
                    <h3>{{ __('messages.landing.step_4') }}</h3>
                    <p>{{ __('messages.landing.step_4_text') }}</p>
                </div>
            </div>
            <div class="cl-process-trust">
                <div class="cl-process-trust__item">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <span>{{ __('messages.landing.process_trust_1') }}</span>
                </div>
                <div class="cl-process-trust__item">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <span>{{ __('messages.landing.process_trust_2') }}</span>
                </div>
                <div class="cl-process-trust__item">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <span>{{ __('messages.landing.process_trust_3') }}</span>
                </div>
            </div>
            </div>
            <div id="contacto" class="cl-contact-card">
            <span class="cl-section-kicker">{{ __('messages.landing.contact_kicker') }}</span>
            <h2 class="cl-section-title">{{ __('messages.landing.contact_title') }}</h2>
            <p class="cl-section-subtitle">{{ __('messages.landing.contact_lead') }}</p>
            @if(session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif
            <form class="cl-landing-form" action="{{ route('contact.store') }}" method="POST">
                @csrf
                <input type="hidden" name="return_to" value="home">
                <input type="hidden" name="form_token" value="{{ \App\Support\ContactFormGuard::token() }}">
                <div class="cl-hp" aria-hidden="true">
                    <label for="cl-hp">HP</label>
                    <input type="text" name="cl_hp" id="cl-hp" tabindex="-1" autocomplete="off" value="">
                </div>
                <div class="mb-3">
                    <label for="landing-name">{{ __('messages.contact.name') }}</label>
                    <input id="landing-name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name">
                    @error('name')<p class="cl-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="mb-3">
                    <label for="landing-email">{{ __('messages.landing.contact_email') }}</label>
                    <input id="landing-email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" inputmode="email" title="{{ __('messages.contact.email_invalid') }}">
                    @error('email')<p class="cl-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="mb-3">
                    <label for="landing-company">{{ __('messages.contact.company') }}</label>
                    <input id="landing-company" name="company" type="text" value="{{ old('company') }}" required maxlength="255" autocomplete="organization">
                    @error('company')<p class="cl-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="mb-3">
                    <label for="landing-message">{{ __('messages.landing.contact_process') }}</label>
                    <textarea id="landing-message" name="message" rows="4" required maxlength="5000" placeholder="{{ __('messages.landing.contact_placeholder') }}">{{ old('message') }}</textarea>
                    @error('message')<p class="cl-field-error">{{ $message }}</p>@enderror
                </div>
                @include('components.turnstile-widget')
                <button type="submit" class="cl-btn-solid">
                    <span>{{ __('messages.landing.schedule') }}</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
                <p class="cl-form-trust">
                    <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                    <span>{{ __('messages.landing.form_privacy_prefix') }} <a href="{{ route('documentation.index') }}">{{ __('messages.landing.form_privacy_link') }}</a>.</span>
                </p>
            </form>
            </div>
        </div>
    </section>

    <section class="cl-section cl-section--white" id="blog">
        <div class="container">
            <div class="cl-section-header">
                <div>
                    <span class="cl-section-kicker">{{ __('messages.landing.blog_kicker') }}</span>
                    <h2 class="cl-section-title mb-1">{{ __('messages.home.latest_blog') }}</h2>
                    <p class="cl-section-subtitle mb-0">{{ __('messages.home.latest_blog_subtitle') }}</p>
                </div>
                <a href="{{ route('blogs.index') }}" class="cl-section-link">{{ __('messages.home.view_all_posts') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <article class="cl-card cl-card--featured-dark cl-glow-card h-100 d-flex flex-column">
                        <div class="cl-card-body d-flex flex-column h-100">
                            <span class="cl-badge">{{ __('messages.home.agent_guide_badge') }}</span>
                            <h5>{{ __('messages.home.agent_guide_title') }}</h5>
                            <p>{{ __('messages.home.agent_guide_text') }}</p>
                            <ul class="cl-featured-guide-points">
                                <li>{{ __('messages.landing.pillar_ai_item_1') }}</li>
                                <li>{{ __('messages.landing.pillar_ai_item_2') }}</li>
                                <li>{{ __('messages.landing.pillar_ai_item_3') }}</li>
                            </ul>
                            <a href="{{ route('services.show', ['slug' => 'agentes-de-ia']) }}" class="cl-link-read mt-auto">
                                {{ __('messages.landing.see_service') }} <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </article>
                </div>
            @if(isset($recentBlogs) && $recentBlogs->count() > 0)
                    @foreach($recentBlogs as $blog)
                        <div class="col-md-6 col-lg-4">
                            <article class="cl-card cl-glow-card cl-card--media">
                                @if($blog->featured_image_url)
                                    <a href="{{ route('blogs.show', ['slug' => $blog->slug]) }}" class="cl-card-media-link">
                                        <img src="{{ $blog->featured_image_url }}" class="cl-card-media" alt="{{ $blog->title }}" width="640" height="360">
                                    </a>
                                @endif
                                <div class="cl-card-body">
                                    <span class="cl-badge">{{ __('messages.home.badge_blog') }}</span>
                                    <h5>{{ $blog->title }}</h5>
                                    <p>{{ \Illuminate\Support\Str::limit($blog->excerpt ?: __('messages.home.card_placeholder'), 120) }}</p>
                                    <a href="{{ route('blogs.show', ['slug' => $blog->slug]) }}" class="cl-link-read">
                                        {{ __('messages.blog.read_more') }} <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
            @endif
            </div>
        </div>
    </section>

    <section class="cl-section">
        <div class="container">
            <span class="cl-section-kicker">{{ __('messages.landing.tech_kicker') }}</span>
            <h2 class="cl-section-title">{{ __('messages.home.technologies_title') }}</h2>
            <p class="cl-section-subtitle">{{ __('messages.home.technologies_subtitle') }}</p>
            @php
                $techCatalog = isset($technologies) ? $technologies : collect();
                $techGroups = [
                    [
                        'title' => __('messages.home.tech_group_data'),
                        'theme' => 'data',
                        'art_view' => '90 15 190 210',
                        'layout' => 'list',
                        'members' => [
                            ['match' => 'fabric', 'label' => 'Fabric', 'description' => __('messages.home.tech_fabric_desc')],
                            ['match' => 'power bi', 'label' => 'Power BI', 'description' => __('messages.home.tech_powerbi_desc')],
                            ['match' => 'tableau', 'label' => 'Tableau', 'description' => __('messages.home.tech_tableau_desc')],
                        ],
                    ],
                    [
                        'title' => __('messages.home.tech_group_automation'),
                        'theme' => 'automation',
                        'art_view' => '70 10 220 190',
                        'layout' => 'list',
                        'members' => [
                            ['match' => 'uipath', 'label' => 'UiPath', 'icon' => 'images/technologies/uipath.png', 'description' => __('messages.home.tech_uipath_desc')],
                            ['match' => 'power automate', 'label' => 'Power Automate', 'description' => __('messages.home.tech_power_automate_desc')],
                            ['match' => 'python', 'label' => 'Python', 'description' => __('messages.home.tech_python_automation_desc')],
                        ],
                    ],
                    [
                        'title' => __('messages.home.tech_group_ai'),
                        'theme' => 'ai',
                        'art_view' => '70 5 210 225',
                        'layout' => 'list',
                        'members' => [
                            ['match' => 'python', 'label' => 'Python', 'description' => __('messages.home.tech_python_agents_desc')],
                            ['match' => 'copilot', 'label' => 'Copilot Studio', 'icon' => 'images/technologies/copilot-studio.png', 'description' => __('messages.home.tech_copilot_desc')],
                            ['match' => 'n8n', 'label' => 'N8n', 'icon' => 'images/technologies/n8n.png', 'description' => __('messages.home.tech_n8n_desc')],
                        ],
                    ],
                    [
                        'title' => __('messages.home.tech_group_cloud'),
                        'theme' => 'cloud',
                        'art_view' => '120 5 175 210',
                        'layout' => 'list',
                        'members' => [
                            ['match' => 'azure', 'label' => 'Azure', 'icon' => 'images/technologies/azure.png', 'description' => __('messages.home.tech_azure_desc')],
                            ['match' => 'aws', 'label' => 'AWS', 'icon' => 'images/technologies/aws.png', 'description' => __('messages.home.tech_aws_desc')],
                        ],
                    ],
                ];
            @endphp
            @include('components.tech-group-sprite')
            <div class="cl-tech-groups mb-4">
                @foreach($techGroups as $group)
                    <article class="cl-tech-group cl-tech-group--{{ $group['theme'] }}">
                        <div class="cl-tech-art" aria-hidden="true">
                            <span class="cl-tech-art-glow"></span>
                            <svg class="cl-tech-art-soft" viewBox="{{ $group['art_view'] }}" preserveAspectRatio="xMidYMid slice" focusable="false">
                                <use href="#cl-tech-art-{{ $group['theme'] }}" width="300" height="300"></use>
                            </svg>
                            <svg class="cl-tech-art-sharp" viewBox="{{ $group['art_view'] }}" preserveAspectRatio="xMidYMid slice" focusable="false">
                                <use href="#cl-tech-art-{{ $group['theme'] }}" width="300" height="300"></use>
                            </svg>
                        </div>
                        <div class="cl-tech-group-body">
                        <h3>{{ $group['title'] }}</h3>
                        <div class="cl-tech-group-items {{ ($group['layout'] ?? '') === 'list' ? 'cl-tech-group-items--list' : '' }}">
                            @foreach($group['members'] as $member)
                                @php
                                    $technology = $techCatalog->first(function ($item) use ($member) {
                                        return str_contains(mb_strtolower((string) $item->name), $member['match']);
                                    });
                                    if (! $technology) {
                                        $technology = (object) ['name' => $member['label']];
                                    }
                                    $hasCatalogIcon = is_object($technology)
                                        && method_exists($technology, 'publicIconPath')
                                        && $technology->publicIconPath();
                                    if (! $hasCatalogIcon && ! empty($member['icon'])) {
                                        $technology = (object) [
                                            'name' => $technology->name ?? $member['label'],
                                            'icon_path' => $member['icon'],
                                        ];
                                    }
                                    $techDescription = $member['description'] ?? '';
                                @endphp
                                <div class="cl-tech-item {{ $techDescription !== '' ? 'cl-tech-item--row' : '' }}">
                                    @include('components.technology-icon', ['technology' => $technology, 'size' => 44])
                                    <div class="cl-tech-copy">
                                        <h4>{{ $technology->name }}</h4>
                                        @if($techDescription !== '')
                                            <p>{{ $techDescription }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/landing.js') }}?v={{ file_exists(public_path('js/landing.js')) ? filemtime(public_path('js/landing.js')) : '1' }}" defer></script>
@endpush
