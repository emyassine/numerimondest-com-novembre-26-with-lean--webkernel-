@php
use App\Studio\Catalog\ProjectCatalog;
@endphp
@php $project = ProjectCatalog::find('the-best-recruit'); @endphp
@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
