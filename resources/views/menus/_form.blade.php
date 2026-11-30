@csrf

@php
    $recettesSelectionnees = old('recettes', $menu?->recettes->pluck('idrecette')->all() ?? []);
@endphp

<label for="nom">{{ __('interface.name') }}</label>
<input
    id="nom"
    name="nom"
    value="{{ old('nom', $menu?->nom) }}"
>
@error('nom')
    <p>{{ $message }}</p>
@enderror

<label for="description">{{ __('interface.description') }}</label>
<textarea id="description" name="description">{{ old('description', $menu?->description) }}</textarea>
@error('description')
    <p>{{ $message }}</p>
@enderror

<fieldset>
    <legend>{{ __('interface.recipes') }}</legend>

    @forelse ($recettes as $recette)
        <label for="recette-{{ $recette->idrecette }}">
            <input
                id="recette-{{ $recette->idrecette }}"
                type="checkbox"
                name="recettes[]"
                value="{{ $recette->idrecette }}"
                @checked(is_array($recettesSelectionnees) && in_array($recette->idrecette, $recettesSelectionnees))
            >
            {{ $recette->nom }}
        </label>
    @empty
        <p>{{ __('interface.no_recipes') }}</p>
    @endforelse
</fieldset>
@error('recettes')
    <p>{{ $message }}</p>
@enderror

<button type="submit">{{ __('interface.save') }}</button>
