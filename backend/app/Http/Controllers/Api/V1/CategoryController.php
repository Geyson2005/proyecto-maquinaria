<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\ListCategoriesRequest;
use App\Http\Requests\Categories\SaveCategoryRequest;
use App\Http\Requests\Categories\SetCategoryStatusRequest;
use App\Http\Resources\CategoryResource;
use App\Models\EquipmentCategory;
use App\Services\Categories\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(ListCategoriesRequest $request): AnonymousResourceCollection
    {
        $search = $request->searchTerm();

        $categories = EquipmentCategory::query()
            ->withCount('equipment')
            ->when($search !== null, fn ($query) => $query->where('name', 'ilike', $search))
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderByRaw('lower(name) asc')
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    public function show(EquipmentCategory $category): CategoryResource
    {
        Gate::authorize('view', $category);

        return new CategoryResource($category);
    }

    public function store(SaveCategoryRequest $request): JsonResponse
    {
        $category = $this->categories->create($request->validated(), $request->user());

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function update(SaveCategoryRequest $request, EquipmentCategory $category): CategoryResource
    {
        return new CategoryResource($this->categories->update($category, $request->validated(), $request->user()));
    }

    public function status(SetCategoryStatusRequest $request, EquipmentCategory $category): CategoryResource
    {
        $active = $request->boolean('is_active');

        return new CategoryResource($this->categories->setActive($category, $active, $request->user()));
    }

    public function destroy(Request $request, EquipmentCategory $category): Response
    {
        Gate::authorize('delete', $category);

        $this->categories->delete($category, $request->user());

        return response()->noContent();
    }
}