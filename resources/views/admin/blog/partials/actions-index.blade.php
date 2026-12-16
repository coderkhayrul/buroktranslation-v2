@can('viewAny', App\Models\BlogCategory::class)
<a href="{{ route('admin.blog-categories.index') }}" class="btn btn-ghost-ad"><i class="fa-solid fa-folder"></i><span>Categories</span></a>
@endcan
@can('create', App\Models\BlogPost::class)
<a href="{{ route('admin.blog.create') }}" class="btn btn-brand"><i class="fa-solid fa-plus"></i><span>New post</span></a>
@endcan
