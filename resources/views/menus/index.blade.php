@extends('layouts.app')

@section('title', __('interface.menus'))

@section('content')
    <h1>{{ __('interface.menus') }}</h1>

    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif

    @auth
        <p class="create-recipe-action">
            <a href="{{ route('menus.create') }}">
                {{ __('interface.create_menu') }}
            </a>
        </p>
    @endauth

    <div class="recipe-search">
        <label for="search">{{ __('interface.search_menus') }}</label>
        <input id="search" type="search" autocomplete="off"
            data-search-url="{{ route('recherche.menus') }}"
            data-searching="{{ __('interface.searching') }}"
            data-empty="{{ __('interface.no_results') }}"
            data-count="{{ __('interface.results') }}"
            data-error="{{ __('interface.search_error') }}">

        <p id="search-status" role="status" aria-live="polite"></p>
        <ul id="search-results"></ul>
    </div>

    @auth
        <h2>{{ __('interface.my_menus') }}</h2>

        @if ($mesMenus->isNotEmpty())
            <div class="recipe-grid">
                @foreach ($mesMenus as $menu)
                    <article class="recipe-card">
                        <a class="recipe-card-image recipe-card-placeholder" href="{{ route('menus.show', $menu) }}" aria-label="{{ $menu->nom }}"></a>

                        <div class="recipe-card-body">
                            <h2>
                                <a href="{{ route('menus.show', $menu) }}">
                                    {{ $menu->nom }}
                                </a>
                            </h2>

                            <p>
                                {{ __('interface.author') }} :
                                {{ $menu->user?->nom ?? __('interface.unknown_user') }}
                            </p>

                            <p class="recipe-meta">
                                {{ __('interface.recipes_count', ['count' => $menu->recettes_count]) }}
                            </p>

                            <p class="recipe-description">
                                {{ mb_substr($menu->description ?? '', 0, 20) }}@if (mb_strlen($menu->description ?? '') > 20)…@endif
                            </p>

                            <a class="recipe-card-link" href="{{ route('menus.show', $menu) }}">
                                {{ __('interface.view_menu') }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p>{{ __('interface.no_menus') }}</p>
        @endif

        <hr>

        <h2>{{ __('interface.all_menus') }}</h2>
    @endauth

    @if ($menus->isNotEmpty())
        <div class="recipe-grid">
            @foreach ($menus as $menu)
                <article class="recipe-card">
                    <a class="recipe-card-image recipe-card-placeholder" href="{{ route('menus.show', $menu) }}" aria-label="{{ $menu->nom }}"></a>

                    <div class="recipe-card-body">
                        <h2>
                            <a href="{{ route('menus.show', $menu) }}">
                                {{ $menu->nom }}
                            </a>
                        </h2>

                        <p>
                            {{ __('interface.author') }} :
                            {{ $menu->user?->nom ?? __('interface.unknown_user') }}
                        </p>

                        <p class="recipe-meta">
                            {{ __('interface.recipes_count', ['count' => $menu->recettes_count]) }}
                        </p>

                        <p class="recipe-description">
                            {{ mb_substr($menu->description ?? '', 0, 20) }}@if (mb_strlen($menu->description ?? '') > 20)…@endif
                        </p>

                        <a class="recipe-card-link" href="{{ route('menus.show', $menu) }}">
                            {{ __('interface.view_menu') }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <p>{{ __('interface.no_menus') }}</p>
    @endif

    @if ($menus->hasPages())
        <nav class="pagination" aria-label="Pagination">
            @if ($menus->onFirstPage())
                <span class="pagination-disabled" aria-disabled="true">{{ __('pagination.previous') }}</span>
            @else
                <a href="{{ $menus->previousPageUrl() }}" rel="prev">{{ __('pagination.previous') }}</a>
            @endif

            @if ($menus->hasMorePages())
                <a href="{{ $menus->nextPageUrl() }}" rel="next">{{ __('pagination.next') }}</a>
            @else
                <span class="pagination-disabled" aria-disabled="true">{{ __('pagination.next') }}</span>
            @endif
        </nav>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/recherche.js') }}" defer></script>
@endpush
