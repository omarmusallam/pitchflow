@extends('errors.layout')

@section('code', '500')
@section('title', 'Something went wrong on our side')
@section('message', 'The problem was recorded. Please try again in a moment.')
@section('action')
    <a href="">Try again</a>
@endsection
