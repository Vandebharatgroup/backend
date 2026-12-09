<?php

namespace App\Modules\Shared;

use App\Core\Request;
use App\Core\Response;
use App\Support\ApiException;
use App\Support\CaseConvert;
use App\Support\Db;
use App\Support\Uuid;

// PHP equivalent of simpleCrudRouter.js: shared CRUD behaviour for plain
// reference tables (categories, suppliers, expenses, ...). $toRow maps the
// camelCase request body to a snake_case column => value array; $fromRow maps
// a DB row back to the camelCase shape the frontend expects (defaults to a
// plain camelize).
class SimpleCrudController
{
    private string $table;
    /** @var callable */
    private $toRow;
    /** @var callable */
    private $fromRow;
    private bool $hasCreatedAt;

    public function __construct(string $table, callable $toRow, ?callable $fromRow = null, bool $hasCreatedAt = true)
    {
        $this->table = $table;
        $this->toRow = $toRow;
        $this->fromRow = $fromRow ?? [CaseConvert::class, 'camelize'];
        $this->hasCreatedAt = $hasCreatedAt;
    }

    public function index(Request $req): void
    {
        $order = $this->hasCreatedAt ? 'ORDER BY created_at ASC' : '';
        $rows = Db::all("SELECT * FROM {$this->table} $order");
        Response::json(array_map($this->fromRow, $rows));
    }

    public function store(Request $req): void
    {
        $row = ($this->toRow)($req->body);
        $row['id'] = Uuid::v4();
        if ($this->hasCreatedAt) $row['created_at'] = gmdate('Y-m-d H:i:s');
        Db::insert($this->table, $row);
        $saved = Db::findById($this->table, $row['id']);
        Response::json(($this->fromRow)($saved));
    }

    public function update(Request $req): void
    {
        $id = $req->param('id');
        $row = ($this->toRow)($req->body);
        Db::updateById($this->table, $id, $row);
        $saved = Db::findById($this->table, $id);
        if ($saved === null) throw new ApiException('Not found', 404);
        Response::json(($this->fromRow)($saved));
    }

    public function destroy(Request $req): void
    {
        Db::deleteById($this->table, $req->param('id'));
        Response::json(['ok' => true]);
    }
}
