<?php

test('returns a successful response', function () {
    $response = $this->get(route('accueil'));

    $response->assertOk();
});