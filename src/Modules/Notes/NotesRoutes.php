<?php

namespace App\Modules\Notes;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Support\CaseConvert;
use App\Middleware\RequireCatalogAuth;

// Each note holds a checklist of items ({id, text, struck}), stored as a
// JSON blob in the `items` column - a single strikethrough flag on the
// whole note wasn't enough, the shop wants to tick off individual lines
// within one note (and un-tick them) without that being separate notes.
class NotesRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SimpleCrudController(
            'notes',
            fn(array $b) => [
                'title' => $b['title'] ?? '',
                'items' => json_encode(array_map(fn($it) => [
                    'id' => $it['id'] ?? uniqid('item_', true),
                    'text' => $it['text'] ?? '',
                    'struck' => !empty($it['struck']),
                ], $b['items'] ?? [])),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ],
            fn(array $r) => array_merge(CaseConvert::camelize($r), [
                'items' => json_decode($r['items'], true) ?: [],
            ])
        );

        $router->get('/api/notes', [$ctrl, 'index'], $auth);
        $router->post('/api/notes', [$ctrl, 'store'], $auth);
        $router->put('/api/notes/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/notes/:id', [$ctrl, 'destroy'], $auth);
    }
}
