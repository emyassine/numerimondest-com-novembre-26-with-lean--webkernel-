<?php
use App\Studio\Catalog\ProjectCatalog;
?>
@php
    $project = ProjectCatalog::find('feluqa');
@endphp

<x-studio::project-detail
    :project="$project"
></x-studio::project-detail>
