<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Models\Category;
use App\Services\CatalogService;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService)
    {
    }

    /**
     * Display the filtered and sorted product catalog.
     */
    public function index(CatalogFilterRequest $request): View
    {
        return view('marketplace.index', array_merge(
            $this->catalogService->browse($request),
            ['pageMode' => 'catalog']
        ));
    }

    /**
     * Display active listings within a specific category (slug takes precedence).
     */
    public function category(CatalogFilterRequest $request, Category $category): View
    {
        return view('marketplace.index', array_merge(
            $this->catalogService->browse($request, $category),
            ['pageMode' => 'category']
        ));
    }
}
