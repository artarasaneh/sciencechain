<a href="{{ route('shop.show', $product->slug) }}"
   class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 flex flex-col overflow-hidden">

    {{-- تصویر --}}
    <div class="relative aspect-square overflow-hidden bg-gray-50">
        @if($product->mainImage)
        <img src="{{ asset('storage/' . $product->mainImage->image_path) }}"
             alt="{{ $product->title }}"
             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        @else
        <div class="w-full h-full flex items-center justify-center">
            <svg class="w-12 h-12 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </div>
        @endif

        {{-- بج تخفیف --}}
        @if($product->compare_price && $product->compare_price > $product->price)
        @php $discount = round((1 - $product->price / $product->compare_price) * 100) @endphp
        <span class="absolute top-2 right-2 bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">
            {{ $discount }}٪
        </span>
        @endif

        {{-- بج ویژه --}}
        @if($product->is_featured)
        <span class="absolute top-2 left-2 bg-yellow-400 text-yellow-900 text-xs font-bold px-2 py-0.5 rounded-full">
            ویژه
        </span>
        @endif
    </div>

    {{-- اطلاعات --}}
    <div class="p-3 flex flex-col flex-1">
        <h3 class="text-sm font-medium text-gray-800 line-clamp-2 leading-snug mb-2 flex-1">
            {{ $product->title }}
        </h3>

        {{-- قیمت --}}
        <div class="mt-auto">
            @if($product->compare_price && $product->compare_price > $product->price)
            <p class="text-xs text-gray-400 line-through">{{ \App\Support\Price::number($product->compare_price) }}</p>
            @endif
            <p class="text-blue-700 font-bold text-sm">
                {{ \App\Support\Price::number($product->price) }} <span class="font-normal text-xs text-gray-500">تومان</span>
            </p>
        </div>

        {{-- موجودی --}}
        @if($product->manage_stock && $product->stock <= 0)
        <span class="mt-2 text-xs text-red-500">ناموجود</span>
        @endif
    </div>
</a>
