<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

class UpdateFaqCategoryRequest extends StoreFaqCategoryRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('faqCategory'));
    }
}
