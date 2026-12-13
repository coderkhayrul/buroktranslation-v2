<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

class UpdateLanguageRequest extends StoreLanguageRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('language'));
    }
}
