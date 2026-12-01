@php
use Numerimondes\Offerings\Content\ProjectCatalog; $project = ProjectCatalog::find('the-best-recruit'); @endphp
@include('studio::pages.projects.inc.project-detail.inc', ['project' => $project])
