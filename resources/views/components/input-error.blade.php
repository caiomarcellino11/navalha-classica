@props(['name'])

@error($name)

    <p id="{{ $name }}-error"
       {{ $attributes->merge(['class' => 'form-error']) }}
       role="alert">

        {{ $message }}

    </p>

@enderror