<?php

use Illuminate\Support\Facades\Route;

Route::middleware('api')->namespace('\App\Http\Controllers')->group(function () {
    Route::post('/auth/login', 'AuthController@login')->middleware('throttle:10,1');

    Route::middleware(['auth:api'])->group(function () {
        Route::post('/auth/logout', 'AuthController@logout');

        Route::singleton('profile', 'ProfileController')
            ->only(['show', 'update']);
        Route::post('profile/avatar', 'ProfileController@avatar');
        Route::delete('profile/avatar', 'ProfileController@destroyAvatar');

        Route::get('people', 'PeopleController@index');
        Route::post('people/search', 'PeopleController@search');
        Route::post('people/{user}/subscribe', 'PeopleController@subscribe');
        Route::get('people/{user}/playlists', 'PeopleController@playlists');
        Route::get('people/{user}/playlists/{playlist}/tracks', 'PeopleController@playlistTracks');
        Route::post('subscriptions/{subscription}/accept', 'PeopleController@accept');
        Route::delete('subscriptions/{subscription}', 'PeopleController@destroy');

        Route::post('users', 'UsersController@store');

        Route::get('images/{image}/{size}', 'ImagesController@show')->whereNumber('size');

        Route::prefix('world')->group(function () {
            Route::get('sources', 'WorldController@sources');
            Route::get('sources/{source}/search', 'WorldController@search');
            Route::get('sources/{source}/tracks/{sourceId}/audio', 'WorldController@stream');
        });

        Route::prefix('my')->namespace('\App\Http\Controllers\My')->group(function() {
            Route::get('sync', 'SyncController');

            Route::post('tracks/import', 'TracksController@import');
            Route::delete('tracks', 'TracksController@destroy');
            Route::put('tracks/{track}/tags', 'TracksController@tags');
            Route::put('tracks/{track}/position', 'TracksController@move');
            Route::get('tracks/{track}/audio', 'TracksController@stream');
            Route::post('tracks/copy', 'TracksController@copy');
            Route::post('tracks/tags', 'TracksController@bulkTags');
            Route::resource('tracks', 'TracksController')
                ->only(['index', 'store', 'update']);
            Route::post('tracks/{track}/lyrics/find', 'TracksController@findLyrics');

            Route::post('tracks/{track}/cover', 'CoversController@storeTrack');
            Route::post('tracks/{track}/cover/find', 'CoversController@findTrack');
            Route::delete('tracks/{track}/cover', 'CoversController@destroyTrack');
            Route::post('playlists/{playlist}/cover', 'CoversController@storePlaylist');
            Route::delete('playlists/{playlist}/cover', 'CoversController@destroyPlaylist');
            Route::post('folders/{folder}/cover', 'CoversController@storeFolder');
            Route::delete('folders/{folder}/cover', 'CoversController@destroyFolder');

            Route::post('playlists/{playlist}/copy', 'PlaylistsController@copy');
            Route::resource('playlists', 'PlaylistsController')
                ->only(['index', 'store', 'update', 'destroy']);

            Route::resource('folders', 'FoldersController')
                ->only(['index', 'store', 'update', 'destroy']);

            Route::resource('tags', 'TagsController')
                ->only(['index', 'store', 'update', 'destroy']);
        });
    });

});