@php($types = config('attachments.extensions'))

<div class="dropzone attachment-drop" data-dropzone
     @isset($uploadUrl) data-url="{{ $uploadUrl }}" @endisset
     data-types=".{{ implode(',.', $types) }}"
     data-max-mb="{{ config('attachments.max_kb') / 1024 }}">
    <div class="dz-message">
        <button type="button" class="dz-button">Drag files here or click to browse</button>
    </div>
</div>
<small class="text-muted">
    Allowed: {{ strtoupper(implode(', ', $types)) }}.
    Maximum size per file: {{ config('attachments.max_kb') / 1024 }} MB.
</small>
<div class="error" data-attachment-error role="alert"></div>
