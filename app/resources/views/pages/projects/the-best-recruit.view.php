<?php
use App\Studio\Catalog\ProjectCatalog;
?>
@php $project = ProjectCatalog::find('the-best-recruit'); @endphp
<x-studio::project-detail :project="$project" />
