@php
use Numerimondes\Offerings\Content\ProjectCatalog;
    $project = ProjectCatalog::find('caldezza');
@endphp

@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
