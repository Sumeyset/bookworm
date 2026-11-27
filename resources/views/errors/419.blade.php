@extends('errors.layout')
@section('code', '419')
@section('title', 'Page expired')
@section('heading', 'This page went a little stale.')
@section('message', 'You were away for a while, so the form expired to keep your account safe. Refresh and try again.')
@section('actions')<a href="{{ url()->previous() }}" class="btn-primary">Refresh and try again</a><a href="{{ url('/') }}" class="btn-ghost">Back to Bookworm</a>@endsection
