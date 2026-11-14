{{-- نویسنده‌ی نوشته (۲۰۲۶-۱۱-۱۴) — فقط مدیر/ویرایشگر می‌بیند و تغییر می‌دهد؛ $authors خالی ⇒ چیزی نمایش داده نمی‌شود.
     ورودی: $authors (Collection<User>)، $selectedAuthor (?int). کنترلر: Admin\PostController::authorOptions() --}}
@if($authors->isNotEmpty())
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">نویسنده</h3>
        <select name="user_id"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            @foreach($authors as $author)
                <option value="{{ $author->id }}" {{ (int) old('user_id', $selectedAuthor) === $author->id ? 'selected' : '' }}>
                    {{ $author->display_name ?? $author->name }}
                </option>
            @endforeach
        </select>
        @error('user_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
@endif
