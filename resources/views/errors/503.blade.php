@extends('errors.layout')

@section('code', '503')
@section('title', 'We will be right back')
@section('message', 'The site is being updated. Please try again in a few minutes.')
@section('action')
    <a href="">Try again</a>
@endsection
