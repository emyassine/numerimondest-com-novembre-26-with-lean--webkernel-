@php
use App\Studio\Catalog\ProjectCatalog;
@endphp
@php
    $project = ProjectCatalog::find('virtual-assistant-asia');
@endphp

@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
