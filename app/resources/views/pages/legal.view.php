@php($catalogue = config('legal-documents.catalogues.legal', []))

<x-studio::page.legal-pages
    :title="$catalogue['title']"
    :description="$catalogue['description']"
    :heading="$catalogue['heading']"
    :summary="$catalogue['summary']"
    :groups="$catalogue['groups']"
/>
