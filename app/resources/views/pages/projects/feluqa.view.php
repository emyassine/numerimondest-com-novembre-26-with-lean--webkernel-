@php
use App\Studio\Catalog\ProjectCatalog;
@endphp
@php
    $project = ProjectCatalog::find('feluqa');
@endphp

@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
