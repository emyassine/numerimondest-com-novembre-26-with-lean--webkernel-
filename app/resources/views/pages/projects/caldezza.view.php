@php
use App\Studio\Catalog\ProjectCatalog;
@endphp
@php
    $project = ProjectCatalog::find('caldezza');
@endphp

@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
