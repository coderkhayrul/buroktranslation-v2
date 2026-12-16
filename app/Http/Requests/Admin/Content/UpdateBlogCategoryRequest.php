<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

class UpdateBlogCategoryRequest extends StoreBlogCategoryRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('category'));
    }
}
