<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

class UpdateDocumentTypeRequest extends StoreDocumentTypeRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('document_type'));
    }
}
