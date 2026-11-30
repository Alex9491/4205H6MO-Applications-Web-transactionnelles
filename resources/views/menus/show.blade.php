@extends('layouts.app')

@section('title', $menu->nom)

@section('content')
    <p>
        <a href="{{ route('menus.index') }}">
            {{ __('interface.back_menus') }}
        </a>
    </p>

    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif

    <h1>{{ $menu->nom }}</h1>
    <p>
        {{ __('interface.author') }} :
        {{ $menu->user?->nom ?? __('interface.unknown_user') }}
    </p>
    <p>{{ $menu->description }}</p>

    @can('update', $menu)
        <p>
            <a href="{{ route('menus.edit', $menu) }}">
                {{ __('interface.edit') }}
            </a>
        </p>
    @endcan

    @can('delete', $menu)
        <form method="post" action="{{ route('menus.destroy', $menu) }}">
            @csrf
            @method('DELETE')

            <button
                type="submit"
                onclick="return confirm('{{ __('interface.confirm_delete_menu') }}')"
            >
                {{ __('interface.delete') }}
            </button>
        </form>
    @endcan

    <hr>

    <h2>{{ __('interface.recipes') }}</h2>

    @if ($menu->recettes->isNotEmpty())
        <div class="recipe-grid">
            @foreach ($menu->recettes as $recette)
                <article class="recipe-card">
                    <div class="recipe-card-body">
                        <h3>
                            <a href="{{ route('recettes.show', $recette) }}">
                                {{ $recette->nom }}
                            </a>
                        </h3>

                        <p>
                            {{ __('interface.author') }} :
                            {{ $recette->user?->nom ?? __('interface.unknown_user') }}
                        </p>

                        @if ($recette->categorie)
                            <p class="recipe-meta">{{ $recette->categorie->nom }}</p>
                        @endif

                        @can('update', $menu)
                            <form
                                method="post"
                                action="{{ route('menus.recettes.detach', [$menu, $recette]) }}"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit">
                                    {{ __('interface.remove_from_menu') }}
                                </button>
                            </form>
                        @endcan
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <p>{{ __('interface.no_recipes') }}</p>
    @endif

    @can('update', $menu)
        @if ($recettesDisponibles->isNotEmpty())
            <hr>

            <h2>{{ __('interface.add_recipe_to_menu') }}</h2>

            <form method="post" action="{{ route('menus.recettes.attach', $menu) }}">
                @csrf

                <label for="idrecette">{{ __('interface.choose_recipe') }}</label>
                <select id="idrecette" name="idrecette">
                    @foreach ($recettesDisponibles as $recette)
                        <option value="{{ $recette->idrecette }}">
                            {{ $recette->nom }}
                        </option>
                    @endforeach
                </select>
                @error('idrecette')
                    <p>{{ $message }}</p>
                @enderror

                <button type="submit">
                    {{ __('interface.add_recipe_to_menu') }}
                </button>
            </form>
        @endif
    @endcan
@endsection
