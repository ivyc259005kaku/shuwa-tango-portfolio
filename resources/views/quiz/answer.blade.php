@extends('layouts.app')

@section('title', "問{$current}の答え")

@section('content')
    <x-quiz-card :sign="$sign" :options="$options" :current="$current" :total="$total"
                 :selected-id="$selectedId" :is-correct="$isCorrect" :correct-word="$correctWord" :is-last="$isLast" />
@endsection
