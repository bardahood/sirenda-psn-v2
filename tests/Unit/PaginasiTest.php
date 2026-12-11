<?php

namespace Tests\Unit;

use App\Support\Paginasi;
use PHPUnit\Framework\TestCase;

class PaginasiTest extends TestCase
{
    public function test_jendela_halaman(): void
    {
        $this->assertSame([], Paginasi::daftar(1, 0));
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], Paginasi::daftar(4, 7));
        $this->assertSame([1, 2, 3, 4, 5, '…', 20], Paginasi::daftar(1, 20));
        $this->assertSame([1, '…', 4, 5, 6, '…', 20], Paginasi::daftar(5, 20));
        $this->assertSame([1, '…', 9, 10, 11, '…', 20], Paginasi::daftar(10, 20));
        $this->assertSame([1, '…', 16, 17, 18, 19, 20], Paginasi::daftar(20, 20));
    }
}
