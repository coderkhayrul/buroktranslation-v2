@can('create', App\Models\CmsPage::class)
<a href="{{ route('admin.pages.create', ['type' => $type->value]) }}" class="btn btn-brand"><i class="fa-solid fa-plus"></i><span>Add {{ Str::lower($type->label()) }}</span></a>
@endcan
