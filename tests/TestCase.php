<?php

namespace Tests;

use App\Models\Parametro;
use App\Models\UnidadNegocio;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Parametro::limpiarCache();
        UnidadNegocio::limpiarCache();
    }
}
