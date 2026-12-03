<?php declare(strict_types=1);

use App\Studio\Http\MarketFitController;
use App\Studio\Http\PartnerOfferingController;
use App\Studio\Http\ServiceInquiryController;
use App\Studio\Http\ShortlistController;
use Webkernel\Route\Route;

$api_version = (int) 1;

// Keep the former privacy URL working while the canonical document lives under /legal.
Route::permanent_redirect('/privacy', '/legal/privacy');

/*------------------------------------------*
// Service Inquiry, Shortlist & Recommendations
/*------------------------------------------*/
Route::post('/service-inquiry/select', [ServiceInquiryController::class, 'select']);
Route::post('/service-inquiry/project/remove', [ServiceInquiryController::class, 'removeProject']);
Route::post('/service-inquiry', [ServiceInquiryController::class, 'submit']);
Route::post('/shortlist/toggle', [ShortlistController::class, 'toggle']);
Route::post('/services/recommendations', [MarketFitController::class, 'record']);

/*------------------------------------------*
// Partner Offerings API
/*------------------------------------------*/
Route::get("/api/v{$api_version}/offerings", [PartnerOfferingController::class, 'index']);
Route::get("/api/v{$api_version}/offerings/{id}", [PartnerOfferingController::class, 'show']);
Route::post("/api/v{$api_version}/quotes", [PartnerOfferingController::class, 'quote']);
