<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\CatalogIndexRequest;
use App\Http\Requests\Admin\Catalog\StoreDocumentTypeRequest;
use App\Http\Requests\Admin\Catalog\UpdateDocumentTypeRequest;
use App\Models\DocumentType;
use App\Services\Catalog\DocumentTypeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DocumentTypeController extends Controller
{
    public function __construct(private readonly DocumentTypeService $documentTypes) {}

    public function index(CatalogIndexRequest $request): View
    {
        Gate::authorize('viewAny', DocumentType::class);

        return view('admin.document-types.index', [
            'documentTypes' => $this->documentTypes->paginate($request->filters()),
            'counts' => $this->documentTypes->countsByCategory(),
            'filters' => $request->filters(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', DocumentType::class);

        return view('admin.document-types.create', ['documentType' => new DocumentType(['is_active' => true, 'sort_order' => 0, 'category' => 'civil', 'default_service_type' => 'certified', 'icon' => 'fa-file-lines'])]);
    }

    public function store(StoreDocumentTypeRequest $request): RedirectResponse
    {
        $documentType = $this->documentTypes->create($request->documentTypeData(), $request->user('admin'));

        return to_route('admin.document-types.index')->with('status', "{$documentType->name} added.");
    }

    public function edit(DocumentType $documentType): View
    {
        Gate::authorize('update', $documentType);

        return view('admin.document-types.edit', ['documentType' => $documentType]);
    }

    public function update(UpdateDocumentTypeRequest $request, DocumentType $documentType): RedirectResponse
    {
        $this->documentTypes->update($documentType, $request->documentTypeData(), $request->user('admin'));

        return to_route('admin.document-types.index')->with('status', "{$documentType->name} saved.");
    }

    public function destroy(Request $request, DocumentType $documentType): RedirectResponse
    {
        Gate::authorize('delete', $documentType);
        $this->documentTypes->delete($documentType, $request->user('admin'));

        return to_route('admin.document-types.index')->with('status', "{$documentType->name} removed.");
    }
}
