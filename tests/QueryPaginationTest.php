<?php

namespace Tests;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use PHPUnit\Framework\TestCase;
use Uepg\LaravelSybase\Database\Query\Grammar;

class QueryPaginationTest extends TestCase
{
    private function query(): Builder
    {
        $connection = new Connection(null);

        return (new Builder($connection, new Grammar($connection)))->from('users')->orderBy('id');
    }

    public function test_limit_without_offset_uses_top(): void
    {
        $this->assertSame(
            'select top 5 * from [users] order by [id] asc',
            $this->query()->limit(5)->toSql()
        );
    }

    public function test_limit_and_offset_use_rows_limit_offset(): void
    {
        $query = $this->query()->where('active', 1)->offset(10)->limit(5);

        $this->assertSame(
            'select * from [users] where [active] = ? order by [id] asc rows limit 5 offset 10',
            $query->toSql()
        );
        $this->assertSame([1], $query->getBindings());
    }

    public function test_offset_without_limit(): void
    {
        $this->assertSame(
            'select * from [users] order by [id] asc rows offset 10',
            $this->query()->offset(10)->toSql()
        );
    }

    public function test_zero_offset_and_zero_limit(): void
    {
        $this->assertSame(
            'select top 5 * from [users] order by [id] asc',
            $this->query()->offset(0)->limit(5)->toSql()
        );
        $this->assertSame(
            'select top 0 * from [users] order by [id] asc',
            $this->query()->limit(0)->toSql()
        );
        $this->assertSame(
            'select * from [users] order by [id] asc rows limit 0 offset 10',
            $this->query()->offset(10)->limit(0)->toSql()
        );
    }

    public function test_pagination_aliases_and_for_page(): void
    {
        $expected = 'select * from [users] order by [id] asc rows limit 5 offset 10';

        $this->assertSame($expected, $this->query()->skip(10)->take(5)->toSql());
        $this->assertSame($expected, $this->query()->forPage(3, 5)->toSql());
        $this->assertSame(
            'select top 5 * from [users] order by [id] asc',
            $this->query()->forPage(1, 5)->toSql()
        );
    }

    public function test_distinct_and_unlimited_queries(): void
    {
        $this->assertSame(
            'select distinct top 5 [name] from [users] order by [id] asc',
            $this->query()->select('name')->distinct()->limit(5)->toSql()
        );
        $this->assertSame(
            'select * from [users] order by [id] asc',
            $this->query()->toSql()
        );
    }

    public function test_compilation_restores_the_original_columns(): void
    {
        $query = $this->query();

        $query->toSql();

        $this->assertNull($query->columns);
        $this->assertSame(
            'select [name] from [users] order by [id] asc rows limit 5 offset 10',
            $query->select('name')->forPage(3, 5)->toSql()
        );
    }
}
