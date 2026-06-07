const mix = require('laravel-mix');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management — Laravel Mix v5 + Vue 2 (Node 12 compatible)
 |--------------------------------------------------------------------------
 */

mix.js('resources/js/app.js', 'public/js')
    .postCss('resources/css/app.css', 'public/css', []);

if (mix.inProduction()) {
    mix.version();
}

module.exports = mix;
