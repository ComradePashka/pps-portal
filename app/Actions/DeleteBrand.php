<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\MediaAsset;
use App\Services\WebImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a Brand with its content, customers, orders and donations. Original
 * images stay with whoever manages them.
 */
class DeleteBrand
{
    public function __construct(private readonly DeleteOAuthClient $deleteClient, private readonly WebImages $images) {}

    public function handle(Brand $brand): void
    {
        $assetIds = DB::transaction(function () use ($brand): array {
            $brand = Brand::query()->lockForUpdate()->findOrFail($brand->id);

            $waiting = $brand->orders()->where(fn (Builder $orders) => $orders
                ->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped])
                ->orWhereRelation('payments', 'status', PaymentStatus::Review))->count()
                + $brand->donations()->whereRelation('payment', 'status', PaymentStatus::Review)->count();

            if ($waiting > 0) {
                throw ValidationException::withMessages(['delete' => 'Customers are still waiting for paid orders or payments. Finish or refund them first.']);
            }

            $assetIds = $brand->media()->pluck('media_asset_id')->all();
            $clients = [...$brand->domains()->pluck('oidc_client_id'), ...$brand->apps()->pluck('id')];

            $brand->orders()->delete();
            $brand->donations()->delete();
            $brand->delete();

            foreach ($clients as $client) {
                $this->deleteClient->handle($client);
            }

            return $assetIds;
        });

        // Files go last, because a failed transaction cannot bring them back.
        Storage::disk(config('portal.media.public_disk'))->deleteDirectory("brands/{$brand->id}");
        Storage::disk(SubmitForm::DISK)->deleteDirectory("inquiries/{$brand->id}");

        MediaAsset::query()->whereIn('id', array_diff($assetIds, BrandMedia::query()->published()->whereIn('media_asset_id', $assetIds)->pluck('media_asset_id')->all()))
            ->each(fn (MediaAsset $asset) => $this->images->delete($asset));
    }
}
