@extends('layout.main')
@section('title', $category->name)
@php use App\Support\Site; @endphp

@section('main-section')
    <section class="band">
        <p style="margin-bottom:16px"><a class="link" href="{{ route('documents') }}">@svg('heroicon-o-arrow-left', 'ico') {{ __('सभी डाउनलोड') }}</a></p>
        <h1 style="margin-bottom:28px">{{ $category->name }}</h1>
        @if ($documents->isNotEmpty())
            <ul class="docs">
                @foreach ($documents as $document)
                    <li><a href="{{ route('documents.download', $document->id) }}">
                        @svg('heroicon-o-document-text', 'ico')
                        <span><b>{{ $document->title }}</b><small>{{ strtoupper($document->file_type) }}, {{ Site::date($document->updated_at) }}</small></span>
                        @svg('heroicon-o-arrow-down-tray', 'ico')
                    </a></li>
                @endforeach
            </ul>
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-document-text', 'heading' => __('इस श्रेणी में अभी कोई दस्तावेज़ नहीं है')])
        @endif
    </section>
@endsection
