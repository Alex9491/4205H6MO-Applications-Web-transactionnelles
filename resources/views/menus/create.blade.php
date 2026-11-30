@extends('layouts.app')

@section('title', __('interface.create_menu_title'))

@section('content')
    <h1>{{ __('interface.create_menu_title') }}</h1>

    <form method="post" action="{{ route('menus.store') }}">
        @include('menus._form', ['menu' => null])
    </form>

    <p>
        <a href="{{ route('menus.index') }}">
            {{ __('interface.back_menus') }}
        </a>
    </p>
@endsection
