<?php

use App\Models\Setting;
use Inertia\Testing\AssertableInertia as Assert;

it('exposes configurable trustindex widget id on Home and About from admin settings', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('cms.trustindex_widget_id', '5de8d5d862379520e3564c4d6b1')
        );

    Setting::setValue(
        'cms_home_trustindex_id',
        "<script defer async src='https://cdn.trustindex.io/loader.js?newWidget999'></script>",
        'cms',
        'string',
    );

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('cms.trustindex_widget_id', 'newWidget999')
        );

    $this->get('/tentang-kami')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('About')
            ->where('cms.trustindex_widget_id', 'newWidget999')
        );
});
