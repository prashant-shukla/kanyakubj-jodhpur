@extends('layout.main')
@section('title', __('डाउनलोड'))
@php use App\Support\Site; @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('डाउनलोड'), 'lead' => __('समाज के प्रपत्र, सूचनाएँ और दस्तावेज़।'), 'image' => 'mission-heritage'])

    <section class="band">
        @if (session('error'))<p class="notice bad" role="alert">{{ session('error') }}</p>@endif
        @if ($categories->isNotEmpty())
            <div class="folders">
                @foreach ($categories as $category)
                    <a href="{{ route('documents.category', $category->slug) }}">
                        <img src="{{ Site::media($category->thumb) }}" alt="" loading="lazy">
                        <h3>{{ $category->name }}</h3>
                        <p>{{ trans_choice(':count दस्तावेज़', $category->documents_count) }}</p>
                    </a>
                @endforeach
            </div>
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-document-arrow-down', 'heading' => __('दस्तावेज़ जल्द जोड़े जाएँगे'), 'text' => __('किसी प्रपत्र की तुरंत आवश्यकता हो तो हमसे संपर्क करें।'), 'link' => 'contact', 'label' => __('संपर्क करें')])
        @endif
    </section>
@endsection
