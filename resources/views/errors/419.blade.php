@extends('errors.layout')
@section('code', '419')
@section('title', __('Page expired'))
@section('heading', __('This page went a little stale.'))
@section('message', __('You were away for a while, so the form expired to keep your account safe. Refresh and try again.'))
@section('actions')<a href="{{ url()->previous() }}" class="btn-primary">{{ __('Refresh and try again') }}</a><a href="{{ url('/') }}" class="btn-ghost">{{ __('Back to Bookworm') }}</a>@endsection
