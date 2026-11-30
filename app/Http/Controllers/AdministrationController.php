<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdministrationController extends Controller
{
    public function index(): View
    {
        return view('admin.index', [
            'utilisateurs' => User::all(),
        ]);
    }

    public function destroy(Request $request, User $utilisateur): RedirectResponse
    {
        if ($request->user()->idUtilisateurs === $utilisateur->idUtilisateurs) {
            return redirect()->route('admin.index')
                ->with('error', __('interface.cannot_delete_own_account'));
        }

        $idUtilisateur = $utilisateur->idUtilisateurs;

        DB::transaction(function () use ($idUtilisateur, $utilisateur): void {
            $idRecettes = DB::table('Recettes')
                ->select('idrecette')
                ->where('idutilisateur', $idUtilisateur);

            DB::table('Avis')
                ->where('idutilisateur', $idUtilisateur)
                ->orWhereIn('idrecette', $idRecettes)
                ->delete();

            DB::table('Favoris')
                ->where('idutilisateur', $idUtilisateur)
                ->orWhereIn('idrecette', DB::table('Recettes')
                    ->select('idrecette')
                    ->where('idutilisateur', $idUtilisateur))
                ->delete();

            DB::table('Menu_Recettes')
                ->whereIn('idmenu', DB::table('Menus')
                    ->select('idmenu')
                    ->where('idutilisateur', $idUtilisateur))
                ->orWhereIn('idrecette', DB::table('Recettes')
                    ->select('idrecette')
                    ->where('idutilisateur', $idUtilisateur))
                ->delete();

            DB::table('Menus')
                ->where('idutilisateur', $idUtilisateur)
                ->delete();

            DB::table('Recettes')
                ->where('idutilisateur', $idUtilisateur)
                ->delete();

            $utilisateur->delete();
        });

        return redirect()->route('admin.index')
            ->with('status', __('interface.user_deleted'));
    }
}
