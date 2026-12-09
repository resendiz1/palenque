<?php

test('guests are redirected to the login screen from the home page', function () {
    $this->get('/')->assertRedirect(route('login'));
});
