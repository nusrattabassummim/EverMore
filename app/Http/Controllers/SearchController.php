<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Services\CatalogService;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService)
    {
    }

    /**
     * Search active secondhand listings by keyword (q) with optional filters and sorting.
     */
    public function index(CatalogFilterRequest $request): View
    {
        return view('marketplace.index', array_merge(
            $this->catalogService->browse($request),
            ['pageMode' => 'search']
        ));
    }
}
