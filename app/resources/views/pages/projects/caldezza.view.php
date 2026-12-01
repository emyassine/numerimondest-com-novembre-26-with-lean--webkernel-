@php
use App\Studio\Catalog\ProjectCatalog;
    $project = ProjectCatalog::find('caldezza');
@endphp

@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
