@extends('errors.layout')
@section('code', '503')
@section('title', __('Back soon'))
@section('heading', __('We’re rearranging the shelves.'))
@section('message', __('Bookworm is having a short tidy-up and will be back in a few minutes. Your books are safe.'))
@section('actions')<button type="button" onclick="location.reload()" class="btn-primary">{{ __('Try again') }}</button>@endsection
