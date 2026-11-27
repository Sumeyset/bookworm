@extends('errors.layout')
@section('code', '503')
@section('title', 'Back soon')
@section('heading', 'We’re rearranging the shelves.')
@section('message', 'Bookworm is having a short tidy-up and will be back in a few minutes. Your books are safe.')
@section('actions')<button type="button" onclick="location.reload()" class="btn-primary">Try again</button>@endsection
