@extends('layouts.app')

@section('title', 'Frequently Asked Questions (FAQ) - Shrawan Effects')
@section('meta_description', 'Answers to frequently asked questions about reading articles, contributing technical guides, Schema.org markup, and using tools on Shrawan Effects.')
@section('canonical_url', route('faq'))
@push('schema')
{!! \App\Services\Seo\SeoSchemaService::generateFaqSchema([
    ['question' => 'How often is new content published?', 'answer' => 'We publish in-depth technical breakdowns, architectural tutorials, and developer guides multiple times every week across various categories including Laravel, Web Development, and UI/UX Design.'],
    ['question' => 'Can I bookmark or save articles to read later?', 'answer' => 'Yes! Registered readers can bookmark articles, comment, and receive customized newsletter digests tailored to their favorite topics and tags.'],
    ['question' => 'How do I apply to become a contributing author?', 'answer' => 'You can apply via our Contact page by submitting a sample draft or linking to your existing technical portfolio.'],
    ['question' => 'Does the platform support Schema.org rich snippets and Table of Contents?', 'answer' => 'Yes! Every article automatically generates Google-compliant Schema.org JSON-LD structured data and dynamic Table of Contents navigation with smooth scrolling and scroll-spy active state highlighting.'],
]) !!}
{!! \App\Services\Seo\SeoSchemaService::generateBreadcrumbSchema([['name' => 'Home', 'url' => route('home')], ['name' => 'FAQ', 'url' => route('faq')]]) !!}
@endpush

@section('content')
    <div class="py-4 hero-banner mb-4">
        <div class="container position-relative" style="z-index: 1;">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">FAQ</li>
                </ol>
            </nav>
            <h1 class="fw-bold mb-1 display-5">Frequently Asked <span class="text-gradient">Questions</span></h1>
            <p class="text-body-secondary mb-0 fs-5">Everything you need to know about publishing, reading, and engaging on our platform.</p>
        </div>
    </div>

    <div class="container mb-5">
        <div class="bento-grid">
            <!-- General & Reading Accordion Bento Cell -->
            <div class="bento-span-6">
                <div class="bento-card p-4 h-100">
                    <h4 class="fw-bold mb-3 d-flex align-items-center">
                        <i class="bi bi-journal-bookmark-fill text-success me-2 fs-4"></i> General &amp; Reading
                    </h4>
                    <div class="accordion accordion-flush d-flex flex-column gap-3" id="generalFaqAccordion">
                        <div class="accordion-item border rounded-4 bg-body overflow-hidden">
                            <h2 class="accordion-header" id="gHeading1">
                                <button class="accordion-button fw-bold text-body bg-transparent p-3 p-md-4" type="button" data-bs-toggle="collapse" data-bs-target="#gCollapse1" aria-expanded="true">
                                    <span class="badge rounded-circle me-3 px-2 py-1" style="background: #2B3752; color: #F4F7ED;">Q1</span>
                                    How often is new content published?
                                </button>
                            </h2>
                            <div id="gCollapse1" class="accordion-collapse collapse show" data-bs-parent="#generalFaqAccordion">
                                <div class="accordion-body px-4 pb-4 pt-0 text-body-secondary">
                                    We publish in-depth technical breakdowns, architectural tutorials, and developer guides multiple times every week across various categories including Laravel, Web Development, and UI/UX Design.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border rounded-4 bg-body overflow-hidden">
                            <h2 class="accordion-header" id="gHeading2">
                                <button class="accordion-button collapsed fw-bold text-body bg-transparent p-3 p-md-4" type="button" data-bs-toggle="collapse" data-bs-target="#gCollapse2" aria-expanded="false">
                                    <span class="badge rounded-circle me-3 px-2 py-1" style="background: #2B3752; color: #F4F7ED;">Q2</span>
                                    Can I bookmark or save articles to read later?
                                </button>
                            </h2>
                            <div id="gCollapse2" class="accordion-collapse collapse" data-bs-parent="#generalFaqAccordion">
                                <div class="accordion-body px-4 pb-4 pt-0 text-body-secondary">
                                    Yes! Registered readers can bookmark articles, comment, and receive customized newsletter digests tailored to their favorite topics and tags.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Writing & Authorship Accordion Bento Cell -->
            <div class="bento-span-6">
                <div class="bento-card p-4 h-100">
                    <h4 class="fw-bold mb-3 d-flex align-items-center">
                        <i class="bi bi-pencil-square text-success me-2 fs-4"></i> Authors &amp; Publishing
                    </h4>
                    <div class="accordion accordion-flush d-flex flex-column gap-3" id="authorFaqAccordion">
                        <div class="accordion-item border rounded-4 bg-body overflow-hidden">
                            <h2 class="accordion-header" id="aHeading1">
                                <button class="accordion-button collapsed fw-bold text-body bg-transparent p-3 p-md-4" type="button" data-bs-toggle="collapse" data-bs-target="#aCollapse1" aria-expanded="false">
                                    <span class="badge rounded-circle me-3 px-2 py-1" style="background: #86EE60; color: #2B3752;">Q3</span>
                                    How do I apply to become a contributing author?
                                </button>
                            </h2>
                            <div id="aCollapse1" class="accordion-collapse collapse" data-bs-parent="#authorFaqAccordion">
                                <div class="accordion-body px-4 pb-4 pt-0 text-body-secondary">
                                    You can apply via our <a href="{{ route('contact.index') }}" class="text-decoration-none fw-semibold text-success">Contact page</a> by submitting a sample draft or linking to your existing technical portfolio.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border rounded-4 bg-body overflow-hidden">
                            <h2 class="accordion-header" id="aHeading2">
                                <button class="accordion-button collapsed fw-bold text-body bg-transparent p-3 p-md-4" type="button" data-bs-toggle="collapse" data-bs-target="#aCollapse2" aria-expanded="false">
                                    <span class="badge rounded-circle me-3 px-2 py-1" style="background: #86EE60; color: #2B3752;">Q4</span>
                                    Does the platform support Schema.org rich snippets and Table of Contents?
                                </button>
                            </h2>
                            <div id="aCollapse2" class="accordion-collapse collapse" data-bs-parent="#authorFaqAccordion">
                                <div class="accordion-body px-4 pb-4 pt-0 text-body-secondary">
                                    Yes! Every article automatically generates Google-compliant Schema.org JSON-LD structured data and dynamic Table of Contents navigation with smooth scrolling and scroll-spy active state highlighting.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Full-Width Support CTA Navy Bento Tile -->
            <div class="bento-span-12">
                <div class="card card-newsletter-gradient bento-card-navy p-4 p-md-5 text-center">
                    <h3 class="fw-bold mb-2">Still have questions?</h3>
                    <p class="opacity-75 mb-4">Can't find the answer you're looking for? Our team is always here to help.</p>
                    <div>
                        <a href="{{ route('contact.index') }}" class="btn btn-gradient rounded-pill px-4 py-2 fw-bold">
                            <i class="bi bi-envelope-heart-fill me-1"></i> Contact Support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
