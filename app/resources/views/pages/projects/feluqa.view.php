@php
use Numerimondes\Offerings\Content\ProjectCatalog;
    $project = ProjectCatalog::find('feluqa');
@endphp

@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
