@extends('layouts.app')
@section('title', 'Library – Books')
@section('content')
<x-page-header title="Library Catalogue" icon="book">
    @if (can_access(['library.issue', 'library.manage']))<a href="{{ route('library.issues') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left-right me-1"></i>Issue / Return</a>@endif
    @if (can_access('library.manage'))<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bookModal" data-book="{}"><i class="bi bi-plus-lg me-1"></i>Add Book</button>@endif
</x-page-header>
<div class="row g-3 mb-3">
    <div class="col-md-3"><x-stat label="Titles" :value="$stats['titles']" icon="journals" color="navy" /></div>
    <div class="col-md-3"><x-stat label="Copies" :value="$stats['copies']" icon="stack" color="teal" /></div>
    <div class="col-md-3"><x-stat label="Issued" :value="$stats['issued']" icon="box-arrow-right" color="amber" /></div>
    <div class="col-md-3"><x-stat label="Overdue" :value="$stats['overdue']" icon="alarm" color="red" :href="route('library.issues', ['overdue' => 1])" /></div>
</div>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Title, author, accession no, ISBN"></div>
    <div class="col-md-3"><label class="form-label">Category</label><select name="book_category_id" class="form-select" data-autosubmit><option value="">All</option>@foreach ($categories as $id => $n)<option value="{{ $id }}" @selected(request('book_category_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <div class="col-md-2"><div class="form-check mt-4"><input type="checkbox" name="available" value="1" class="form-check-input" id="avail" @checked(request('available')) data-autosubmit><label for="avail" class="form-check-label">Available only</label></div></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Search</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Acc. No</th><th>Title</th><th>Author</th><th>Category</th><th>Rack</th><th>Available</th><th></th></tr></thead>
    <tbody>@forelse ($books as $b)
        <tr><td>{{ $b->accession_no }}</td><td class="fw-semibold">{{ $b->title }}<div class="small text-muted">{{ $b->publisher }} {{ $b->edition ? '· '.$b->edition : '' }} {{ $b->isbn ? '· ISBN '.$b->isbn : '' }}</div></td>
            <td>{{ $b->author }}</td><td>{{ $b->category?->name }}</td><td>{{ $b->rack_no }}</td>
            <td><span class="badge {{ $b->available_quantity > 0 ? 'bg-success' : 'bg-danger' }}">{{ $b->available_quantity }} / {{ $b->quantity }}</span></td>
            <td class="table-actions">@if (can_access('library.manage'))
                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#bookModal" data-book="{{ json_encode($b->only(['id', 'book_category_id', 'accession_no', 'title', 'author', 'publisher', 'isbn', 'edition', 'rack_no', 'quantity', 'price'])) }}"><i class="bi bi-pencil"></i></button>
                <x-delete-button :action="route('library.books.destroy', $b)" />@endif</td></tr>
    @empty <x-empty colspan="7" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $books->links() }}</div></div>

@if (can_access('library.manage'))
<div class="modal fade" id="bookModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="POST" action="{{ route('library.books.store') }}" class="modal-content" id="bookForm" data-store="{{ route('library.books.store') }}" data-update="{{ url('library/books') }}">@csrf
    <input type="hidden" name="_method" value="POST" id="bookMethod">
    <div class="modal-header"><h5 class="modal-title">Book</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        @if ($categories->isEmpty())<div class="alert alert-warning">Create book categories first under <a href="{{ route('masters.index', 'book-categories') }}">Masters › Book Categories</a>.</div>@endif
        <div class="row g-3">
        <x-input name="accession_no" label="Accession No" required col="col-md-4" />
        <x-input name="title" label="Title" required col="col-md-8" />
        <x-input name="author" label="Author" col="col-md-6" />
        <x-input name="publisher" label="Publisher" col="col-md-6" />
        <x-select name="book_category_id" label="Category" :options="$categories" required col="col-md-4" />
        <x-input name="isbn" label="ISBN" col="col-md-4" />
        <x-input name="edition" label="Edition" col="col-md-4" />
        <x-input name="rack_no" label="Rack No" col="col-md-4" />
        <x-input name="quantity" label="Copies" type="number" min="1" value="1" required col="col-md-4" />
        <x-input name="price" label="Price (₹)" type="number" step="0.01" col="col-md-4" />
    </div></div>
    <div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div>
@push('scripts')
<script>
document.getElementById('bookModal').addEventListener('show.bs.modal', e => {
    const b = JSON.parse(e.relatedTarget?.dataset.book || '{}'), f = document.getElementById('bookForm');
    f.action = b.id ? f.dataset.update + '/' + b.id : f.dataset.store;
    document.getElementById('bookMethod').value = b.id ? 'PUT' : 'POST';
    ['accession_no', 'title', 'author', 'publisher', 'book_category_id', 'isbn', 'edition', 'rack_no', 'quantity', 'price'].forEach(k => {
        const el = f.elements[k]; if (el) el.value = b[k] ?? (k === 'quantity' ? 1 : '');
    });
});
</script>
@endpush
@endif
@endsection
