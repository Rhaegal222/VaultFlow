<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\Assets\AssetData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreAssetRequest;
use App\Http\Requests\Assets\UpdateAssetRequest;
use App\Models\Asset;
use App\Responses\ResultResponse;
use App\Services\AssetService;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function __construct(
        protected AssetService $assetService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/assets",
     *     tags={"Assets"},
     *     summary="List all assets",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="List of assets")
     * )
     */
    public function index(Request $request)
    {
        $assets = $this->assetService->getAll($request->user());

        return new ResultResponse($assets, 'Assets retrieved successfully');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/assets",
     *     tags={"Assets"},
     *     summary="Create new asset",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=201, description="Asset created")
     * )
     */
    public function store(StoreAssetRequest $request)
    {
        // Use manual mapping or fromRequest if configured, here using simple object creation
        $data = AssetData::from($request->validated());

        $asset = $this->assetService->create($request->user(), $data);

        return new ResultResponse($asset, 'Asset created successfully', 201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/assets/{id}",
     *     tags={"Assets"},
     *     summary="Get asset details",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Asset details")
     * )
     */
    public function show(Asset $asset)
    {
        $this->authorize('view', $asset);

        return new ResultResponse($asset, 'Asset retrieved successfully');
    }

    /**
     * @OA\Put(
     *     path="/api/v1/assets/{id}",
     *     tags={"Assets"},
     *     summary="Update asset",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Asset updated")
     * )
     */
    public function update(UpdateAssetRequest $request, Asset $asset)
    {
        $this->authorize('update', $asset);

        // Preserve field presence; the creation DTO contains defaults.
        $updatedAsset = $this->assetService->updatePartial($asset, $request->validated());

        return new ResultResponse($updatedAsset, 'Asset updated successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/assets/crypto/holdings",
     *     tags={"Assets"},
     *     summary="List crypto holdings with live EUR prices and gain/loss",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Crypto holdings with current value")
     * )
     */
    public function cryptoHoldings(Request $request)
    {
        $holdings = $this->assetService->getCryptoHoldings($request->user());

        return new ResultResponse($holdings, 'Crypto holdings retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/assets/crypto/search",
     *     tags={"Assets"},
     *     summary="Search CoinGecko coin ids/symbols/names for the crypto asset form's autocomplete",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="q", in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Matching coins")
     * )
     */
    public function searchCryptoCoins(Request $request)
    {
        $results = $this->assetService->searchCryptoCoins((string) $request->query('q', ''));

        return new ResultResponse($results, 'Coins retrieved successfully');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/assets/{id}",
     *     tags={"Assets"},
     *     summary="Delete asset",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Asset deleted")
     * )
     */
    public function destroy(Asset $asset)
    {
        $this->authorize('delete', $asset);

        $this->assetService->delete($asset);

        return new ResultResponse(null, 'Asset deleted successfully');
    }
}
