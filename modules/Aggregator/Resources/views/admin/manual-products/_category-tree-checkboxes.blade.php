{{-- فاز ۶ — چک‌باکس تو‌در‌تو برای درخت دسته‌بندی؛ بازگشتی روی $categories --}}
<ul class="space-y-1 {{ $depth > 0 ? 'pr-5 border-r border-gray-100' : '' }}">
    @foreach ($categories as $category)
        <li>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="category_ids[]" value="{{ $category->id }}"
                       class="rounded border-gray-300"
                       @checked(in_array($category->id, old('category_ids', $selectedCategoryIds ?? []), true))>
                {{ $category->name }}
            </label>

            @if ($category->childrenRecursive->isNotEmpty())
                @include('aggregator::admin.manual-products._category-tree-checkboxes', [
                    'categories' => $category->childrenRecursive,
                    'selectedCategoryIds' => $selectedCategoryIds ?? [],
                    'depth' => $depth + 1,
                ])
            @endif
        </li>
    @endforeach
</ul>
