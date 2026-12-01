@php
use Numerimondes\Offerings\Content\ProjectCatalog;
    $project = ProjectCatalog::find('virtual-assistant-asia');
@endphp

@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
