<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Offer;
use App\Modules\Supplier\Models\Supplier;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class OfferPublication
{
    /** @return Builder<Offer> */
    public function eligible(CarbonInterface $at): Builder
    {
        return $this->publishable($at)
            ->where('status', 'published')
            ->where('expires_at', '>', $at);
    }

    /** @return Builder<Offer> */
    public function publishable(CarbonInterface $at): Builder
    {
        return Offer::query()
            ->whereRaw("btrim(title) <> ''")
            ->whereHas('supplier', fn (Builder $supplier) => $this->authorizedSupplier($supplier, $at))
            ->whereHas('category', fn (Builder $category) => $category->where('active', true))
            ->whereHas('images', fn (Builder $image) => $image->where('authorized_at', '<=', $at));
    }

    public function supplierIsAuthorized(Supplier $supplier, CarbonInterface $at): bool
    {
        return $this->authorizedSuppliers($at)->whereKey($supplier->getKey())->exists();
    }

    /** @return Builder<Supplier> */
    public function authorizedSuppliers(CarbonInterface $at): Builder
    {
        return $this->authorizedSupplier(Supplier::query(), $at);
    }

    /**
     * @param  Builder<Supplier>  $supplier
     * @return Builder<Supplier>
     */
    private function authorizedSupplier(Builder $supplier, CarbonInterface $at): Builder
    {
        return $supplier->where('status', 'active')
            ->where('authorization_status', 'authorized')
            ->where('authorized_at', '<=', $at)
            ->where(fn (Builder $validity) => $validity->whereNull('authorization_expires_at')->orWhere('authorization_expires_at', '>', $at));
    }
}
