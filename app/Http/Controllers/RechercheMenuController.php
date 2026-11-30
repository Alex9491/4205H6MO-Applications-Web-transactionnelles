<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RechercheMenuController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $menus = Menu::query()
            ->where('nom', 'like', '%'.$data['q'].'%')
            ->orderBy('nom')
            ->limit(8)
            ->get(['idmenu', 'nom']);

        return response()->json([
            'data' => $menus->map(fn (Menu $menu) => [
                'id' => $menu->idmenu,
                'label' => $menu->nom,
                'url' => route('menus.show', $menu),
            ]),
        ]);
    }
}
