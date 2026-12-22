<?php
declare(strict_types=1);

use App\Controllers\BillingController;
use App\Controllers\BriefController;
use App\Controllers\ConceptController;
use App\Controllers\EditorController;
use App\Controllers\ExportController;

/**
 * JSON / AJAX endpoints. Responses use the envelope
 * {data: ...} or {error: {code, message, errors?}} with matching HTTP status.
 */
return function (App\Core\Router $r): void {
    $r->post('/api/generate', [BriefController::class, 'apiGenerate']);
    $r->get('/api/concepts/{projectId}', [ConceptController::class, 'apiList']);
    $r->post('/api/concepts/{projectId}/{id}/select', [ConceptController::class, 'apiSelect']);
    $r->get('/api/concepts/{id}/svg', [ConceptController::class, 'apiSvg']);
    $r->get('/api/editor/{projectId}/state', [EditorController::class, 'apiState']);
    $r->post('/api/editor/{projectId}/state', [EditorController::class, 'apiSave']);
    $r->post('/api/export/prepare', [ExportController::class, 'apiPrepare']);
    $r->post('/api/export/png', [ExportController::class, 'apiPng']);
    $r->post('/webhooks/payments', [BillingController::class, 'webhook'], ['csrf' => false]);
};
