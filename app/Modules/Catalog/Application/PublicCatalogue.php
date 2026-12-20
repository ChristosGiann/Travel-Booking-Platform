<?php

namespace App\Modules\Catalog\Application;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PublicCatalogue
{
    /** @return LengthAwarePaginator<int, Property> */
    public function page(int $page): LengthAwarePaginator
    {
        return $this->visible()->with('coverImage')->orderBy('name')->orderBy('id')->paginate(12, page: $page);
    }

    public function detail(string $slug): Property
    {
        $property = $this->visible()->where('slug', $slug)->with([
            'images',
            'amenities',
            'roomTypes' => fn ($rooms) => $rooms->where('status', CatalogStatus::Active)->orderBy('name')->orderBy('id')->with('amenities'),
        ])->first();

        abort_if($property === null, 404, 'Property not found.');

        return $property;
    }

    /** @return Builder<Property> */
    private function visible(): Builder
    {
        return Property::query()->where('status', CatalogStatus::Active);
    }
}
