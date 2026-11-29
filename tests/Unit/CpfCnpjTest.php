<?php

namespace Tests\Unit;

use App\Rules\CpfCnpj;
use PHPUnit\Framework\TestCase;

class CpfCnpjTest extends TestCase
{
    public function test_cpf(): void
    {
        $this->assertTrue(CpfCnpj::validCpf('52998224725'));
        $this->assertFalse(CpfCnpj::validCpf('52998224726'));
        $this->assertFalse(CpfCnpj::validCpf('11111111111'));
    }

    public function test_cnpj(): void
    {
        $this->assertTrue(CpfCnpj::validCnpj('11222333000181'));
        $this->assertFalse(CpfCnpj::validCnpj('11222333000182'));
        $this->assertFalse(CpfCnpj::validCnpj('00000000000000'));
    }
}
