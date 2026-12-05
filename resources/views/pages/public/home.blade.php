@extends('layouts.public')

@section('title', ($translation->meta_title ?: $translation->title).' — '.($chrome['settings']['site.name'] ?? config('app.name')))
@section('description', $translation->meta_description ?: $translation->summary)

@section('content')
    @include('partials.public.blocks')
@endsection
