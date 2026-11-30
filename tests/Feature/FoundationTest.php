<?php

use Illuminate\Support\Facades\Route;

test('health endpoint returns 200', function () {
    $this->get('/up')->assertOk();
});

test('trusted proxy headers produce https urls', function () {
    Route::get('/_foundation/url', fn () => response()->json([
        'url' => url('/inbox'),
        'secure' => request()->isSecure(),
    ]));

    $this->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->getJson('/_foundation/url')
        ->assertOk()
        ->assertJson([
            'url' => 'https://localhost/inbox',
            'secure' => true,
        ]);
});

test('exceptions on web routes that expect json are rendered as json', function () {
    Route::get('/_foundation/boom', function () {
        throw new RuntimeException('boom');
    });

    $this->getJson('/_foundation/boom')
        ->assertStatus(500)
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonStructure(['message']);
});

test('web routes without json expectation keep html error rendering', function () {
    Route::get('/_foundation/missing-page', fn () => abort(404));

    $response = $this->get('/_foundation/missing-page')->assertNotFound();

    expect($response->headers->get('Content-Type'))->not->toContain('json');
});
