<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnregistrerMenuRequest;
use App\Models\Menu;
use App\Models\Recette;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $menus = Menu::query()
            ->with('user:idUtilisateurs,nom')
            ->withCount('recettes')
            ->orderBy('nom')
            ->paginate(12);

        $mesMenus = auth()->check()
            ? $request->user()->menus()
                ->with('user:idUtilisateurs,nom')
                ->withCount('recettes')
                ->orderBy('nom')
                ->get()
            : collect();

        return view('menus.index', compact('menus', 'mesMenus'));
    }

    public function create(): View
    {
        $recettes = Recette::query()
            ->orderBy('nom')
            ->get(['idrecette', 'nom']);

        return view('menus.create', compact('recettes'));
    }

    public function store(EnregistrerMenuRequest $request): RedirectResponse
    {
        $nouvelId = (Menu::query()->max('idmenu') ?? 0) + 1;

        $menu = DB::transaction(function () use ($request, $nouvelId): Menu {
            $menu = Menu::create([
                'idmenu' => $nouvelId,
                'idutilisateur' => $request->user()->idUtilisateurs,
                'nom' => $request->validated('nom'),
                'description' => $request->validated('description'),
            ]);

            $menu->recettes()->sync($request->validated('recettes', []));

            return $menu;
        });

        return redirect()->route('menus.show', $menu)
            ->with('status', 'Menu créé avec succès.');
    }

    public function show(Menu $menu): View
    {
        $menu->load(['user', 'recettes.categorie', 'recettes.user']);

        $recettesDisponibles = Recette::query()
            ->whereNotIn('idrecette', $menu->recettes->modelKeys())
            ->orderBy('nom')
            ->get(['idrecette', 'nom']);

        return view('menus.show', compact('menu', 'recettesDisponibles'));
    }

    public function edit(Menu $menu): View
    {
        Gate::authorize('update', $menu);

        $recettes = Recette::query()
            ->orderBy('nom')
            ->get(['idrecette', 'nom']);

        return view('menus.edit', compact('menu', 'recettes'));
    }

    public function update(
        EnregistrerMenuRequest $request,
        Menu $menu
    ): RedirectResponse {
        Gate::authorize('update', $menu);

        DB::transaction(function () use ($request, $menu): void {
            $menu->update([
                'nom' => $request->validated('nom'),
                'description' => $request->validated('description'),
            ]);

            $menu->recettes()->sync($request->validated('recettes', []));
        });

        return redirect()->route('menus.show', $menu)
            ->with('status', 'Menu modifié avec succès.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        Gate::authorize('delete', $menu);

        DB::transaction(function () use ($menu): void {
            $menu->recettes()->detach();
            $menu->delete();
        });

        return redirect()->route('menus.index')
            ->with('status', 'Menu supprimé avec succès.');
    }

    public function attachRecette(Request $request, Menu $menu): RedirectResponse
    {
        Gate::authorize('update', $menu);

        $data = $request->validate([
            'idrecette' => ['required', 'integer', 'exists:Recettes,idrecette'],
        ]);

        $menu->recettes()->syncWithoutDetaching([$data['idrecette']]);

        return redirect()->route('menus.show', $menu)
            ->with('status', 'Recette ajoutée au menu.');
    }

    public function detachRecette(Menu $menu, Recette $recette): RedirectResponse
    {
        Gate::authorize('update', $menu);

        $menu->recettes()->detach($recette->idrecette);

        return redirect()->route('menus.show', $menu)
            ->with('status', 'Recette retirée du menu.');
    }
}
