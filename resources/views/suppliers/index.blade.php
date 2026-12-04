<x-app-layout>
    <x-slot name="title">Suppliers</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Suppliers</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ trans_choice(':count supplier|:count suppliers', $total, ['count' => $total]) }} in your directory.
                </p>
            </div>

            @can('create', App\Models\Supplier::class)
                <x-button :href="route('suppliers.create')">
                    <x-icon name="plus" class="h-4 w-4" />
                    New supplier
                </x-button>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        {{-- Filters live in the URL so a filtered list can be linked and refreshed. --}}
        <form method="GET" action="{{ route('suppliers.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[14rem] flex-1">
                <x-input-label for="q">Search</x-input-label>
                <x-text-input
                    id="q"
                    name="q"
                    type="search"
                    class="mt-1.5"
                    :value="$filters['q']"
                    placeholder="Name, contact, email or phone…"
                    autocomplete="off"
                />
            </div>

            <div class="min-w-[11rem]">
                <x-input-label for="status">Status</x-input-label>
                <select
                    id="status"
                    name="status"
                    class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                >
                    <option value="">All suppliers</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                </select>
            </div>

            <x-button type="submit" variant="secondary">Filter</x-button>

            @if ($filters['q'] !== '' || $filters['status'] !== '')
                <a
                    href="{{ route('suppliers.index') }}"
                    class="rounded px-2 py-2 text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline"
                >
                    Clear
                </a>
            @endif
        </form>

        @if ($suppliers->isEmpty())
            <x-empty-state
                icon="suppliers"
                :title="$filters['q'] !== '' || $filters['status'] !== '' ? 'No suppliers match those filters' : 'No suppliers yet'"
                :description="$filters['q'] !== '' || $filters['status'] !== ''
                    ? 'Try a different search term, or clear the filters to see everyone.'
                    : 'Add the businesses you buy from so purchases and product costs have a source.'"
            >
                <x-slot name="action">
                    @if ($filters['q'] !== '' || $filters['status'] !== '')
                        <x-button :href="route('suppliers.index')" variant="secondary" size="sm">Clear filters</x-button>
                    @else
                        <x-button :href="route('suppliers.create')" size="sm">Add your first supplier</x-button>
                    @endif
                </x-slot>
            </x-empty-state>
        @else
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption class="sr-only">Suppliers in your directory</caption>

                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Supplier</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Contact</th>
                                <th scope="col" class="hidden whitespace-nowrap px-4 py-3 font-semibold xl:table-cell">Email</th>
                                <th scope="col" class="hidden whitespace-nowrap px-4 py-3 font-semibold xl:table-cell">Phone</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($suppliers as $supplier)
                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="min-w-44 px-4 py-3">
                                        <p class="font-medium text-slate-900">{{ $supplier->name }}</p>
                                        @if ($supplier->address)
                                            <p class="mt-0.5 max-w-prose text-xs text-slate-500">{{ $supplier->address }}</p>
                                        @endif
                                        {{-- Email and phone fold under the name below xl; the contact person keeps its own column. --}}
                                        @if ($supplier->email || $supplier->phone)
                                            <p class="mt-0.5 text-xs text-slate-500 xl:hidden">
                                                {{ collect([$supplier->email, $supplier->phone])->filter()->implode(' · ') }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $supplier->contact_name ?? '—' }}
                                    </td>

                                    <td class="hidden max-w-56 truncate px-4 py-3 text-slate-600 xl:table-cell">
                                        @if ($supplier->email)
                                            <a
                                                href="mailto:{{ $supplier->email }}"
                                                class="rounded underline-offset-4 hover:text-brand-700 hover:underline"
                                            >
                                                {{ $supplier->email }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td class="nums hidden whitespace-nowrap px-4 py-3 text-slate-600 xl:table-cell">
                                        @if ($supplier->phone)
                                            <a
                                                href="tel:{{ preg_replace('/[^0-9+]/', '', $supplier->phone) }}"
                                                class="rounded underline-offset-4 hover:text-brand-700 hover:underline"
                                            >
                                                {{ $supplier->phone }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($supplier->is_active)
                                            <x-badge variant="success">Active</x-badge>
                                        @else
                                            <x-badge variant="neutral">Inactive</x-badge>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('suppliers.edit', $supplier) }}"
                                                class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-brand-700 transition-colors duration-150 hover:bg-brand-50"
                                            >
                                                Edit
                                            </a>

                                            @can('delete', $supplier)
                                                <form
                                                    method="POST"
                                                    action="{{ route('suppliers.destroy', $supplier) }}"
                                                    data-confirm="Remove “{{ $supplier->name }}” from your suppliers?"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-rose-600 transition-colors duration-150 hover:bg-rose-50"
                                                    >
                                                        Delete
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-1">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
