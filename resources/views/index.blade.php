@extends('layout')
@section('title', $title)

@if ($centerImages)
    @push('meta')
        <meta property="og:image" content="{{ $centerImages[0]['absolute_url'] }}">
        <meta name="twitter:card" content="summary_large_image">
    @endpush
@endif

@section('content')
    @include('partial.stats', ['stat' => $stat])
    @if ($centerImages)
        @include('partial.center_photo', ['images' => $centerImages, 'alt' => $title])
    @endif
    @include('partial.current_events', ['eventsHtml' => $eventsHtml])

    @if ($overview)
        @include('chart', ['graphData' => $overview])
    @endif

    @if ($graphData)
        @include('chart', ['graphData' => $graphData])
    @endif

    @if ($addresses)
        @include('partial.section_title', ['title' => __('web.frequent_addresses')])
        @include('partial.addresses_list', ['addresses' => $addresses, 'withSC' => false])
    @endif

@endsection
