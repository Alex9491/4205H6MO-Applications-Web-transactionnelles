@extends('layouts.app')

@section('title', __('interface.edit_menu_title'))

@section('content')
    <h1>{{ __('interface.edit_menu_title') }}</h1>

    <form method="post" action="{{ route('menus.update', $menu) }}">
        @method('PATCH')
        @include('menus._form')
    </form>

    <p>
        <a href="{{ route('menus.show', $menu) }}">
            {{ __('interface.cancel') }}
        </a>
    </p>
@endsection
