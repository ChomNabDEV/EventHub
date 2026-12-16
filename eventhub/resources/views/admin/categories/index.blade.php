@extends('admin.layouts.app')

@section('title', __('messages.categories'))
@section('breadcrumb', __('messages.categories'))

@section('content')
    <div class="page-heading"><span class="eyebrow">EVENT ORGANIZATION</span><h1>{{ __('messages.categories') }}</h1><p>Organize public events into clear topics so visitors can discover what interests them.</p></div>

    <div class="category-admin-grid">
        <section class="panel form-panel">
            <div class="panel-heading"><div><h2>Create a category</h2><p>Examples: Workshop, Technology, Business, Community.</p></div></div>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="category-create-form">
                @csrf
                <div class="field-group"><label for="name">Category name</label><input id="name" name="name" maxlength="100" required placeholder="e.g. Technology"></div>
                <div class="field-group"><label for="description">Description</label><textarea id="description" name="description" rows="3" maxlength="500" placeholder="Brief description for organizers"></textarea></div>
                <div class="field-group"><label for="color">Label color</label><input id="color" name="color" type="color" value="#19b99b" required></div>
                <label class="checkbox-line"><input type="checkbox" name="is_active" value="1" checked> Show this category on the public website</label>
                <button class="button button-primary" type="submit">＋ Create category</button>
            </form>
        </section>

        <section class="panel category-list-panel">
            <div class="panel-heading"><div><h2>Existing categories</h2><p>{{ $categories->total() }} categories configured.</p></div></div>
            <div class="category-admin-list">
                @forelse($categories as $category)
                    <article class="category-admin-item">
                        <span class="category-color-dot" style="--category-color: {{ $category->color }}"></span>
                        <div class="category-admin-copy"><strong>{{ $category->name }}</strong><span>{{ $category->events_count }} events · {{ $category->is_active ? 'Visible publicly' : 'Hidden publicly' }}</span></div>
                        <details class="category-edit-details"><summary>Edit</summary>
                            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="category-edit-form">
                                @csrf @method('PUT')
                                <label>Name<input name="name" value="{{ $category->name }}" maxlength="100" required></label>
                                <label>Description<textarea name="description" rows="2" maxlength="500">{{ $category->description }}</textarea></label>
                                <label>Color<input type="color" name="color" value="{{ $category->color }}" required></label>
                                <label class="checkbox-line"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Publicly visible</label>
                                <button class="button button-primary button-small" type="submit">Save</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete this category? Events using it will remain but become uncategorized.">@csrf @method('DELETE')<button class="category-delete-button" type="submit" aria-label="Delete {{ $category->name }}">×</button></form>
                    </article>
                @empty
                    <div class="empty-state"><div class="empty-icon">◇</div><strong>No categories yet</strong><p>Create your first category to make public event discovery easier.</p></div>
                @endforelse
            </div>
            @if($categories->hasPages())<div class="pagination-wrap">{{ $categories->links() }}</div>@endif
        </section>
    </div>
@endsection
