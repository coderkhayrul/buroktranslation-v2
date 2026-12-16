@can('viewAny', App\Models\FaqCategory::class)
<a href="{{ route('admin.faq-categories.index') }}" class="btn btn-ghost-ad"><i class="fa-solid fa-folder"></i><span>Categories</span></a>
@endcan
@can('create', App\Models\Faq::class)
<a href="{{ route('admin.faqs.create') }}" class="btn btn-brand"><i class="fa-solid fa-plus"></i><span>Add question</span></a>
@endcan
