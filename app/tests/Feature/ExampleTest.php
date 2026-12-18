<?php

test('returns a successful response', function () {
    $response = $this->followingRedirects()->get('/');

    $response->assertOk();
});
