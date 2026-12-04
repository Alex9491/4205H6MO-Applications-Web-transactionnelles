<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EnregistrerRecetteApiRequest;
use App\Http\Resources\RecetteResource;
use App\Models\Recette;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RecetteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $recettes = Recette::query()
            ->with([
                'user:idUtilisateurs,nom',
                'categorie:idcategorie,nom',
            ])
            ->orderBy('nom')
            ->paginate(10);

        return RecetteResource::collection($recettes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EnregistrerRecetteApiRequest $request)
    {
        $nouvelId = (Recette::query()->max('idrecette') ?? 0) + 1;
        $data = $request->safe()->except('image');
        $path = $request->file('image')?->store('recettes', config('filesystems.uploads'));

        try {
            $recette = $request->user()->recettes()->create([
                ...$data,
                'idrecette' => $nouvelId,
                'image_path' => $path,
            ]);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk(config('filesystems.uploads'))->delete($path);
            }

            throw $exception;
        }

        return (new RecetteResource(
            $recette->load([
                'user:idUtilisateurs,nom',
                'categorie:idcategorie,nom',
            ])
        ))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Recette $recette)
    {
        $recette->load([
            'user:idUtilisateurs,nom',
            'categorie:idcategorie,nom',
        ]);

        return new RecetteResource($recette);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EnregistrerRecetteApiRequest $request, Recette $recette): RecetteResource
    {
        $data = $request->safe()->except('image');
        $newPath = $request->file('image')?->store('recettes', config('filesystems.uploads'));
        $oldPath = $recette->image_path;

        if ($newPath) {
            $data['image_path'] = $newPath;
        }

        try {
            $recette->update($data);
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk(config('filesystems.uploads'))->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath && $oldPath) {
            Storage::disk(config('filesystems.uploads'))->delete($oldPath);
        }

        return new RecetteResource(
            $recette->load([
                'user:idUtilisateurs,nom',
                'categorie:idcategorie,nom',
            ])
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Recette $recette)
    {
        Gate::authorize('delete', $recette);

        $oldPath = $recette->image_path;

        DB::transaction(function () use ($recette) {
            $recette->avis()->delete();
            $recette->delete();
        });

        if ($oldPath) {
            Storage::disk(config('filesystems.uploads'))->delete($oldPath);
        }

        return response()->json(['message' => 'Recette supprimée.']);
    }
}
