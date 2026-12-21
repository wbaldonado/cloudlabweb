@extends('layouts.app')

@section('title', __('messages.contact.title') . ' - CloudLab Latam')

@section('content')
<div class="cl-page">
    <section class="cl-page-hero">
        <div class="container">
            <span class="cl-page-hero__eyebrow">{{ __('messages.landing.contact_kicker') }}</span>
            <h1>{{ __('messages.contact.title') }}</h1>
            <p class="cl-page-hero__lead">{{ __('messages.contact.subtitle') }}</p>
        </div>
    </section>

<section class="contact-section pt-5">
    <div class="container">
        <div class="row g-4">
            <!-- Left Column - Contact Information -->
            <div class="col-lg-5 mb-4 mb-lg-0">
                <div class="contact-info-card scroll-animate slide-left stagger-1">
                    <h3 class="contact-card-title mb-4">{{ __('messages.contact.get_in_touch') }}</h3>

                    <div class="contact-item mb-4">
                        <div class="contact-icon-wrapper">
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                        </div>
                        <div class="contact-details">
                            <p class="contact-label">{{ __('messages.contact.email') }}</p>
                            <a href="mailto:{{ __('messages.contact.email_address') }}" class="contact-value">{{ __('messages.contact.email_address') }}</a>
                        </div>
                    </div>

                    <div class="contact-item mb-4">
                        <div class="contact-icon-wrapper">
                            <i class="bi bi-telephone" aria-hidden="true"></i>
                        </div>
                        <div class="contact-details">
                            <p class="contact-label">{{ __('messages.footer.phone') }}</p>
                            <a href="tel:+573208156396" class="contact-value">+57 320 815 6396</a>
                        </div>
                    </div>

                    <div class="contact-item mb-4">
                        <div class="contact-icon-wrapper">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        </div>
                        <div class="contact-details">
                            <p class="contact-label">{{ __('messages.contact.location') }}</p>
                            <p class="contact-value">{{ __('messages.footer.address_value') }}</p>
                        </div>
                    </div>

                    <div class="pt-4 mt-4 border-top border-secondary border-opacity-25">
                        <div class="d-flex align-items-center gap-2 mb-2 text-light small">
                            <i class="bi bi-check-circle-fill" style="color: #34d399;" aria-hidden="true"></i>
                            <span>{{ __('messages.landing.process_trust_1') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2 text-light small">
                            <i class="bi bi-check-circle-fill" style="color: #34d399;" aria-hidden="true"></i>
                            <span>{{ __('messages.landing.hero_fact_delivery') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-light small">
                            <i class="bi bi-shield-check" style="color: #7ef9ff;" aria-hidden="true"></i>
                            <span>{{ __('messages.landing.trust_privacy_text') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Contact Form -->
            <div class="col-lg-7">
                <div class="contact-form-card group scroll-animate slide-right stagger-2">
                    <h3 class="contact-card-title mb-4">{{ __('messages.contact.send_message') }}</h3>
                    
                    @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show animate-slide-down mb-4" role="alert">
                        <div class="flex items-center">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            {{ session('success') }}
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif
                    @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show animate-slide-down mb-4" role="alert">
                        <div class="flex items-center">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            {{ session('error') }}
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif

                    <form id="contactForm" action="{{ route('contact.store') }}" method="POST" class="contact-form">
                        @csrf
                        <input type="hidden" name="form_token" value="{{ \App\Support\ContactFormGuard::token() }}">
                        <div class="cl-hp" aria-hidden="true">
                            <input type="text" name="cl_hp" tabindex="-1" autocomplete="off" value="">
                        </div>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-4 mb-md-0">
                                <label for="name" class="form-label block mb-2 font-semibold text-gray-700">{{ __('messages.contact.name') }} *</label>
                                <div class="relative input-wrapper">
                                    <input type="text" 
                                           class="form-control input-field @error('name') is-invalid border-red-500 @enderror" 
                                           id="name" 
                                           name="name" 
                                           value="{{ old('name') }}" 
                                           placeholder="{{ __('messages.contact.name_placeholder') }}" 
                                           required>
                                    <div class="input-focus-ring"></div>
                                </div>
                                @error('name')
                                <div class="invalid-feedback mt-1 text-red-600 text-sm animate-shake">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label block mb-2 font-semibold text-gray-700">{{ __('messages.contact.email') }} *</label>
                                <div class="relative input-wrapper">
                                    <input type="email" 
                                           class="form-control input-field @error('email') is-invalid border-red-500 @enderror" 
                                           id="email" 
                                           name="email" 
                                           value="{{ old('email') }}" 
                                           placeholder="{{ __('messages.contact.email_placeholder') }}" 
                                           required>
                                    <div class="input-focus-ring"></div>
                                </div>
                                @error('email')
                                <div class="invalid-feedback mt-1 text-red-600 text-sm animate-shake">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6 mb-4 mb-md-0">
                                <label for="company" class="form-label block mb-2 font-semibold text-gray-700">{{ __('messages.contact.company') }} *</label>
                                <div class="relative input-wrapper">
                                    <input type="text" 
                                           class="form-control input-field @error('company') is-invalid border-red-500 @enderror" 
                                           id="company" 
                                           name="company" 
                                           value="{{ old('company') }}" 
                                           placeholder="{{ __('messages.contact.company_placeholder') }}"
                                           required>
                                    <div class="input-focus-ring"></div>
                                </div>
                                @error('company')
                                <div class="invalid-feedback mt-1 text-red-600 text-sm animate-shake">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="subject" class="form-label block mb-2 font-semibold text-gray-700">{{ __('messages.contact.subject') }}</label>
                                <div class="relative input-wrapper">
                                    <input type="text" 
                                           class="form-control input-field @error('subject') is-invalid border-red-500 @enderror" 
                                           id="subject" 
                                           name="subject" 
                                           value="{{ old('subject') }}" 
                                           placeholder="{{ __('messages.contact.subject_placeholder') }}">
                                    <div class="input-focus-ring"></div>
                                </div>
                                @error('subject')
                                <div class="invalid-feedback mt-1 text-red-600 text-sm animate-shake">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-5">
                            <label for="message" class="form-label block mb-2 font-semibold text-gray-700">{{ __('messages.contact.message') }} *</label>
                            <div class="relative input-wrapper">
                                <textarea class="form-control input-field @error('message') is-invalid border-red-500 @enderror" 
                                          id="message" 
                                          name="message" 
                                          rows="6" 
                                          placeholder="{{ __('messages.contact.message_placeholder') }}" 
                                          required>{{ old('message') }}</textarea>
                                <div class="input-focus-ring"></div>
                            </div>
                            @error('message')
                            <div class="invalid-feedback mt-1 text-red-600 text-sm animate-shake">{{ $message }}</div>
                            @enderror
                        </div>

                        @include('components.turnstile-widget')

                        <button type="submit"
                                id="submitBtn"
                                class="btn btn-primary w-100 submit-button">
                            <span class="d-inline-flex align-items-center justify-content-center gap-2">
                                <span class="submit-text">{{ __('messages.contact.send') }}</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </span>
                        </button>
                        <p class="cl-form-trust">
                            <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                            <span>{{ __('messages.landing.form_privacy_prefix') }} <a href="{{ route('documentation.index') }}">{{ __('messages.landing.form_privacy_link') }}</a>.</span>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function() {
    // Trigger fade-in animations on load
    const animatedElements = document.querySelectorAll('.opacity-0');
    animatedElements.forEach((el, index) => {
        setTimeout(() => {
            el.classList.add('opacity-100');
            el.classList.remove('opacity-0');
        }, index * 100);
    });

    // Input focus effects
    const inputs = document.querySelectorAll('.input-field');
    inputs.forEach(input => {
        const wrapper = input.closest('.input-wrapper');
        const focusRing = wrapper?.querySelector('.input-focus-ring');

        input.addEventListener('focus', function() {
            wrapper?.classList.add('input-focused');
            if (focusRing) {
                focusRing.style.transform = 'scaleX(1)';
                focusRing.style.opacity = '1';
            }
        });

        input.addEventListener('blur', function() {
            wrapper?.classList.remove('input-focused');
            if (focusRing) {
                focusRing.style.transform = 'scaleX(0)';
                focusRing.style.opacity = '0';
            }
        });

        // Real-time validation
        input.addEventListener('input', function() {
            if (input.validity.valid) {
                input.classList.remove('border-red-500');
                input.classList.add('border-green-500');
                setTimeout(() => {
                    input.classList.remove('border-green-500');
                }, 2000);
            }
        });
    });

    // Form submission animation
    const form = document.getElementById('contactForm');
    const submitBtn = document.getElementById('submitBtn');
    
    form.addEventListener('submit', function(e) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>{{ __('messages.cloudbot.form_sending') }}';
        submitBtn.classList.add('opacity-75');
    });

    // Character counter for textarea
    const textarea = document.getElementById('message');
    if (textarea) {
        const maxLength = 1000;
        const counter = document.createElement('div');
        counter.className = 'text-sm text-gray-500 mt-1 text-right';
        counter.textContent = `0 / ${maxLength}`;
        textarea.parentElement.appendChild(counter);

        textarea.addEventListener('input', function() {
            const length = this.value.length;
            counter.textContent = `${length} / ${maxLength}`;
            if (length > maxLength * 0.9) {
                counter.classList.add('text-orange-500');
                counter.classList.remove('text-gray-500');
            } else {
                counter.classList.remove('text-orange-500');
                counter.classList.add('text-gray-500');
            }
        });
    }
});
</script>
@endsection

