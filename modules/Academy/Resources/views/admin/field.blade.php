@php
    $fieldId = $bag.'-'.$name;
    $fieldValue = $errors->getBag($bag)->isNotEmpty() ? old($name, $value) : $value;
    $fieldValue = is_scalar($fieldValue) || $fieldValue === null ? $fieldValue : $value;
    $controlClass = ($instructorMode ?? false) ? 'form-control' : 'w-full min-w-0 max-w-2xl rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500';
@endphp
<div>
    <div class="{{ ($instructorMode ?? false) ? 'row mb-3 align-items-center' : 'grid grid-cols-3 items-center gap-3' }}">
        <label for="{{ $fieldId }}" class="{{ ($instructorMode ?? false) ? 'col-4 col-form-label' : 'text-sm text-gray-700' }}">{{ $label }}</label>
        <div class="{{ ($instructorMode ?? false) ? 'col-8' : 'col-span-2 min-w-0' }}">
            @if(isset($options))
                <select id="{{ $fieldId }}" name="{{ $name }}" class="{{ $controlClass }}">
                    @foreach($options as $option => $text)
                        <option value="{{ $option }}" @selected((string) $fieldValue === (string) $option)>{{ $text }}</option>
                    @endforeach
                </select>
            @elseif(($type ?? 'text') === 'textarea')
                <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="{{ $rows ?? 4 }}" class="{{ $controlClass }}">{{ $fieldValue }}</textarea>
            @else
                <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ $fieldValue }}"
                       @if($required ?? false) required @endif @if(isset($min)) min="{{ $min }}" @endif
                       @if(isset($dir)) dir="{{ $dir }}" @endif class="{{ $controlClass }}">
            @endif
            @error($name, $bag)
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>
