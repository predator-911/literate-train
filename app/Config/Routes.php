<?php

namespace Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'LeadsController::index');
$routes->get('/leads', 'LeadsController::list');
$routes->put('/leads/(:num)', 'LeadsController::update/$1');
$routes->post('/leads/upload', 'UploadController::upload');
$routes->post('/leads/preview', 'UploadController::preview');
$routes->post('/leads/upload-final', 'UploadController::uploadFinal');

// Frontend routes
$routes->get('/upload', 'UploadController::showUpload');
$routes->get('/mapping', 'UploadController::showMapping');
$routes->get('/preview', 'UploadController::showPreview');
$routes->get('/leads-list', 'LeadsController::showList');

