<?php

arch('the Blog package never imports a host app')
    ->expect('Alsbury\Blog')
    ->not->toUse('App');
