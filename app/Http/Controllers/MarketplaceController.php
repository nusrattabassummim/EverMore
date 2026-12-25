<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Services\CatalogService;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService)
    {
    }

    /**
     * Display the public EverMore marketplace homepage (/).
     */
    public function index(CatalogFilterRequest $request): View
    {
        return view('marketplace.index', array_merge(
            $this->catalogService->browse($request),
            ['pageMode' => 'home']
        ));
    }
}
