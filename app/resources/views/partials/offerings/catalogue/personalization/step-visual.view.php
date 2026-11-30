@props([
    'image',
    'alt',
    'storageKey',
])

<x-studio::imagen :images="[$image]" :alt="$alt" :storage_key="$storageKey" />
