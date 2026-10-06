{{-- فاز ۶ — رندر بازگشتی یک سطح از درخت دسته‌بندی --}}
<ul class="{{ $depth > 0 ? 'pr-6 border-r border-gray-100' : '' }} divide-y divide-gray-50">
    @foreach ($nodes as $node)
        <li class="py-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    @if ($node->image)
                        <img src="{{ $node->image }}" alt="" class="w-6 h-6 rounded object-cover border border-gray-200">
                    @endif
                    <span class="text-sm font-medium text-gray-800">{{ $node->name }}</span>
                    @if ($node->is_featured)
                        <span class="inline-block bg-amber-50 text-amber-700 text-xs font-medium px-2 py-0.5 rounded-full">ویژه</span>
                    @endif
                    <span class="text-xs text-gray-400">#{{ $node->id }}</span>
                </div>

                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('admin.aggregator.categories.move', $node) }}">
                        @csrf
                        <input type="hidden" name="direction" value="up">
                        <button type="submit" class="text-gray-400 hover:text-gray-700 text-xs px-1" title="بالا">▲</button>
                    </form>
                    <form method="POST" action="{{ route('admin.aggregator.categories.move', $node) }}">
                        @csrf
                        <input type="hidden" name="direction" value="down">
                        <button type="submit" class="text-gray-400 hover:text-gray-700 text-xs px-1" title="پایین">▼</button>
                    </form>
                    <a href="{{ route('admin.aggregator.categories.edit', $node) }}"
                       class="text-blue-600 hover:text-blue-800 text-xs font-medium">ویرایش</a>
                    <form method="POST" action="{{ route('admin.aggregator.categories.destroy', $node) }}"
                          id="del-cat-{{ $node->id }}"
                          onsubmit="return confirm('دسته‌بندی «{{ $node->name }}» حذف شود؟ (زیردسته‌ها به سطح والد آن منتقل نمی‌شوند و ریشه می‌شوند)')">
                        @csrf @method('DELETE')
                    </form>
                    <button type="submit" form="del-cat-{{ $node->id }}" class="text-red-500 hover:text-red-700 text-xs">حذف</button>
                </div>
            </div>

            @if ($node->childrenRecursive->isNotEmpty())
                @include('aggregator::admin.categories._tree-node', ['nodes' => $node->childrenRecursive, 'depth' => $depth + 1])
            @endif
        </li>
    @endforeach
</ul>
