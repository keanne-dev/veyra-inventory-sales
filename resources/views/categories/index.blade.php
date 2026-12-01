@php
    $canManage = auth()->user()?->can('create', App\Models\Category::class) ?? false;
@endphp

<x-app-layout>
    <x-slot name="title">Categories</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Categories</h1>
            <p class="mt-1 text-sm text-slate-500">
                Group products so the catalogue stays navigable as it grows.
            </p>
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- The list comes first in the DOM: it is what people read. --}}
        <section class="lg:col-span-2" aria-labelledby="category-list-heading">
            <h2 id="category-list-heading" class="sr-only">Your categories</h2>

            @if ($categories->isEmpty())
                <x-empty-state
                    icon="categories"
                    title="No categories yet"
                    description="Categories are optional, but they make a large catalogue much easier to filter."
                />
            @else
                <div class="card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption class="sr-only">Categories and how many products each contains</caption>

                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Category</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Products</th>
                                    <th scope="col" class="px-4 py-3">
                                        <span class="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($categories as $category)
                                    <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-900">{{ $category->name }}</p>
                                            @if ($category->description)
                                                <p class="mt-0.5 max-w-prose text-xs text-slate-500">
                                                    {{ $category->description }}
                                                </p>
                                            @endif
                                        </td>

                                        <td class="nums px-4 py-3 text-right text-slate-600">
                                            {{-- The count links through to the filtered product list. --}}
                                            <a
                                                href="{{ route('products.index', ['category' => $category->id]) }}"
                                                class="rounded underline-offset-4 hover:text-brand-700 hover:underline"
                                            >
                                                {{ $category->products_count }}<span class="sr-only"> {{ trans_choice('product|products', $category->products_count) }} in {{ $category->name }}</span>
                                            </a>
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            @can('delete', $category)
                                                <form
                                                    method="POST"
                                                    action="{{ route('categories.destroy', $category) }}"
                                                    data-confirm="Delete “{{ $category->name }}”? Its {{ $category->products_count }} {{ trans_choice('product|products', $category->products_count) }} will become uncategorised."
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
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>

        {{-- Staff can read categories but not create them, so hide the form. --}}
        @if ($canManage)
            <section aria-labelledby="new-category-heading">
                <div class="card p-5">
                    <h2 id="new-category-heading" class="text-base font-semibold text-slate-900">
                        New category
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Names are unique within your business.
                    </p>

                    <form method="POST" action="{{ route('categories.store') }}" class="mt-4 space-y-4">
                        @csrf

                        <div data-field>
                            <x-input-label for="name">Name</x-input-label>
                            <x-text-input
                                id="name"
                                name="name"
                                type="text"
                                class="mt-1.5"
                                :value="old('name')"
                                required
                                autocomplete="off"
                                placeholder="e.g. Beverages"
                                :aria-invalid="$errors->has('name') ? 'true' : 'false'"
                                :aria-describedby="$errors->has('name') ? 'name-error' : null"
                            />
                            <x-input-error id="name-error" :messages="$errors->get('name')" />
                        </div>

                        <div data-field>
                            <x-input-label for="description">
                                Description <span class="font-normal text-slate-500">(optional)</span>
                            </x-input-label>
                            <x-text-input
                                id="description"
                                name="description"
                                type="text"
                                class="mt-1.5"
                                :value="old('description')"
                                autocomplete="off"
                                placeholder="What belongs in this category…"
                                :aria-invalid="$errors->has('description') ? 'true' : 'false'"
                                :aria-describedby="$errors->has('description') ? 'description-error' : null"
                            />
                            <x-input-error id="description-error" :messages="$errors->get('description')" />
                        </div>

                        <x-button type="submit" data-submit-button class="w-full">
                            Create category
                        </x-button>
                    </form>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
