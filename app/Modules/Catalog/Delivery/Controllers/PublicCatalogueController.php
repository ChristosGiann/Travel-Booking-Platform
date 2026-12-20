<?php

namespace App\Modules\Catalog\Delivery\Controllers;

use App\Modules\Catalog\Application\PublicCatalogue;
use App\Modules\Catalog\Delivery\Resources\PublicPropertyResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicCatalogueController
{
    public function index(Request $request, PublicCatalogue $catalogue): AnonymousResourceCollection
    {
        $validated = $request->validate(['page' => ['sometimes', 'required', 'integer', 'min:1', 'max:2147483647']]);

        return PublicPropertyResource::collection($catalogue->page((int) ($validated['page'] ?? 1)));
    }

    public function show(string $slug, PublicCatalogue $catalogue): PublicPropertyResource
    {
        return PublicPropertyResource::make($catalogue->detail($slug));
    }
}
