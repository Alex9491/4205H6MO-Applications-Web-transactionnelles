@extends('layouts.app')

@section('title', 'Administration')

@section('content')
    <h1>Administration</h1>

    <h2>Liste des utilisateurs</h2>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p role="alert">{{ session('error') }}</p>
    @endif

    <table class="admin-users">
        <thead>
            <tr>
                <th>Nom</th>
                <th>Courriel</th>
                <th>Rôle</th>
                <th>{{ __('interface.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($utilisateurs as $utilisateur)
                <tr>
                    <td>{{ $utilisateur->nom }}</td>
                    <td>{{ $utilisateur->courriel }}</td>
                    <td>{{ $utilisateur->role }}</td>
                    <td>
                        @if (auth()->user()->idUtilisateurs !== $utilisateur->idUtilisateurs)
                            <form
                                method="POST"
                                action="{{ route('admin.utilisateurs.destroy', $utilisateur) }}"
                                onsubmit="return confirm('{{ __('interface.confirm_delete_user') }}')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit">{{ __('interface.delete') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Aucun utilisateur trouvé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection