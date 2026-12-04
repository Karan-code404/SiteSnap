@extends('layouts.app')

@section('title', 'SiteSnap — AI Builds My Website')

@section('nav')
    <span class="badge">Status: Running</span>
@endsection

@section('content')
    <section class="card">
        <span class="eyebrow">SiteSnap</span>
        <h1>Turn verified business details into a ready-to-publish website.</h1>
        <p class="lead">
            SiteSnap is running cleanly. Submit business documents, price lists, photos, and links — every generated page stays grounded strictly in confirmed facts, with ambiguous items flagged for review before publishing.
        </p>

        <div class="actions-row">
            <a href="{{ url('/') }}" class="btn btn-primary">SiteSnap Ready</a>
            <span class="text-sm text-muted">Laravel {{ app()->version() }} &middot; MySQL connected</span>
        </div>

        <hr class="divider">

        <div class="grid-3">
            <div class="surface">
                <h3>1. Source Intake</h3>
                <p class="text-sm text-muted" style="margin-bottom: 0;">
                    Collects business notes, social links, PDFs, price lists, and photos in one structured record.
                </p>
            </div>
            <div class="surface">
                <h3>2. Fact Verification</h3>
                <p class="text-sm text-muted" style="margin-bottom: 0;">
                    Separates confirmed facts from conflicting or ambiguous claims for owner clarification.
                </p>
            </div>
            <div class="surface">
                <h3>3. Structured Publishing</h3>
                <p class="text-sm text-muted" style="margin-bottom: 0;">
                    Renders clean, ordered website sections ready for review and publishing under a unique slug.
                </p>
            </div>
        </div>
    </section>
@endsection
