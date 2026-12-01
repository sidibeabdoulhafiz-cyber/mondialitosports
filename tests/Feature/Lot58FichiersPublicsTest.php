<?php

use Illuminate\Support\Facades\File;

test('photos envoyées : servies par l’application quand le lien public/storage ne marche pas', function () {
    File::ensureDirectoryExists(storage_path('app/public/actualites'));
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    file_put_contents(storage_path('app/public/actualites/essai-lot58.png'), $png);

    $this->get('/storage/actualites/essai-lot58.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get('/storage/actualites/absente.png')->assertNotFound();
    $this->get('/storage/../.env')->assertNotFound();
    $this->get('/storage/actualites/%2e%2e/%2e%2e/.env')->assertNotFound();
    @unlink(storage_path('app/public/actualites/essai-lot58.png'));
});

test('justificatifs privés : jamais servis par /storage', function () {
    File::ensureDirectoryExists(storage_path('app/private/justificatifs'));
    file_put_contents(storage_path('app/private/justificatifs/recu.png'), 'x');
    $this->get('/storage/justificatifs/recu.png')->assertNotFound();
    @unlink(storage_path('app/private/justificatifs/recu.png'));
});
