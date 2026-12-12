@extends('layouts.app')

@section('title', "問{$current}")

@section('content')
    <x-quiz-card :sign="$sign" :options="$options" :current="$current" :total="$total" />
@endsection
